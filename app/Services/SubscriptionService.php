<?php

namespace App\Services;

use App\Libraries\ApiException;
use App\Models\JobModel;
use App\Models\PlanModel;
use App\Models\SubscriptionModel;
use Config\Database;

/**
 * Manages employer subscription quotas, plan limits, and credit consumption.
 */
class SubscriptionService
{
    private PlanModel $planModel;
    private SubscriptionModel $subscriptionModel;

    public function __construct(?PlanModel $planModel = null, ?SubscriptionModel $subscriptionModel = null)
    {
        $this->planModel         = $planModel ?? model(PlanModel::class);
        $this->subscriptionModel = $subscriptionModel ?? model(SubscriptionModel::class);
    }

    /**
     * Get the user's current active subscription with plan limits.
     * Auto-provisions the Free employer plan if no active subscription exists yet.
     *
     * @return array<string, mixed>
     */
    public function getOrProvisionActiveSubscription(int $userId, string $forRole = 'employer'): array
    {
        $row = $this->findActiveRow($userId);

        if ($row === null && $forRole === 'employer') {
            $freePlan = $this->planModel
                ->where('for_role', 'employer')
                ->where('is_active', 1)
                ->orderBy('price', 'ASC')
                ->orderBy('id', 'ASC')
                ->first();

            if (is_array($freePlan)) {
                $startDate = date('Y-m-d');
                $days      = max(1, (int) $freePlan['duration_days']);
                $endDate   = date('Y-m-d', strtotime("+{$days} days"));

                $this->subscriptionModel->insert([
                    'user_id'      => $userId,
                    'plan_id'      => (int) $freePlan['id'],
                    'start_date'   => $startDate,
                    'end_date'     => $endDate,
                    'jobs_used'    => 0,
                    'unlocks_used' => 0,
                    'status'       => 'active',
                ]);

                $row = $this->findActiveRow($userId);
            }
        }

        if ($row === null) {
            throw new ApiException('No active subscription plan available.', 403);
        }

        return $this->formatSubscription($row);
    }

    /**
     * Verify and consume 1 job post credit from the active subscription.
     *
     * @return array<string, mixed>
     */
    public function consumeJobPostCredit(int $userId, bool $isFeatured = false): array
    {
        $sub = $this->getOrProvisionActiveSubscription($userId, 'employer');

        if ($sub['jobs_remaining'] <= 0) {
            throw new ApiException('Job posting limit reached for your current plan. Please upgrade.', 403);
        }

        if ($isFeatured) {
            $featuredCount = model(JobModel::class)
                ->where('employer_id', $userId)
                ->where('is_featured', 1)
                ->whereIn('status', ['pending', 'active', 'paused'])
                ->countAllResults();

            if ($featuredCount >= $sub['featured_limit']) {
                throw new ApiException('Featured job limit reached for your current plan.', 403);
            }
        }

        $this->subscriptionModel->update($sub['subscription_id'], [
            'jobs_used' => $sub['jobs_used'] + 1,
        ]);

        return $this->getOrProvisionActiveSubscription($userId, 'employer');
    }

    /**
     * Verify and consume 1 contact unlock credit from the active subscription.
     *
     * @return array<string, mixed>
     */
    public function consumeContactUnlockCredit(int $userId): array
    {
        $sub = $this->getOrProvisionActiveSubscription($userId, 'employer');

        if ($sub['unlocks_remaining'] <= 0) {
            throw new ApiException('Contact unlock limit reached for your current plan. Please upgrade.', 403);
        }

        $this->subscriptionModel->update($sub['subscription_id'], [
            'unlocks_used' => $sub['unlocks_used'] + 1,
        ]);

        return $this->getOrProvisionActiveSubscription($userId, 'employer');
    }

    /**
     * Expire all active subscriptions whose end_date has passed.
     */
    public function expireOverdueSubscriptions(): int
    {
        $today = date('Y-m-d');
        $db    = Database::connect();

        $db->table('subscriptions')
            ->where('status', 'active')
            ->where('end_date <', $today)
            ->set(['status' => 'expired', 'updated_at' => date('Y-m-d H:i:s')])
            ->update();

        return (int) $db->affectedRows();
    }

    private function findActiveRow(int $userId): ?array
    {
        $today = date('Y-m-d');
        $db    = Database::connect();

        $row = $db->table('subscriptions s')
            ->select('s.id AS subscription_id, s.user_id, s.plan_id, s.start_date, s.end_date, s.jobs_used, s.unlocks_used, s.status, p.name AS plan_name, p.price, p.duration_days, p.job_posts_limit, p.contact_unlock_limit, p.featured_limit')
            ->join('plans p', 'p.id = s.plan_id')
            ->where('s.user_id', $userId)
            ->where('s.status', 'active')
            ->where('s.end_date >=', $today)
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getRowArray();

        return is_array($row) ? $row : null;
    }

    /**
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function formatSubscription(array $row): array
    {
        $jobLimit     = (int) $row['job_posts_limit'];
        $jobsUsed     = (int) $row['jobs_used'];
        $unlockLimit  = (int) $row['contact_unlock_limit'];
        $unlocksUsed  = (int) $row['unlocks_used'];

        return [
            'subscription_id'      => (int) $row['subscription_id'],
            'plan_id'              => (int) $row['plan_id'],
            'plan_name'            => $row['plan_name'],
            'price'                => (float) $row['price'],
            'start_date'           => $row['start_date'],
            'end_date'             => $row['end_date'],
            'status'               => $row['status'],
            'job_posts_limit'      => $jobLimit,
            'jobs_used'            => $jobsUsed,
            'jobs_remaining'       => max(0, $jobLimit - $jobsUsed),
            'contact_unlock_limit' => $unlockLimit,
            'unlocks_used'         => $unlocksUsed,
            'unlocks_remaining'    => max(0, $unlockLimit - $unlocksUsed),
            'featured_limit'       => (int) $row['featured_limit'],
        ];
    }
}
