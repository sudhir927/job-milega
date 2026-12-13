<?php

namespace App\Commands;

use App\Services\NotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Daily cron command to send matching job digest notifications:
 *   php spark notifications:daily-digest
 */
class DailyJobDigest extends BaseCommand
{
    protected $group       = 'JobSathi';
    protected $name        = 'notifications:daily-digest';
    protected $description = 'Send daily matching jobs digest notifications to active job seekers.';

    public function run(array $params)
    {
        $count = (new NotificationService())->sendDailyMatchingJobsDigest();
        CLI::write("Sent daily job digest to {$count} seeker(s).", 'green');
    }
}
