<?php

namespace App\Models;

use CodeIgniter\Model;

class OtpRequestModel extends Model
{
    protected $table            = 'otp_requests';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';

    protected $allowedFields = [
        'email',
        'phone',
        'otp_hash',
        'expires_at',
        'attempts',
        'verified',
    ];

    public function findLatestUnverifiedByEmail(string $email): ?array
    {
        $row = $this->where('email', strtolower(trim($email)))
            ->where('verified', 0)
            ->orderBy('id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function findRecentByEmail(string $email, int $withinSeconds = 60): ?array
    {
        $cutoff = date('Y-m-d H:i:s', time() - $withinSeconds);

        $row = $this->where('email', strtolower(trim($email)))
            ->where('created_at >=', $cutoff)
            ->orderBy('id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }
}
