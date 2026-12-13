<?php

namespace App\Controllers\Web;

use App\Entities\JobEntity;
use App\Libraries\ApiException;
use App\Models\JobModel;
use App\Services\JobActionService;
use App\Services\JobSearchService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * Public jobs listing, SEO city/category pages, schema.org JobPosting detail, and apply/save actions.
 */
class JobController extends WebBaseController
{
    private JobSearchService $searchService;
    private JobActionService $actionService;

    public function __construct()
    {
        $this->searchService = new JobSearchService();
        $this->actionService = new JobActionService();
    }

    public function index(): string
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $filters = [
            'q'             => $this->request->getGet('q'),
            'company_id'   => $this->request->getGet('company_id'),
            'city_id'       => $this->request->getGet('city_id'),
            'category_id'   => $this->request->getGet('category_id'),
            'salary_min'    => $this->request->getGet('salary_min'),
            'job_type'      => $this->request->getGet('job_type'),
            'experience'    => $this->request->getGet('experience'),
            'posted_within' => $this->request->getGet('posted_within'),
            'sort'          => $this->request->getGet('sort') ?? 'latest',
        ];

        $results = $this->searchService->searchJobs($filters, $this->webSeekerId(), $page, 12);

        return view('web/jobs', [
            'metaTitle'       => 'Browse Jobs in India - JobSathi',
            'metaDescription' => 'Filter current job openings by keyword, company, city, category, salary, experience, and job type.',
            'canonicalUrl'    => base_url('jobs'),
            'heading'         => 'Latest Jobs Across India',
            'filters'         => $filters,
            'results'         => $results,
            'cities'          => $this->activeCities(),
            'categories'      => $this->activeCategories(),
        ]);
    }

    public function cityJobs(string $citySlug): string
    {
        $cities    = $this->activeCities();
        $matched   = null;
        $cleanSlug = strtolower(trim($citySlug));

        foreach ($cities as $c) {
            if (self::slugify((string) $c['name']) === $cleanSlug) {
                $matched = $c;
                break;
            }
        }

        if ($matched === null) {
            throw PageNotFoundException::forPageNotFound("No city found for '{$citySlug}'.");
        }

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $filters = [
            'city_id'     => (int) $matched['id'],
            'category_id' => $this->request->getGet('category_id'),
            'q'           => $this->request->getGet('q'),
            'sort'        => $this->request->getGet('sort') ?? 'latest',
        ];

        $results  = $this->searchService->searchJobs($filters, $this->webSeekerId(), $page, 12);
        $cityName = (string) $matched['name'];

        return view('web/jobs', [
            'metaTitle'       => "Jobs in {$cityName} - Latest Openings | JobSathi",
            'metaDescription' => "Explore current job openings and apply to opportunities in {$cityName}.",
            'canonicalUrl'    => base_url("jobs-in-{$cleanSlug}"),
            'heading'         => "Jobs in {$cityName}",
            'filters'         => $filters,
            'results'         => $results,
            'cities'          => $cities,
            'categories'      => $this->activeCategories(),
        ]);
    }

    public function categoryJobs(string $categorySlug): string
    {
        $categories = $this->activeCategories();
        $matched    = null;
        $cleanSlug  = strtolower(trim($categorySlug));

        foreach ($categories as $cat) {
            if (self::slugify((string) $cat['name']) === $cleanSlug) {
                $matched = $cat;
                break;
            }
        }

        if ($matched === null) {
            throw PageNotFoundException::forPageNotFound("No job category found for '{$categorySlug}'.");
        }

        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $filters = [
            'category_id' => (int) $matched['id'],
            'city_id'     => $this->request->getGet('city_id'),
            'q'           => $this->request->getGet('q'),
            'sort'        => $this->request->getGet('sort') ?? 'latest',
        ];

        $results = $this->searchService->searchJobs($filters, $this->webSeekerId(), $page, 12);
        $catName = (string) $matched['name'];

        return view('web/jobs', [
            'metaTitle'       => "{$catName} Jobs in India - Apply Online | JobSathi",
            'metaDescription' => "Find {$catName} job openings near you with role, salary, and company details.",
            'canonicalUrl'    => base_url("{$cleanSlug}-jobs"),
            'heading'         => "{$catName} Jobs",
            'filters'         => $filters,
            'results'         => $results,
            'cities'          => $this->activeCities(),
            'categories'      => $categories,
        ]);
    }

    public function detail(string $slugOrId): string
    {
        $jobModel = model(JobModel::class);
        $jobRow   = ctype_digit($slugOrId)
            ? $jobModel->find((int) $slugOrId)
            : $jobModel->where('slug', $slugOrId)->first();

        if (! $jobRow instanceof JobEntity) {
            throw PageNotFoundException::forPageNotFound('Job not found.');
        }

        try {
            $job     = $this->searchService->getJobDetail((int) $jobRow->id, $this->webSeekerId());
            $similar = $this->searchService->getSimilarJobs((int) $jobRow->id, $this->webSeekerId(), 4);
        } catch (ApiException $e) {
            throw PageNotFoundException::forPageNotFound($e->getMessage());
        }

        $jsonLd = $this->buildJobPostingJsonLd($job);

        return view('web/job_detail', [
            'metaTitle'       => "{$job['title']} at {$job['company_name']} in {$job['city_name']} - JobSathi",
            'metaDescription' => substr(strip_tags((string) $job['description']), 0, 155),
            'canonicalUrl'    => base_url('jobs/' . $job['slug']),
            'job'             => $job,
            'similar'         => $similar,
            'jsonLd'          => $jsonLd,
        ]);
    }

    public function apply(int $jobId): RedirectResponse
    {
        $seekerId = $this->webSeekerId();
        if ($seekerId === null) {
            return redirect()->to('/login')->with('error', 'Please login as a Job Seeker to apply.');
        }

        try {
            $this->actionService->apply($jobId, $seekerId);

            return redirect()->back()->with('success', 'Application submitted successfully!');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function toggleSave(int $jobId): RedirectResponse
    {
        $seekerId = $this->webSeekerId();
        if ($seekerId === null) {
            return redirect()->to('/login')->with('error', 'Please login as a Job Seeker to save jobs.');
        }

        $action = (string) $this->request->getPost('action');

        try {
            if ($action === 'unsave') {
                $this->actionService->unsaveJob($jobId, $seekerId);
                return redirect()->back()->with('success', 'Job removed from saved list.');
            }

            $this->actionService->saveJob($jobId, $seekerId);
            return redirect()->back()->with('success', 'Job saved to your dashboard.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * Build schema.org JobPosting JSON-LD payload.
     *
     * @param array<string, mixed> $job
     */
    private function buildJobPostingJsonLd(array $job): string
    {
        $employmentType = match ($job['job_type']) {
            'part_time' => 'PART_TIME',
            'wfh'       => 'CONTRACTOR',
            default     => 'FULL_TIME',
        };

        $schema = [
            '@context'           => 'https://schema.org/',
            '@type'              => 'JobPosting',
            'title'              => $job['title'],
            'description'        => nl2br(esc((string) $job['description'])),
            'datePosted'         => date('Y-m-d', strtotime((string) $job['created_at'])),
            'validThrough'       => ! empty($job['expires_at']) ? date('c', strtotime((string) $job['expires_at'])) : null,
            'employmentType'     => $employmentType,
            'hiringOrganization' => [
                '@type'  => 'Organization',
                'name'   => $job['company_name'],
                'sameAs' => $job['company']['website'] ?? null,
            ],
            'jobLocation'        => [
                '@type'   => 'Place',
                'address' => [
                    '@type'           => 'PostalAddress',
                    'streetAddress'   => $job['locality'] ?: ($job['city_name'] ?? ''),
                    'addressLocality' => $job['city_name'],
                    'addressRegion'   => $job['city_state'] ?: $job['city_name'],
                    'addressCountry'  => 'IN',
                ],
            ],
        ];

        if ($job['salary_min'] !== null || $job['salary_max'] !== null) {
            $schema['baseSalary'] = [
                '@type'    => 'MonetaryAmount',
                'currency' => 'INR',
                'value'    => [
                    '@type'    => 'QuantitativeValue',
                    'minValue' => $job['salary_min'] ?? $job['salary_max'],
                    'maxValue' => $job['salary_max'] ?? $job['salary_min'],
                    'unitText' => ($job['salary_type'] ?? 'monthly') === 'daily' ? 'DAY' : 'MONTH',
                ],
            ];
        }

        return (string) json_encode(
            array_filter($schema, static fn ($v) => $v !== null),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
        );
    }
}
