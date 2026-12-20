<?php

namespace App\Services;

use App\Libraries\AuthException;
use App\Models\OtpRequestModel;
use App\Models\UserModel;
use Config\JobSathi;
use Config\Services;

/**
 * Handles Email OTP generation, rate limiting, delivery, and verification.
 */
class OtpService
{
    public const ALLOWED_ROLES = ['job_seeker', 'employer'];
    public const COOLDOWN_SECONDS = 60;
    public const IP_RATE_LIMIT_PER_MIN = 10;

    private JobSathi $config;
    private OtpRequestModel $otpModel;
    private UserModel $userModel;

    public function __construct(
        ?JobSathi $config = null,
        ?OtpRequestModel $otpModel = null,
        ?UserModel $userModel = null
    ) {
        $this->config    = $config ?? config(JobSathi::class);
        $this->otpModel  = $otpModel ?? model(OtpRequestModel::class);
        $this->userModel = $userModel ?? model(UserModel::class);
    }

    /**
     * Send a 6-digit OTP to the given email address.
     *
     * @return array<string, mixed>
     */
    public function sendEmailOtp(string $email, string $role, string $ipAddress): array
    {
        $email = strtolower(trim($email));
        $this->assertAllowedRole($role);

        $throttler = Services::throttler();
        $ipKey     = 'otp_ip_' . md5($ipAddress);
        if (! $throttler->check($ipKey, self::IP_RATE_LIMIT_PER_MIN, MINUTE)) {
            throw new AuthException('Too many OTP requests from this IP. Please try again later.', 429);
        }

        $existingUser = $this->userModel->findByEmail($email);
        if ($existingUser !== null) {
            if ($existingUser->isBlocked()) {
                throw new AuthException('Your account has been blocked. Please contact support.', 403);
            }
            if ($existingUser->role !== $role) {
                throw new AuthException('This email is already registered as ' . $existingUser->role . '.', 422);
            }
        }

        $recent = $this->otpModel->findRecentByEmail($email, self::COOLDOWN_SECONDS);
        if ($recent !== null) {
            throw new AuthException('Please wait 60 seconds before requesting another OTP.', 429);
        }

        $otp       = $this->generateOtpCode();
        $expiresIn = $this->config->otpExpirySeconds;
        $expiresAt = date('Y-m-d H:i:s', time() + $expiresIn);

        $this->otpModel->insert([
            'email'      => $email,
            'phone'      => null,
            'otp_hash'   => password_hash($otp, PASSWORD_DEFAULT),
            'expires_at' => $expiresAt,
            'attempts'   => 0,
            'verified'   => 0,
        ]);

        $hasResend = is_string(env('RESEND_API_KEY')) && trim((string) env('RESEND_API_KEY')) !== '';
        if ($this->config->otpDriver !== 'dev' || $hasResend) {
            $this->dispatchEmail($email, $otp, $expiresIn);
        }

        return [
            'email'      => $email,
            'expires_in' => $expiresIn,
            'cooldown'   => self::COOLDOWN_SECONDS,
        ];
    }

    /**
     * Verify a 6-digit OTP for the given email. Marks the OTP row verified on success.
     */
    public function verifyEmailOtpCode(string $email, string $otp, string $role): void
    {
        $email = strtolower(trim($email));
        $this->assertAllowedRole($role);

        $record = $this->otpModel->findLatestUnverifiedByEmail($email);
        if ($record === null) {
            throw new AuthException('No active OTP found for this email. Please request a new OTP.', 400);
        }

        if (strtotime((string) $record['expires_at']) < time()) {
            throw new AuthException('OTP has expired. Please request a new OTP.', 400);
        }

        $maxAttempts = $this->config->otpMaxAttempts;
        $attempts    = (int) $record['attempts'];
        if ($attempts >= $maxAttempts) {
            throw new AuthException('Maximum OTP attempts exceeded. Please request a new OTP.', 429);
        }

        if (! password_verify($otp, (string) $record['otp_hash'])) {
            $newAttempts = $attempts + 1;
            $this->otpModel->update($record['id'], ['attempts' => $newAttempts]);

            $remaining = max(0, $maxAttempts - $newAttempts);
            throw new AuthException(
                'Invalid OTP.',
                400,
                ['remaining_attempts' => $remaining]
            );
        }

        $this->otpModel->update($record['id'], ['verified' => 1]);
    }

    private function assertAllowedRole(string $role): void
    {
        if (! in_array($role, self::ALLOWED_ROLES, true)) {
            throw new AuthException('Invalid role for OTP authentication.', 422);
        }
    }

    private function generateOtpCode(): string
    {
        $hasResend = is_string(env('RESEND_API_KEY')) && trim((string) env('RESEND_API_KEY')) !== '';
        if ($this->config->otpDriver === 'dev' && ! $hasResend) {
            return $this->config->otpDevCode !== '' ? $this->config->otpDevCode : '123456';
        }

        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function dispatchEmail(string $toEmail, string $otp, int $expiresIn): void
    {
        $minutes   = max(1, (int) ceil($expiresIn / 60));
        $resendKey = trim((string) env('RESEND_API_KEY', ''));
        if ($resendKey !== '') {
            $ch = curl_init('https://api.resend.com/emails');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 12);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, is_dir('/var/www/html'));
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $resendKey,
                'Content-Type: application/json',
            ]);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode([
                'from'    => 'Job Milega <onboarding@resend.dev>',
                'to'      => [$toEmail],
                'subject' => 'Job Milega Login OTP',
                'html'    => "<div style=\"font-family:sans-serif;padding:20px;\"><h2 style=\"color:#3B5BFF;\">Job Milega</h2><p>Your verification OTP code is:</p><div style=\"font-size:28px;font-weight:bold;letter-spacing:6px;margin:16px 0;color:#0F172A;\">{$otp}</div><p>Valid for <strong>{$minutes} minutes</strong>. Do not share this code with anyone.</p></div>",
            ]));
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $err  = curl_error($ch);
            curl_close($ch);

            if ($code >= 200 && $code < 300) {
                return;
            }
            log_message('error', 'Resend OTP failed (HTTP {code}): {err} {body}', [
                'code' => $code,
                'err'  => $err,
                'body' => (string) $body,
            ]);
            throw new AuthException('Unable to send OTP email right now. Please try again.', 500);
        }

        $email   = Services::email();
        $email->setTo($toEmail);
        $email->setSubject('Job Milega Login OTP');
        $email->setMessage(
            "Your Job Milega verification code is {$otp}. It is valid for {$minutes} minutes. Do not share it with anyone."
        );

        if (! $email->send()) {
            log_message('error', 'Failed to send OTP email to {email}: {debug}', [
                'email' => $toEmail,
                'debug' => $email->printDebugger(['headers']),
            ]);
            throw new AuthException('Unable to send OTP email right now. Please try again.', 500);
        }
    }
}
