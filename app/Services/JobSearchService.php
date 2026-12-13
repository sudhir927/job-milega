<?php

namespace App\Services;

use App\Libraries\ApiException;
use Config\Database;

/**
 * Optimized public & seeker job discovery queries (FULLTEXT search, filters, home feed, similar jobs).
 */
class JobSearchService
{
    /**
     * Search active jobs with filters, sorting, and pagination (single JOIN query, no N+1).
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function searchJobs(array $filters, ?int $seekerId, int $page, int $perPage): array
    {
        $db      = Database::connect();
        $builder = $this->baseActiveJobBuilder($db, $seekerId);

        if (! empty($filters['city_id'])) {
            $builder->where('j.city_id', (int) $filters['city_id']);
        }

        if (! empty($filters['category_id'])) {
            $builder->where('j.category_id', (int) $filters['category_id']);
        }

        if (! empty($filters['company_id'])) {
            $builder->where('j.company_id', (int) $filters['company_id']);
        }

        if (! empty($filters['job_type'])) {
            $builder->where('j.job_type', (string) $filters['job_type']);
        }

        if (isset($filters['salary_min']) && $filters['salary_min'] !== '') {
            $salaryMin = (int) $filters['salary_min'];
            $builder->groupStart()
                ->where('j.salary_max >=', $salaryMin)
                ->orGroupStart()
                    ->where('j.salary_max', null)
                    ->where('j.salary_min >=', $salaryMin)
                ->groupEnd()
            ->groupEnd();
        }

        if (isset($filters['experience']) && $filters['experience'] !== '') {
            $builder->where('j.experience_min <=', (float) $filters['experience']);
        }

        if (! empty($filters['posted_within'])) {
            $days = max(1, (int) $filters['posted_within']);
            $builder->where('j.created_at >=', date('Y-m-d H:i:s', strtotime("-{$days} days")));
        }

        if (! empty($filters['q'])) {
            $this->applyKeywordSearch($db, $builder, trim((string) $filters['q']));
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;

        $sort = strtolower(trim((string) ($filters['sort'] ?? 'latest')));
        if ($sort === 'salary') {
            $builder->orderBy('COALESCE(j.salary_max, j.salary_min, 0)', 'DESC', false)
                ->orderBy('j.is_featured', 'DESC')
                ->orderBy('j.id', 'DESC');
        } else {
            $builder->orderBy('j.is_featured', 'DESC')
                ->orderBy('j.created_at', 'DESC')
                ->orderBy('j.id', 'DESC');
        }

        $rows = $builder->limit($perPage, $offset)->get()->getResultArray();

        return [
            'items'      => array_map(fn (array $row) => $this->formatJobCard($row), $rows),
            'pagination' => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
            ],
        ];
    }

    /**
     * Get single active job details, increment views_count, and attach is_applied / is_saved.
     *
     * @return array<string, mixed>
     */
    public function getJobDetail(int $jobId, ?int $seekerId): array
    {
        $db      = Database::connect();
        $builder = $this->baseActiveJobBuilder($db, $seekerId, true)
            ->where('j.id', $jobId);

        $row = $builder->get()->getRowArray();
        if (! is_array($row)) {
            throw new ApiException('Job not found or no longer active.', 404);
        }

        $db->table('jobs')
            ->set('views_count', 'views_count + 1', false)
            ->where('id', $jobId)
            ->update();

        $row['views_count'] = (int) $row['views_count'] + 1;

        return $this->formatJobDetail($row);
    }

    /**
     * Find similar active jobs matching the same category or city.
     *
     * @return list<array<string, mixed>>
     */
    public function getSimilarJobs(int $jobId, ?int $seekerId, int $limit = 6): array
    {
        $db     = Database::connect();
        $target = $db->table('jobs')
            ->select('id, category_id, city_id')
            ->where('id', $jobId)
            ->get()
            ->getRowArray();

        if (! is_array($target)) {
            throw new ApiException('Job not found.', 404);
        }

        $catId  = (int) $target['category_id'];
        $cityId = (int) $target['city_id'];

        $builder = $this->baseActiveJobBuilder($db, $seekerId)
            ->where('j.id !=', $jobId)
            ->groupStart()
                ->where('j.category_id', $catId)
                ->orWhere('j.city_id', $cityId)
            ->groupEnd()
            ->orderBy("(CASE WHEN j.category_id = {$catId} AND j.city_id = {$cityId} THEN 2 WHEN j.category_id = {$catId} THEN 1 ELSE 0 END)", 'DESC', false)
            ->orderBy('j.is_featured', 'DESC')
            ->orderBy('j.id', 'DESC')
            ->limit($limit);

        $rows = $builder->get()->getResultArray();

        return array_map(fn (array $row) => $this->formatJobCard($row), $rows);
    }

