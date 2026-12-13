<?php

namespace App\Entities;

use CodeIgniter\Entity\Entity;

class JobEntity extends Entity
{
    protected $casts = [
        'id'             => 'integer',
        'company_id'     => 'integer',
        'employer_id'    => 'integer',
        'category_id'    => 'integer',
        'city_id'        => 'integer',
        'salary_min'     => '?integer',
        'salary_max'     => '?integer',
        'experience_min' => 'float',
        'openings'       => 'integer',
        'skills'         => '?json-array',
        'is_featured'    => 'boolean',
        'views_count'    => 'integer',
        'applies_count'  => 'integer',
    ];

    protected $dates = ['expires_at', 'created_at', 'updated_at'];
}
