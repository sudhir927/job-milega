<?php

namespace App\Models;

use App\Entities\UserEntity;
use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = UserEntity::class;
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'role',
        'name',
        'phone',
        'email',
        'password',
        'status',
        'last_login_at',
    ];

    public function findByEmail(string $email): ?UserEntity
    {
        $normalized = strtolower(trim($email));
        $row        = $this->where('email', $normalized)->first();

        return $row instanceof UserEntity ? $row : null;
    }
}
