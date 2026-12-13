<?php

namespace App\Controllers\Web;

use App\Libraries\ApiException;
use App\Services\CompanyDiscoveryService;
use CodeIgniter\Exceptions\PageNotFoundException;

class CompanyController extends WebBaseController
{
    public function index(): string
    {
        $pageInput = $this->request->getGet('page');
        $cityInput = $this->request->getGet('city_id');
        $queryInput = $this->request->getGet('q');
        $page = max(1, is_scalar($pageInput) ? (int) $pageInput : 1);
        $query = is_string($queryInput) ? trim($queryInput) : '';
        $cityId = is_scalar($cityInput) && ctype_digit((string) $cityInput) ? (int) $cityInput : null;
        $results = (new CompanyDiscoveryService())->searchCompanies([
            'q' => $query,
            'city_id' => $cityId,
        ], $page, 12);

        return view('web/companies', [
            'metaTitle' => 'Explore Verified Companies Hiring in India - JobSathi',
            'metaDescription' => 'Discover verified companies, explore their open roles, and find your next opportunity.',
            'canonicalUrl' => base_url('companies'),
            'filters' => ['q' => $query, 'city_id' => $cityId],
            'results' => $results,
            'cities' => $this->activeCities(),
        ]);
    }

    public function show(int $companyId): string
    {
        try {
            $data = (new CompanyDiscoveryService())->getCompanyDetail($companyId);
        } catch (ApiException $e) {
            throw PageNotFoundException::forPageNotFound($e->getMessage());
        }

        $company = $data['company'];

        return view('web/company_detail', [
            'metaTitle' => $company['name'] . ' Jobs and Company Profile - JobSathi',
            'metaDescription' => substr(strip_tags((string) ($company['about'] ?? 'Explore open jobs and company information on JobSathi.')), 0, 155),
            'canonicalUrl' => base_url('companies/' . $companyId),
            'company' => $company,
            'jobs' => $data['jobs'],
        ]);
    }
}
