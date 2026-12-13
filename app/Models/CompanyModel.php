<?php

namespace App\Models;

use App\Entities\CompanyEntity;
use CodeIgniter\Model;

class CompanyModel extends Model
{
    protected $table            = 'companies';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = CompanyEntity::class;
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'user_id',
        'name',
        'logo',
        'industry',
        'size',
        'address',
        'city_id',
        'website',
        'about',
        'is_verified',
    ];

    public function findByUserId(int $userId): ?CompanyEntity
    {
        $row = $this->where('user_id', $userId)->first();

        return $row instanceof CompanyEntity ? $row : null;
    }
}
