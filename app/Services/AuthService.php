<?php

namespace App\Services;

use App\Entities\UserEntity;
use App\Libraries\AuthException;
use App\Libraries\JwtService;
use App\Models\RefreshTokenModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Coordinates OTP login, JWT token issuance/refresh/logout, and Admin login.
 */
class AuthService
{
    private OtpService $otpService;
    private JwtService $jwtService;
    private UserModel $userModel;
    private RefreshTokenModel $refreshTokenModel;

    public function __construct(
        ?OtpService $otpService = null,
        ?JwtService $jwtService = null,
        ?UserModel $userModel = null,
        ?RefreshTokenModel $refreshTokenModel = null
    ) {
        $this->otpService        = $otpService ?? new OtpService();
        $this->jwtService        = $jwtService ?? new JwtService();
        $this->userModel         = $userModel ?? model(UserModel::class);
        $this->refreshTokenModel = $refreshTokenModel ?? model(RefreshTokenModel::class);
    }

    /**
     * Verify Email OTP, auto-create user if needed, and return JWT access + refresh tokens.
     *
     * @return array<string, mixed>
     */
    public function loginWithEmailOtp(
        string $email,
        string $otp,
        string $role,
        ?string $ipAddress = null,
        ?string $userAgent = null
    ): array {
        $email = strtolower(trim($email));

        // Check existing user status/role before consuming OTP
        $existingUser = $this->userModel->findByEmail($email);
        if ($existingUser !== null) {
            if ($existingUser->isBlocked()) {
                throw new AuthException('Your account has been blocked. Please contact support.', 403);
            }
            if ($existingUser->role !== $role) {
                throw new AuthException('This email is already registered as ' . $existingUser->role . '.', 422);
            }
        }

        $this->otpService->verifyEmailOtpCode($email, $otp, $role);

        $now       = date('Y-m-d H:i:s');
        $isNewUser = false;

        if ($existingUser === null) {
            $isNewUser = true;
            $userId    = (int) $this->userModel->insert([
                'role'          => $role,
                'email'         => $email,
                'phone'         => null,
                'status'        => 'active',
                'last_login_at' => $now,
            ], true);

            if ($role === 'job_seeker') {
                Database::connect()->table('seeker_profiles')->insert([
                    'user_id'                  => $userId,
                    'experience_years'         => 0,
                    'profile_complete_percent' => 0,
                    'created_at'               => $now,
                    'updated_at'               => $now,
                ]);
            }

            $user = $this->userModel->find($userId);
        } else {
            $this->userModel->update($existingUser->id, ['last_login_at' => $now]);
            $user = $this->userModel->find($existingUser->id);
        }

        if (! $user instanceof UserEntity) {
            throw new AuthException('Unable to load user account.', 500);
        }

        return $this->buildTokenResponse($user, $isNewUser, $ipAddress, $userAgent);
    }

    /**
     * Rotate refresh token and issue a fresh JWT access + refresh pair.
     *
     * @return array<string, mixed>
     */
    public function refreshTokens(string $rawRefreshToken, ?string $ipAddress = null, ?string $userAgent = null): array
    {
        $tokenRow = $this->refreshTokenModel->findValidByRawToken($rawRefreshToken);
        if ($tokenRow === null) {
            throw new AuthException('Invalid or expired refresh token.', 401);
        }

        $user = $this->userModel->find((int) $tokenRow['user_id']);
        if (! $user instanceof UserEntity) {
            throw new AuthException('User account not found.', 401);
        }

        if ($user->isBlocked()) {
            $this->refreshTokenModel->revokeAllForUser((int) $user->id);
            throw new AuthException('Your account has been blocked.', 403);
        }

        // Rotate: revoke old token before issuing a new one
        $this->refreshTokenModel->update($tokenRow['id'], ['revoked_at' => date('Y-m-d H:i:s')]);

        return $this->buildTokenResponse($user, false, $ipAddress, $userAgent);
    }

    public function logout(?string $rawRefreshToken = null, ?int $userId = null): void
    {
        if ($rawRefreshToken !== null && $rawRefreshToken !== '') {
            $this->refreshTokenModel->revokeByRawToken($rawRefreshToken);
            return;
        }

        if ($userId !== null) {
            $this->refreshTokenModel->revokeAllForUser($userId);
        }
    }

    /**
     * Validate admin email & password for session-based web login.
     */
    public function attemptAdminLogin(string $email, string $password): UserEntity
    {
        $user = $this->userModel->findByEmail($email);

        if (! $user instanceof UserEntity || ! $user->isAdmin()) {
            throw new AuthException('Invalid email or password.', 401);
        }

        if ($user->isBlocked()) {
            throw new AuthException('Your admin account is blocked.', 403);
        }

        $hash = (string) ($user->password ?? '');
        $legacyPlaintext = $hash !== '' && hash_equals($hash, $password);
        if (! $legacyPlaintext && ($hash === '' || ! password_verify($password, $hash))) {
            throw new AuthException('Invalid email or password.', 401);
        }

        $updates = ['last_login_at' => date('Y-m-d H:i:s')];
        if ($legacyPlaintext) {
            $updates['password'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $this->userModel->update($user->id, $updates);

        return $this->userModel->find($user->id);
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTokenResponse(
        UserEntity $user,
        bool $isNewUser,
        ?string $ipAddress,
        ?string $userAgent
    ): array {
        $accessToken = $this->jwtService->issueAccessToken($user);
        $refresh     = $this->jwtService->issueRefreshToken((int) $user->id, $ipAddress, $userAgent);

        return [
            'token_type'         => 'Bearer',
            'access_token'       => $accessToken,
            'expires_in'         => $this->jwtService->getAccessTtl(),
            'refresh_token'      => $refresh['token'],
            'refresh_expires_in' => $refresh['expires_in'],
            'is_new_user'        => $isNewUser,
            'user'               => $user->toPublicArray(),
        ];
    }
}
