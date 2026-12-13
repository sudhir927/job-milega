<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class UserEntity extends Entity
{
    protected $casts = [
        'id' => 'integer',
    ];

    protected $dates = [
        'last_login_at',
        'created_at',
        'updated_at',
    ];

    public function isBlocked(): bool
    {
        return ($this->attributes['status'] ?? 'active') === 'blocked';
    }

    public function isAdmin(): bool
    {
        return ($this->attributes['role'] ?? '') === 'admin';
    }

    public function isEmployer(): bool
    {
        return ($this->attributes['role'] ?? '') === 'employer';
    }

    public function isJobSeeker(): bool
    {
        return ($this->attributes['role'] ?? '') === 'job_seeker';
    }

    /**
     * Public-safe user payload for API responses.
     *
     * @return array<string, mixed>
     */
    public function toPublicArray(): array
    {
        return [
            'id'            => (int) $this->attributes['id'],
            'role'          => $this->attributes['role'],
            'name'          => $this->attributes['name'] ?? null,
            'email'         => $this->attributes['email'] ?? null,
            'phone'         => $this->attributes['phone'] ?? null,
            'status'        => $this->attributes['status'] ?? 'active',
            'last_login_at' => $this->attributes['last_login_at'] ?? null,
        ];
    }
}
