<?php

namespace App\Libraries;

use App\Entities\UserEntity;

/**
 * Request-scoped authenticated user container populated by JwtAuthFilter.
 */
class AuthContext
{
    private ?UserEntity $user = null;
    private ?object $claims   = null;

    public function setUser(UserEntity $user, ?object $claims = null): void
    {
        $this->user   = $user;
        $this->claims = $claims;
    }

    public function user(): ?UserEntity
    {
        return $this->user;
    }

    public function userId(): ?int
    {
        return $this->user?->id;
    }

    public function claims(): ?object
    {
        return $this->claims;
    }

    public function clear(): void
    {
        $this->user   = null;
        $this->claims = null;
    }
}
