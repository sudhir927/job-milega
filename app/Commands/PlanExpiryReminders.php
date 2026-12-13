<?php

namespace App\Commands;

use App\Services\NotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Cron command to remind employers before their paid plan expires:
 *   php spark notifications:expiry-reminders
 */
class PlanExpiryReminders extends BaseCommand
{
    protected $group       = 'JobSathi';
    protected $name        = 'notifications:expiry-reminders';
    protected $description = 'Send push/in-app reminders for paid plans expiring within 3 days.';

    public function run(array $params)
    {
        $days  = isset($params[0]) && is_numeric($params[0]) ? max(1, (int) $params[0]) : 3;
        $count = (new NotificationService())->sendPlanExpiryReminders($days);
        CLI::write("Sent {$count} plan expiry reminder(s).", 'green');
    }
}