    /**
     * Fetch banners, categories with job counts, featured jobs, and latest jobs in one call.
     *
     * @return array<string, mixed>
     */
    public function getHomeFeed(?int $cityId, ?int $seekerId): array
    {
        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        $banners = $db->table('banners')
            ->select('id, title, image, link, sort_order')
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $categories = $db->table('categories cat')
            ->select('cat.id, cat.name, cat.icon, cat.sort_order, COUNT(j.id) AS jobs_count')
            ->join(
                'jobs j',
                "j.category_id = cat.id AND j.status = 'active' AND (j.expires_at IS NULL OR j.expires_at >= " . $db->escape($now) . ')',
                'left'
            )
            ->where('cat.is_active', 1)
            ->groupBy('cat.id')
            ->orderBy('cat.sort_order', 'ASC')
            ->orderBy('cat.name', 'ASC')
            ->get()
            ->getResultArray();

        $categories = array_map(static function (array $cat): array {
            return [
                'id'         => (int) $cat['id'],
                'name'       => $cat['name'],
                'icon'       => $cat['icon'],
                'jobs_count' => (int) $cat['jobs_count'],
            ];
        }, $categories);

        $featuredBuilder = $this->baseActiveJobBuilder($db, $seekerId)
            ->where('j.is_featured', 1);
        if ($cityId !== null && $cityId > 0) {
            $featuredBuilder->where('j.city_id', $cityId);
        }
        $featuredRows = $featuredBuilder
            ->orderBy('j.created_at', 'DESC')
            ->orderBy('j.id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        $latestBuilder = $this->baseActiveJobBuilder($db, $seekerId);
        if ($cityId !== null && $cityId > 0) {
            $latestBuilder->where('j.city_id', $cityId);
        }
        $latestRows = $latestBuilder
            ->orderBy('j.created_at', 'DESC')
            ->orderBy('j.id', 'DESC')
            ->limit(10)
            ->get()
            ->getResultArray();
        $companies = (new CompanyDiscoveryService())->searchCompanies([], 1, 8);

        return [
            'banners'       => $banners,
            'categories'    => $categories,
            'companies'     => $companies['items'],
            'featured_jobs' => array_map(fn (array $row) => $this->formatJobCard($row), $featuredRows),
            'latest_jobs'   => array_map(fn (array $row) => $this->formatJobCard($row), $latestRows),
        ];
    }

    private function baseActiveJobBuilder(object $db, ?int $seekerId, bool $withCompanyExtra = false): object
    {
        $now    = date('Y-m-d H:i:s');
        $select = 'j.id, j.company_id, j.category_id, j.city_id, j.title, j.slug, j.description, j.salary_min, j.salary_max, j.salary_type, j.job_type, j.experience_min, j.education_req, j.gender_pref, j.openings, j.locality, j.skills, j.contact_phone, j.is_featured, j.expires_at, j.views_count, j.applies_count, j.created_at, '
            . 'c.name AS company_name, c.logo AS company_logo, c.is_verified AS company_verified, '
            . 'cat.name AS category_name, city.name AS city_name, city.state AS city_state';

        if ($withCompanyExtra) {
            $select .= ', c.industry AS company_industry, c.size AS company_size, c.address AS company_address, c.website AS company_website, c.about AS company_about';
        }

        if ($seekerId !== null && $seekerId > 0) {
            $select .= ', ja.id AS applied_id, sj.id AS saved_id';
        }

        $builder = $db->table('jobs j')
            ->select($select)
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id');

        if ($seekerId !== null && $seekerId > 0) {
            $escapedSeeker = $db->escape($seekerId);
            $builder->join('job_applications ja', "ja.job_id = j.id AND ja.seeker_id = {$escapedSeeker}", 'left')
                ->join('saved_jobs sj', "sj.job_id = j.id AND sj.seeker_id = {$escapedSeeker}", 'left');
        }

        return $builder->where('j.status', 'active')
            ->groupStart()
                ->where('j.expires_at', null)
                ->orWhere('j.expires_at >=', $now)
            ->groupEnd();
    }

    private function applyKeywordSearch(object $db, object $builder, string $keyword): void
    {
        $terms = preg_split('/\s+/', $keyword, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $longTerms = array_filter($terms, static fn (string $t): bool => mb_strlen($t) >= 3);

        if ($db->DBDriver === 'MySQLi' && $longTerms !== []) {
            $booleanParts = array_map(static function (string $term): string {
                $clean = preg_replace('/[+\-><()~*"@]+/', '', $term) ?? '';
                return $clean !== '' ? '+' . $clean . '*' : '';
            }, $longTerms);
            $booleanQuery = trim(implode(' ', array_filter($booleanParts)));

            if ($booleanQuery !== '') {
                $escaped = $db->escape($booleanQuery);
                $builder->groupStart()
                    ->where("MATCH(j.title, j.description) AGAINST({$escaped} IN BOOLEAN MODE)", null, false)
                    ->orLike('j.locality', $keyword)
                    ->orLike('c.name', $keyword)
                    ->groupEnd();

                return;
            }
        }

        $builder->groupStart()
            ->like('j.title', $keyword)
            ->orLike('j.description', $keyword)
            ->orLike('j.locality', $keyword)
            ->orLike('c.name', $keyword)
            ->groupEnd();
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatJobCard(array $row): array
    {
        return [
            'id'               => (int) $row['id'],
            'title'            => $row['title'],
            'slug'             => $row['slug'],
            'company_id'       => (int) $row['company_id'],
            'company_name'     => $row['company_name'],
            'company_logo'     => $row['company_logo'],
            'company_verified' => (bool) $row['company_verified'],
            'category_id'      => (int) $row['category_id'],
            'category_name'    => $row['category_name'],
            'city_id'          => (int) $row['city_id'],
            'city_name'        => $row['city_name'],
            'city_state'       => $row['city_state'],
            'locality'         => $row['locality'],
            'salary_min'       => $row['salary_min'] !== null ? (int) $row['salary_min'] : null,
            'salary_max'       => $row['salary_max'] !== null ? (int) $row['salary_max'] : null,
            'salary_type'      => $row['salary_type'],
            'job_type'         => $row['job_type'],
            'experience_min'   => (float) $row['experience_min'],
            'openings'         => (int) $row['openings'],
            'is_featured'      => (bool) $row['is_featured'],
            'views_count'      => (int) $row['views_count'],
            'applies_count'    => (int) $row['applies_count'],
            'is_applied'       => ! empty($row['applied_id']),
            'is_saved'         => ! empty($row['saved_id']),
            'created_at'       => $row['created_at'],
        ];
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatJobDetail(array $row): array
    {
        $card                = $this->formatJobCard($row);
        $card['description'] = $row['description'];
        $card['education_req'] = $row['education_req'];
        $card['gender_pref']   = $row['gender_pref'];
        $card['contact_phone'] = $row['contact_phone'];
        $card['expires_at']    = $row['expires_at'];
        $card['skills']        = $this->decodeSkills($row['skills'] ?? null);
        $card['company']       = [
            'id'          => (int) $row['company_id'],
            'name'        => $row['company_name'],
            'logo'        => $row['company_logo'],
            'is_verified' => (bool) $row['company_verified'],
            'industry'    => $row['company_industry'] ?? null,
            'size'        => $row['company_size'] ?? null,
            'address'     => $row['company_address'] ?? null,
            'website'     => $row['company_website'] ?? null,
            'about'       => $row['company_about'] ?? null,
        ];

        return $card;
    }

    /**
     * @return list<string>
     */
    private function decodeSkills(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            return is_array($decoded) ? $decoded : [];
        }

        return [];
    }
}
