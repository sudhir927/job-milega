<?php

namespace App\Commands;

use App\Services\NotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Cron worker to retry failed FCM push deliveries:
 *   php spark notifications:retry
 */
class RetryNotificationQueue extends BaseCommand
{
    protected $group       = 'JobSathi';
    protected $name        = 'notifications:retry';
    protected $description = 'Process pending FCM notification retries from the DB queue.';

    public function run(array $params)
    {
        $stats = (new NotificationService())->processRetryQueue(50);
        CLI::write(
            "Processed: {$stats['processed']}, Sent: {$stats['sent']}, Retried: {$stats['retried']}, Failed: {$stats['failed']}",
            'green'
        );
    }
}
