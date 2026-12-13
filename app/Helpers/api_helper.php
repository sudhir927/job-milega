<?php

use App\Libraries\ApiResponse;
use CodeIgniter\HTTP\ResponseInterface;

if (! function_exists('api_success')) {
    /**
     * Return a standard success JSON response.
     */
    function api_success(mixed $data = null, string $message = 'OK', int $statusCode = 200): ResponseInterface
    {
        return ApiResponse::success($data, $message, $statusCode);
    }
}

if (! function_exists('api_error')) {
    /**
     * Return a standard error JSON response.
     */
    function api_error(string $message = 'Request failed', int $statusCode = 400, mixed $data = null): ResponseInterface
    {
        return ApiResponse::error($message, $statusCode, $data);
    }
}
