<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * JobSathi application-specific configuration (JWT, OTP/MSG91, Razorpay, FCM, CORS).
 */
class JobSathi extends BaseConfig
{
    public string $jwtSecret = '';
    public string $jwtIssuer = 'jobsathi';
    public int $jwtAccessTtl = 900;
    public int $jwtRefreshTtl = 2592000;

    public string $otpDriver = 'dev';
    public string $otpDevCode = '123456';
    public int $otpExpirySeconds = 300;
    public int $otpMaxAttempts = 5;
    public string $msg91AuthKey = '';
    public string $msg91TemplateId = '';
    public string $msg91SenderId = 'JOBSATHI';

    public string $razorpayKeyId = '';
    public string $razorpayKeySecret = '';
    public string $razorpayWebhookSecret = '';

    public string $fcmProjectId = '';
    public string $fcmCredentialsPath = '';

    public string $corsAllowedOrigins = '*';

    public function __construct()
    {
        parent::__construct();

        $this->jwtSecret             = (string) env('jwt.secret', $this->jwtSecret);
        $this->jwtIssuer             = (string) env('jwt.issuer', $this->jwtIssuer);
        $this->jwtAccessTtl          = (int) env('jwt.accessTtl', $this->jwtAccessTtl);
        $this->jwtRefreshTtl         = (int) env('jwt.refreshTtl', $this->jwtRefreshTtl);

        $this->otpDriver             = (string) env('otp.driver', $this->otpDriver);
        if (is_dir('/var/www/html') && $this->otpDriver === 'dev') {
            $this->otpDriver = 'email';
        }
        $this->otpDevCode            = (string) env('otp.devCode', $this->otpDevCode);
        $this->otpExpirySeconds      = (int) env('otp.expirySeconds', $this->otpExpirySeconds);
        $this->otpMaxAttempts        = (int) env('otp.maxAttempts', $this->otpMaxAttempts);
        $this->msg91AuthKey          = (string) env('otp.msg91AuthKey', $this->msg91AuthKey);
        $this->msg91TemplateId       = (string) env('otp.msg91TemplateId', $this->msg91TemplateId);
        $this->msg91SenderId         = (string) env('otp.msg91SenderId', $this->msg91SenderId);

        $this->razorpayKeyId         = (string) env('razorpay.keyId', $this->razorpayKeyId);
        $this->razorpayKeySecret     = (string) env('razorpay.keySecret', $this->razorpayKeySecret);
        $this->razorpayWebhookSecret = (string) env('razorpay.webhookSecret', $this->razorpayWebhookSecret);

        $this->fcmProjectId          = (string) env('fcm.projectId', $this->fcmProjectId);
        $this->fcmCredentialsPath    = (string) env('fcm.credentialsPath', $this->fcmCredentialsPath);

        $this->corsAllowedOrigins    = (string) env('cors.allowedOrigins', $this->corsAllowedOrigins);
    }
}
