<?php

namespace App\Filters;

use App\Entities\UserEntity;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Protects /admin routes using session-based admin authentication.
 */
class AdminAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $adminId = (int) $session->get('admin_user_id');

        if ($adminId <= 0) {
            return redirect()->to('/admin/login')->with('error', 'Please sign in to access the admin panel.');
        }

        $admin = model(UserModel::class)->find($adminId);
        if (! $admin instanceof UserEntity || ! $admin->isAdmin() || $admin->isBlocked()) {
            $session->remove(['admin_user_id', 'admin_name', 'admin_email']);

            return redirect()->to('/admin/login')->with('error', 'Session expired or account unavailable.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
