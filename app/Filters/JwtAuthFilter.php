<?php

namespace App\Filters;

use App\Entities\UserEntity;
use App\Libraries\ApiResponse;
use App\Libraries\AuthException;
use App\Libraries\JwtService;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Authenticates incoming API requests via Bearer JWT and populates AuthContext.
 */
class JwtAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (strtoupper($request->getMethod()) === 'OPTIONS') {
            return null;
        }

        $authHeader = $request->getHeaderLine('Authorization');
        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (! preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $authHeader, $matches)) {
            return ApiResponse::error('Authorization Bearer token is required.', 401);
        }

        try {
            $jwtService = new JwtService();
            $claims     = $jwtService->decodeAccessToken($matches[1]);
        } catch (AuthException $e) {
            return ApiResponse::error($e->getMessage(), $e->getStatusCode());
        }

        $userId = isset($claims->sub) ? (int) $claims->sub : 0;
        if ($userId <= 0) {
            return ApiResponse::error('Invalid token subject.', 401);
        }

        $user = model(UserModel::class)->find($userId);
        if (! $user instanceof UserEntity) {
            return ApiResponse::error('User account not found.', 401);
        }

        if ($user->isBlocked()) {
            return ApiResponse::error('Your account has been blocked.', 403);
        }

        Services::authContext()->setUser($user, $claims);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
