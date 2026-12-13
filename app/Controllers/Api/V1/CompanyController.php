<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Services\CompanyDiscoveryService;
use CodeIgniter\HTTP\ResponseInterface;

class CompanyController extends ApiController
{
    public function index(): ResponseInterface
    {
        $pageInput = $this->request->getGet('page');
        $perPageInput = $this->request->getGet('per_page');
        $queryInput = $this->request->getGet('q');
        $cityInput = $this->request->getGet('city_id');
        $page = max(1, is_scalar($pageInput) ? (int) $pageInput : 1);
        $perPage = min(50, max(1, is_scalar($perPageInput) ? (int) $perPageInput : 12));
        $query = is_string($queryInput) ? trim($queryInput) : '';
        $cityId = is_scalar($cityInput) && ctype_digit((string) $cityInput) ? (int) $cityInput : null;

        $result = (new CompanyDiscoveryService())->searchCompanies([
            'q' => $query,
            'city_id' => $cityId,
        ], $page, $perPage);

        return $this->success($result, 'Companies fetched.');
    }

    public function show(int $companyId): ResponseInterface
    {
        try {
            $company = (new CompanyDiscoveryService())->getCompanyDetail($companyId);

            return $this->success($company, 'Company profile fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }
}
