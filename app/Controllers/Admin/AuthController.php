<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AuthException;
use App\Services\AuthService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Services;

/**
 * Session-based authentication controller for Admin Panel (/admin/login).
 */
class AuthController extends BaseController
{
    public function loginForm(): RedirectResponse|string
    {
        if (session()->get('admin_user_id')) {
            return redirect()->to('/admin');
        }

        return view('admin/login');
    }

    public function attemptLogin(): RedirectResponse
    {
        $rules = [
            'email'    => 'required|valid_email|max_length[150]',
            'password' => 'required|min_length[6]|max_length[100]',
        ];

        $validation = Services::validation();
        $validation->setRules($rules);

        $input = [
            'email'    => (string) $this->request->getPost('email'),
            'password' => (string) $this->request->getPost('password'),
        ];

        if (! $validation->run($input)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            $admin = (new AuthService())->attemptAdminLogin($input['email'], $input['password']);
        } catch (AuthException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $session = session();
        $session->regenerate();
        $session->set([
            'admin_user_id' => $admin->id,
            'admin_name'    => $admin->name ?? 'Admin',
            'admin_email'   => $admin->email,
        ]);

        return redirect()->to('/admin')->with('success', 'Welcome back, ' . ($admin->name ?? 'Admin') . '!');
    }

    public function logout(): RedirectResponse
    {
        $session = session();
        $session->remove(['admin_user_id', 'admin_name', 'admin_email']);
        $session->regenerate(true);

        return redirect()->to('/admin/login')->with('success', 'You have been logged out.');
    }
}
