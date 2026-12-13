<?php

namespace App\Filters;

use App\Libraries\ApiResponse;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Enforces role-based access on API routes (e.g. role:job_seeker, role:employer, role:admin).
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        $user = Services::authContext()->user();
        if ($user === null) {
            return ApiResponse::error('Unauthorized.', 401);
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles !== [] && ! in_array($user->role, $allowedRoles, true)) {
            return ApiResponse::error('Forbidden: insufficient role permissions.', 403);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
