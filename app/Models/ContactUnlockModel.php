<?php

namespace App\Models;

use CodeIgniter\Model;

class ContactUnlockModel extends Model
{
    protected $table            = 'contact_unlocks';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'employer_id',
        'seeker_id',
        'job_id',
        'unlocked_at',
    ];
}
