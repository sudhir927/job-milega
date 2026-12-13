<?php

namespace App\Commands;

use App\Services\SubscriptionService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/**
 * Cron command to expire overdue subscriptions:
 *   php spark subscriptions:expire
 */
class ExpireSubscriptions extends BaseCommand
{
    protected $group       = 'JobSathi';
    protected $name        = 'subscriptions:expire';
    protected $description = 'Mark active subscriptions whose end_date has passed as expired.';

    public function run(array $params)
    {
        $count = (new SubscriptionService())->expireOverdueSubscriptions();
        CLI::write("Expired {$count} overdue subscription(s).", 'green');
    }
}
