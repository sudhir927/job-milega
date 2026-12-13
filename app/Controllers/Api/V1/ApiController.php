<?php

namespace App\Controllers\Api\V1;

use App\Controllers\BaseController;
use App\Entities\UserEntity;
use App\Libraries\ApiResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Base controller for all JobSathi REST API v1 controllers.
 */
abstract class ApiController extends BaseController
{
    protected function success(mixed $data = null, string $message = 'OK', int $statusCode = 200): ResponseInterface
    {
        return ApiResponse::success($data, $message, $statusCode, $this->response);
    }

    protected function error(string $message = 'Request failed', int $statusCode = 400, mixed $data = null): ResponseInterface
    {
        return ApiResponse::error($message, $statusCode, $data, $this->response);
    }

    protected function authUser(): ?UserEntity
    {
        return Services::authContext()->user();
    }

    /**
     * Extract JSON body or POST form fields as an associative array.
     *
     * @return array<string, mixed>
     */
    protected function requestData(): array
    {
        $json = $this->request->getJSON(true);
        if (is_array($json)) {
            return $json;
        }

        $post = $this->request->getPost();

        return is_array($post) ? $post : [];
    }

    /**
     * Validate request payload against CI4 validation rules.
     *
     * @param array<string, mixed>               $data
     * @param array<string, string|array<mixed>> $rules
     * @param array<string, array<string, string>> $messages
     *
     * @return array<string, string>|null Validation errors or null when valid.
     */
    protected function validatePayload(array $data, array $rules, array $messages = []): ?array
    {
        $validation = Services::validation();
        $validation->reset();
        $validation->setRules($rules, $messages);

        if (! $validation->run($data)) {
            return $validation->getErrors();
        }

        return null;
    }
}
