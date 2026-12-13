<?php

namespace App\Models;

use App\Entities\JobEntity;
use CodeIgniter\Model;

class JobModel extends Model
{
    protected $table            = 'jobs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = JobEntity::class;
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'company_id',
        'employer_id',
        'category_id',
        'city_id',
        'title',
        'slug',
        'description',
        'salary_min',
        'salary_max',
        'salary_type',
        'job_type',
        'experience_min',
        'education_req',
        'gender_pref',
        'openings',
        'locality',
        'skills',
        'contact_phone',
        'status',
        'reject_reason',
        'is_featured',
        'expires_at',
        'views_count',
        'applies_count',
    ];
}
