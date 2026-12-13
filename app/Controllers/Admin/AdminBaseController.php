<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Services\AdminService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Shared helpers for session-authenticated Admin Panel controllers.
 */
abstract class AdminBaseController extends BaseController
{
    protected AdminService $adminService;

    public function __construct()
    {
        $this->adminService = new AdminService();
    }

    protected function adminId(): int
    {
        return (int) session()->get('admin_user_id');
    }

    /**
     * Extract standard DataTables server-side pagination parameters.
     *
     * @return array{draw: int, start: int, length: int, search: string}
     */
    protected function dataTableParams(): array
    {
        $draw   = max(1, (int) ($this->request->getGet('draw') ?? 1));
        $start  = max(0, (int) ($this->request->getGet('start') ?? 0));
        $length = (int) ($this->request->getGet('length') ?? 10);
        $length = max(1, min(100, $length));

        $searchArr = $this->request->getGet('search');
        $search    = is_array($searchArr) ? trim((string) ($searchArr['value'] ?? '')) : trim((string) $searchArr);

        return [
            'draw'   => $draw,
            'start'  => $start,
            'length' => $length,
            'search' => $search,
        ];
    }

    protected function json(mixed $payload, int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON($payload);
    }
}
