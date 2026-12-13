<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class SeekerProfileEntity extends Entity
{
    protected $casts = [
        'user_id'                  => 'integer',
        'city_id'                  => '?integer',
        'experience_years'         => 'float',
        'expected_salary'          => '?integer',
        'skills'                   => '?json-array',
        'languages'                => '?json-array',
        'profile_complete_percent' => 'integer',
    ];

    protected $dates = [
        'created_at',
        'updated_at',
    ];
}
