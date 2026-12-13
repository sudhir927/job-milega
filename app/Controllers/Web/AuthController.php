<?php

namespace App\Controllers\Web;

use App\Libraries\AuthException;
use App\Services\AuthService;
use App\Services\OtpService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Services;

/**
 * Web Email OTP login & logout reusing OtpService and AuthService.
 */
class AuthController extends WebBaseController
{
    public function loginForm(): RedirectResponse|string
    {
        if ($this->webUserId() !== null) {
            return redirect()->to($this->webUserRole() === 'employer' ? '/employer/dashboard' : '/seeker/dashboard');
        }

        $pendingRole = session()->get('otp_pending_role');
        if (! in_array($pendingRole, ['job_seeker', 'employer'], true)) {
            $requestedRole = $this->request->getGet('role');
            $pendingRole   = in_array($requestedRole, ['job_seeker', 'employer'], true)
                ? $requestedRole
                : 'job_seeker';
        }

        return view('web/login', [
            'metaTitle'       => 'Login with Email OTP - JobSathi',
            'metaDescription' => 'Sign in as a Job Seeker or Employer using fast Email OTP.',
            'pendingEmail'    => session()->get('otp_pending_email'),
            'pendingRole'     => $pendingRole,
        ]);
    }

    public function sendOtp(): RedirectResponse
    {
        $validation = Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email|max_length[150]',
            'role'  => 'required|in_list[job_seeker,employer]',
        ]);

        $input = [
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'role'  => (string) $this->request->getPost('role'),
        ];

        if (! $validation->run($input)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            (new OtpService())->sendEmailOtp($input['email'], $input['role'], $this->request->getIPAddress());
        } catch (AuthException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        session()->set([
            'otp_pending_email' => $input['email'],
            'otp_pending_role'  => $input['role'],
        ]);

        return redirect()->to('/login')->with('success', "6-digit OTP sent to {$input['email']}.");
    }

    public function verifyOtp(): RedirectResponse
    {
        $validation = Services::validation();
        $validation->setRules([
            'email' => 'required|valid_email|max_length[150]',
            'otp'   => 'required|exact_length[6]|numeric',
            'role'  => 'required|in_list[job_seeker,employer]',
        ]);

        $input = [
            'email' => strtolower(trim((string) $this->request->getPost('email'))),
            'otp'   => trim((string) $this->request->getPost('otp')),
            'role'  => (string) $this->request->getPost('role'),
        ];

        if (! $validation->run($input)) {
            return redirect()->back()->withInput()->with('errors', $validation->getErrors());
        }

        try {
            $result = (new AuthService())->loginWithEmailOtp(
                $input['email'],
                $input['otp'],
                $input['role'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );
        } catch (AuthException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        $user    = $result['user'];
        $session = session();
        $session->remove(['otp_pending_email', 'otp_pending_role']);
        $session->regenerate();
        $session->set([
            'web_user_id'    => (int) $user['id'],
            'web_user_role'  => $user['role'],
            'web_user_email' => $user['email'],
            'web_user_name'  => $user['name'] ?? $user['email'],
        ]);

        $redirectTo = $session->get('redirect_after_login');
        if (is_string($redirectTo) && $redirectTo !== '') {
            $session->remove('redirect_after_login');
            return redirect()->to($redirectTo)->with('success', 'Logged in successfully.');
        }

        $dashboard = $user['role'] === 'employer' ? '/employer/dashboard' : '/seeker/dashboard';

        return redirect()->to($dashboard)->with('success', 'Welcome to Job Milega!');
    }

    public function resetOtp(): RedirectResponse
    {
        session()->remove(['otp_pending_email', 'otp_pending_role']);

        return redirect()->to('/login');
    }

    public function logout(): RedirectResponse
    {
        $session = session();
        $session->remove(['web_user_id', 'web_user_role', 'web_user_email', 'web_user_name', 'redirect_after_login']);
        $session->regenerate(true);

        return redirect()->to('/')->with('success', 'Logged out successfully.');
    }
}
