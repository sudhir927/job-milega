<?php

namespace App\Models;

use CodeIgniter\Model;

class PlanModel extends Model
{
    protected $table            = 'plans';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'name',
        'for_role',
        'price',
        'duration_days',
        'job_posts_limit',
        'contact_unlock_limit',
        'featured_limit',
        'is_active',
    ];
}
