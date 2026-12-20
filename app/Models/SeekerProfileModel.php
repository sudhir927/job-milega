<?php

namespace App\Models;

use App\Entities\SeekerProfileEntity;
use CodeIgniter\Model;

class SeekerProfileModel extends Model
{
    protected $table            = 'seeker_profiles';
    protected $primaryKey       = 'user_id';
    protected $useAutoIncrement = false;
    protected $returnType       = SeekerProfileEntity::class;
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'user_id',
        'gender',
        'dob',
        'city_id',
        'education',
        'experience_years',
        'expected_salary',
        'skills',
        'languages',
        'resume_path',
        'photo',
        'about',
        'profile_complete_percent',
        'is_employed',
        'current_company',
        'current_title',
        'employment_from',
        'salary_currency',
        'notice_period',
        'industry',
        'department',
        'experience_history_json',
        'education_history_json',
        'certificates_json',
    ];
}
