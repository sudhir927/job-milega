<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class CompanyEntity extends Entity
{
    protected $casts = [
        'id'          => 'integer',
        'user_id'     => 'integer',
        'city_id'     => '?integer',
        'is_verified' => 'boolean',
    ];

    protected $dates = ['created_at', 'updated_at'];
}
