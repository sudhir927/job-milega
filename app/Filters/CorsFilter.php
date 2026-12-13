<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\JobSathi;
use Config\Services;

/**
 * CORS filter for API routes, including OPTIONS preflight support.
 */
class CorsFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $response = Services::response();
        $this->applyHeaders($request, $response);

        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return $response->setStatusCode(204);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        $this->applyHeaders($request, $response);

        return $response;
    }

    private function applyHeaders(RequestInterface $request, ResponseInterface $response): void
    {
        $config  = config(JobSathi::class);
        $allowed = trim($config->corsAllowedOrigins);
        $origin  = $request->getHeaderLine('Origin');

        if ($allowed === '*') {
            $response->setHeader('Access-Control-Allow-Origin', '*');
        } elseif ($origin !== '') {
            $origins = array_map('trim', explode(',', $allowed));
            if (in_array($origin, $origins, true)) {
                $response->setHeader('Access-Control-Allow-Origin', $origin);
                $response->setHeader('Vary', 'Origin');
            }
        }

        $response->setHeader('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $response->setHeader(
            'Access-Control-Allow-Headers',
            'Authorization, Content-Type, Accept, Origin, X-Requested-With, Accept-Language, X-App-Version'
        );
        $response->setHeader('Access-Control-Max-Age', '7200');
    }
}
