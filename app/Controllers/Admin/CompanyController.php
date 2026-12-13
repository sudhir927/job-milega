<?php

namespace App\Controllers\Admin;

use App\Libraries\ApiException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage company verification badges.
 */
class CompanyController extends AdminBaseController
{
    public function index(): string
    {
        return view('admin/companies', ['pageTitle' => 'Companies']);
    }

    public function datatable(): ResponseInterface
    {
        $dt = $this->dataTableParams();

        return $this->json($this->adminService->dataTableCompanies(
            $dt['draw'],
            $dt['start'],
            $dt['length'],
            $dt['search']
        ));
    }

    public function toggleVerify(int $companyId): RedirectResponse
    {
        try {
            $verified = $this->adminService->toggleCompanyVerify($this->adminId(), $companyId);

            return redirect()->back()->with('success', $verified ? 'Company verified.' : 'Company verification removed.');
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
