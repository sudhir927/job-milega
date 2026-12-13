<?php

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use stdClass;

/**
 * Standard JSON response builder for all JobSathi API endpoints.
 * Envelope: {"status": true|false, "message": "...", "data": {...}}
 */
class ApiResponse
{
    /**
     * Build a raw envelope array/object payload.
     *
     * @param mixed $data
     * @return array{status: bool, message: string, data: mixed}
     */
    public static function payload(bool $status, string $message, mixed $data = null): array
    {
        return [
            'status'  => $status,
            'message' => $message,
            'data'    => self::normalizeData($data),
        ];
    }

    /**
     * Return a successful JSON API response.
     */
    public static function success(
        mixed $data = null,
        string $message = 'OK',
        int $statusCode = 200,
        ?ResponseInterface $response = null
    ): ResponseInterface {
        return self::send(true, $message, $data, $statusCode, $response);
    }

    /**
     * Return an error JSON API response.
     */
    public static function error(
        string $message = 'Request failed',
        int $statusCode = 400,
        mixed $data = null,
        ?ResponseInterface $response = null
    ): ResponseInterface {
        return self::send(false, $message, $data, $statusCode, $response);
    }

    private static function send(
        bool $status,
        string $message,
        mixed $data,
        int $statusCode,
        ?ResponseInterface $response
    ): ResponseInterface {
        $resp = $response ?? Services::response();

        return $resp
            ->setStatusCode($statusCode)
            ->setContentType('application/json', 'utf-8')
            ->setJSON(self::payload($status, $message, $data));
    }

    private static function normalizeData(mixed $data): mixed
    {
        if ($data === null || $data === []) {
            return new stdClass();
        }

        return $data;
    }
}
