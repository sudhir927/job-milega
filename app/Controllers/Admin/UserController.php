<?php

namespace App\Controllers\Admin;

use App\Libraries\ApiException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Manage Job Seekers and Employers separately with DataTables and block/unblock.
 */
class UserController extends AdminBaseController
{
    public function seekers(): string
    {
        return view('admin/users', [
            'pageTitle' => 'Job Seekers',
            'role'      => 'job_seeker',
        ]);
    }

    public function employers(): string
    {
        return view('admin/users', [
            'pageTitle' => 'Employers',
            'role'      => 'employer',
        ]);
    }

    public function datatable(): ResponseInterface
    {
        $role   = (string) ($this->request->getGet('role') ?? 'job_seeker');
        $role   = in_array($role, ['job_seeker', 'employer'], true) ? $role : 'job_seeker';
        $status = trim((string) ($this->request->getGet('status') ?? ''));
        $dt     = $this->dataTableParams();

        return $this->json($this->adminService->dataTableUsers(
            $role,
            $dt['draw'],
            $dt['start'],
            $dt['length'],
            $dt['search'],
            $status
        ));
    }

    public function toggleStatus(int $userId): RedirectResponse
    {
        $newStatus = (string) $this->request->getPost('status');

        try {
            $this->adminService->setUserStatus($this->adminId(), $userId, $newStatus);

            return redirect()->back()->with('success', "User status updated to {$newStatus}.");
        } catch (ApiException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
