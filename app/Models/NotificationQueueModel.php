<?php

namespace App\Models;

use CodeIgniter\Model;

class NotificationQueueModel extends Model
{
    protected $table            = 'notification_queue';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useTimestamps    = true;

    protected $allowedFields = [
        'notification_id',
        'user_id',
        'fcm_token',
        'title',
        'body',
        'type',
        'data',
        'attempts',
        'max_attempts',
        'status',
        'last_error',
        'next_retry_at',
        'sent_at',
    ];
}
