<?php

namespace App\Controllers\Api\V1;

use App\Libraries\AuthException;
use App\Libraries\JwtService;
use App\Services\AuthService;
use App\Services\OtpService;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Email OTP + JWT Authentication endpoints.
 */
class AuthController extends ApiController
{
    private OtpService $otpService;
    private AuthService $authService;

    public function __construct()
    {
        $this->otpService  = new OtpService();
        $this->authService = new AuthService();
    }

    /**
     * POST /api/v1/auth/send-otp
     */
    public function sendOtp(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'email' => 'required|valid_email|max_length[150]',
            'role'  => 'required|in_list[job_seeker,employer]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $result = $this->otpService->sendEmailOtp(
                (string) $data['email'],
                (string) $data['role'],
                $this->request->getIPAddress()
            );

            return $this->success($result, 'OTP sent to your email.');
        } catch (AuthException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/auth/verify-otp
     */
    public function verifyOtp(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'email' => 'required|valid_email|max_length[150]',
            'otp'   => 'required|exact_length[6]|numeric',
            'role'  => 'required|in_list[job_seeker,employer]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $result = $this->authService->loginWithEmailOtp(
                (string) $data['email'],
                (string) $data['otp'],
                (string) $data['role'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );

            return $this->success($result, 'Login successful.');
        } catch (AuthException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/auth/refresh
     */
    public function refresh(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'refresh_token' => 'required|string|min_length[32]|max_length[255]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        try {
            $result = $this->authService->refreshTokens(
                (string) $data['refresh_token'],
                $this->request->getIPAddress(),
                $this->request->getUserAgent()->getAgentString()
            );

            return $this->success($result, 'Token refreshed.');
        } catch (AuthException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/auth/logout
     */
    public function logout(): ResponseInterface
    {
        $data         = $this->requestData();
        $refreshToken = isset($data['refresh_token']) ? trim((string) $data['refresh_token']) : null;
        $userId       = null;

        $authHeader = $this->request->getHeaderLine('Authorization');
        if (preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $authHeader, $matches)) {
            try {
                $claims = (new JwtService())->decodeAccessToken($matches[1]);
                $userId = isset($claims->sub) ? (int) $claims->sub : null;
            } catch (AuthException) {
                // Ignore invalid access token during logout if refresh_token was provided
            }
        }

        $this->authService->logout($refreshToken, $userId);

        return $this->success(null, 'Logged out successfully.');
    }

    /**
     * GET /api/v1/me
     */
    public function me(): ResponseInterface
    {
        $user = $this->authUser();
        if ($user === null) {
            return $this->error('Unauthorized.', 401);
        }

        $payload = $user->toPublicArray();
        $db      = Database::connect();

        if ($user->isJobSeeker()) {
            $profile = $db->table('seeker_profiles')
                ->where('user_id', $user->id)
                ->get()
                ->getRowArray();
            $payload['seeker_profile'] = $profile;
        } elseif ($user->isEmployer()) {
            $company = $db->table('companies')
                ->where('user_id', $user->id)
                ->get()
                ->getRowArray();
            $payload['company'] = $company;
        }

        return $this->success($payload, 'Authenticated user profile.');
    }
}
