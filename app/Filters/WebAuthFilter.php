<?php

namespace App\Filters;

use App\Entities\UserEntity;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Protects public web seeker/employer dashboards and actions using web session auth.
 */
class WebAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $userId  = (int) $session->get('web_user_id');

        if ($userId <= 0) {
            if (strtoupper($request->getMethod()) === 'GET') {
                $session->set('redirect_after_login', current_url());
            } else {
                $previous = previous_url();
                if ($previous !== '') {
                    $session->set('redirect_after_login', $previous);
                }
            }

            return redirect()->to('/login')->with('error', 'Please login with your email to continue.');
        }

        $user = model(UserModel::class)->find($userId);
        if (! $user instanceof UserEntity || $user->isBlocked()) {
            $session->remove(['web_user_id', 'web_user_role', 'web_user_email', 'web_user_name']);

            return redirect()->to('/login')->with('error', 'Account unavailable or blocked.');
        }

        $allowedRoles = is_array($arguments) ? $arguments : [];
        if ($allowedRoles !== [] && ! in_array($user->role, $allowedRoles, true)) {
            $target = $user->isEmployer() ? '/employer/dashboard' : '/seeker/dashboard';

            return redirect()->to($target)->with('error', 'This section is not available for your account role.');
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
