<?php

namespace App\Models;

use CodeIgniter\Model;

class RefreshTokenModel extends Model
{
    protected $table            = 'refresh_tokens';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'user_id',
        'token_hash',
        'expires_at',
        'revoked_at',
        'ip_address',
        'user_agent',
    ];

    public function findValidByRawToken(string $rawToken): ?array
    {
        $hash = hash('sha256', $rawToken);
        $now  = date('Y-m-d H:i:s');

        $row = $this->where('token_hash', $hash)
            ->where('revoked_at', null)
            ->where('expires_at >=', $now)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function revokeByRawToken(string $rawToken): bool
    {
        $hash = hash('sha256', $rawToken);

        return (bool) $this->where('token_hash', $hash)
            ->where('revoked_at', null)
            ->set(['revoked_at' => date('Y-m-d H:i:s')])
            ->update();
    }

    public function revokeAllForUser(int $userId): bool
    {
        return (bool) $this->where('user_id', $userId)
            ->where('revoked_at', null)
            ->set(['revoked_at' => date('Y-m-d H:i:s')])
            ->update();
    }
}
