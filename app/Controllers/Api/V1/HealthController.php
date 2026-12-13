<?php

namespace App\Controllers\Api\V1;

use CodeIgniter\CodeIgniter;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Health check endpoint for verifying API v1 bootstrap and dependencies.
 */
class HealthController extends ApiController
{
    public function index(): ResponseInterface
    {
        return $this->success([
            'app'         => 'JobSathi API',
            'version'     => 'v1',
            'environment' => ENVIRONMENT,
            'ci_version'  => CodeIgniter::CI_VERSION,
            'php_version' => PHP_VERSION,
            'timestamp'   => date(DATE_ATOM),
        ], 'JobSathi API v1 is running');
    }
}
