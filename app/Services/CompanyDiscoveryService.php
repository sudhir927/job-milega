<?php

namespace App\Services;

use App\Libraries\ApiException;
use Config\Database;

class CompanyDiscoveryService
{
    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function searchCompanies(array $filters, int $page, int $perPage): array
    {
        $db = Database::connect();
        $countBuilder = $db->table('companies c')
            ->where('c.is_verified', 1);
        $this->applyFilters($countBuilder, $filters);
        $count = $countBuilder->select('COUNT(*) AS total', false)->get()->getRowArray();

        $builder = $this->publicCompanyBuilder($db);
        $this->applyFilters($builder, $filters);
        $builder->groupBy('c.id');

        $rows = $builder
            ->orderBy('active_jobs', 'DESC')
            ->orderBy('c.is_verified', 'DESC')
            ->orderBy('c.name', 'ASC')
            ->limit($perPage, ($page - 1) * $perPage)
            ->get()
            ->getResultArray();

        return [
            'items' => array_map(static fn (array $row): array => self::formatCompany($row), $rows),
            'pagination' => [
                'page' => $page,
                'per_page' => $perPage,
                'total' => (int) ($count['total'] ?? 0),
                'total_pages' => (int) ($count['total'] ?? 0) > 0 ? (int) ceil((int) $count['total'] / $perPage) : 0,
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getCompanyDetail(int $companyId): array
    {
        $row = $this->publicCompanyBuilder(Database::connect())
            ->where('c.id', $companyId)
            ->get()
            ->getRowArray();

        if (! is_array($row)) {
            throw new ApiException('Company not found.', 404);
        }

        $jobs = (new JobSearchService())->searchJobs(
            ['company_id' => $companyId],
            null,
            1,
            12
        );

        return [
            'company' => self::formatCompany($row),
            'jobs' => $jobs['items'],
        ];
    }

    private function publicCompanyBuilder(object $db): object
    {
        $now = $db->escape(date('Y-m-d H:i:s'));

        return $db->table('companies c')
            ->select('c.id, c.name, c.logo, c.industry, c.size, c.address, c.city_id, c.website, c.about, c.is_verified, city.name AS city_name, COUNT(DISTINCT j.id) AS active_jobs')
            ->join('cities city', 'city.id = c.city_id', 'left')
            ->join(
                'jobs j',
                "j.company_id = c.id AND j.status = 'active' AND (j.expires_at IS NULL OR j.expires_at >= {$now})",
                'left'
            )
            ->where('c.is_verified', 1);
    }

    /**
     * @param array<string, mixed> $filters
     */
    private function applyFilters(object $builder, array $filters): void
    {
        if (! empty($filters['q'])) {
            $keyword = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('c.name', $keyword)
                ->orLike('c.industry', $keyword)
                ->orLike('c.about', $keyword)
                ->groupEnd();
        }

        if (! empty($filters['city_id'])) {
            $builder->where('c.city_id', (int) $filters['city_id']);
        }

        if (! empty($filters['industry'])) {
            $builder->where('c.industry', (string) $filters['industry']);
        }
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private static function formatCompany(array $row): array
    {
        return [
            'id' => (int) $row['id'],
            'name' => (string) $row['name'],
            'logo' => $row['logo'],
            'industry' => $row['industry'],
            'size' => $row['size'],
            'address' => $row['address'],
            'city_id' => $row['city_id'] !== null ? (int) $row['city_id'] : null,
            'city_name' => $row['city_name'],
            'website' => $row['website'],
            'about' => $row['about'],
            'is_verified' => (bool) $row['is_verified'],
            'active_jobs' => (int) $row['active_jobs'],
        ];
    }
}
