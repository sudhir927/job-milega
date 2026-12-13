<?php

namespace App\Filters;

use App\Entities\UserEntity;
use App\Libraries\AuthException;
use App\Libraries\JwtService;
use App\Models\UserModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;

/**
 * Populates AuthContext when a valid Bearer JWT is provided on public endpoints.
 * Guest requests (or requests without Authorization header) pass through untouched.
 */
class OptionalJwtFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $authHeader = $request->getHeaderLine('Authorization');
        if ($authHeader === '' && isset($_SERVER['HTTP_AUTHORIZATION'])) {
            $authHeader = (string) $_SERVER['HTTP_AUTHORIZATION'];
        }

        if (! preg_match('/^\s*Bearer\s+(\S+)\s*$/i', $authHeader, $matches)) {
            return null;
        }

        try {
            $claims = (new JwtService())->decodeAccessToken($matches[1]);
        } catch (AuthException) {
            return null;
        }

        $userId = isset($claims->sub) ? (int) $claims->sub : 0;
        if ($userId <= 0) {
            return null;
        }

        $user = model(UserModel::class)->find($userId);
        if ($user instanceof UserEntity && ! $user->isBlocked()) {
            Services::authContext()->setUser($user, $claims);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
        return $response;
    }
}
