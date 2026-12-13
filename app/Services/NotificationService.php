<?php

namespace App\Services;

use App\Libraries\ApiException;
use App\Libraries\FcmClientInterface;
use App\Models\DeviceTokenModel;
use App\Models\NotificationModel;
use App\Models\NotificationQueueModel;
use Config\Database;
use Config\Services;

/**
 * Manages in-app notifications, Firebase FCM push delivery, retry queue, reminders, and job digests.
 */
class NotificationService
{
    private NotificationModel $notificationModel;
    private DeviceTokenModel $deviceTokenModel;
    private NotificationQueueModel $queueModel;
    private FcmClientInterface $fcmClient;

    public function __construct(
        ?NotificationModel $notificationModel = null,
        ?DeviceTokenModel $deviceTokenModel = null,
        ?NotificationQueueModel $queueModel = null,
        ?FcmClientInterface $fcmClient = null
    ) {
        $this->notificationModel = $notificationModel ?? model(NotificationModel::class);
        $this->deviceTokenModel  = $deviceTokenModel ?? model(DeviceTokenModel::class);
        $this->queueModel        = $queueModel ?? model(NotificationQueueModel::class);
        $this->fcmClient         = $fcmClient ?? Services::fcmClient();
    }

    /**
     * Save DB notification and dispatch FCM push to user's registered devices (queuing failures for retry).
     *
     * @param array<string, mixed> $data
     */
    public function send(int $userId, string $title, string $body, string $type = 'general', array $data = []): int
    {
        $cleanTitle = substr(trim($title), 0, 150);
        $cleanBody  = substr(trim($body), 0, 255);
        $cleanType  = substr(trim($type), 0, 50);
        $encoded    = $data !== [] ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;

        $notificationId = (int) $this->notificationModel->insert([
            'user_id' => $userId,
            'title'   => $cleanTitle,
            'body'    => $cleanBody,
            'type'    => $cleanType,
            'data'    => $encoded,
            'is_read' => 0,
        ], true);

        $tokens = $this->deviceTokenModel->where('user_id', $userId)->findAll();
        foreach ($tokens as $tokenRow) {
            $token  = (string) $tokenRow['fcm_token'];
            $result = $this->fcmClient->sendToToken($token, $cleanTitle, $cleanBody, $cleanType, $data);

            if ($result['success']) {
                continue;
            }

            if ($result['invalid_token']) {
                $this->deviceTokenModel->delete($tokenRow['id']);
                continue;
            }

            $this->queueModel->insert([
                'notification_id' => $notificationId,
                'user_id'         => $userId,
                'fcm_token'       => $token,
                'title'           => $cleanTitle,
                'body'            => $cleanBody,
                'type'            => $cleanType,
                'data'            => $encoded,
                'attempts'        => 1,
                'max_attempts'    => 3,
                'status'          => 'pending',
                'last_error'      => substr((string) ($result['error'] ?? 'Unknown FCM error'), 0, 255),
                'next_retry_at'   => date('Y-m-d H:i:s', strtotime('+5 minutes')),
            ]);
        }

        return $notificationId;
    }

    /**
     * Register or reassign a device FCM token for the authenticated user.
     *
     * @return array<string, mixed>
     */
    public function registerDeviceToken(int $userId, string $fcmToken, string $platform = 'android'): array
    {
        $fcmToken = trim($fcmToken);
        $existing = $this->deviceTokenModel->where('fcm_token', $fcmToken)->first();

        if (is_array($existing)) {
            $this->deviceTokenModel->update($existing['id'], [
                'user_id'  => $userId,
                'platform' => $platform,
            ]);
            $id = (int) $existing['id'];
        } else {
            $id = (int) $this->deviceTokenModel->insert([
                'user_id'   => $userId,
                'fcm_token' => $fcmToken,
                'platform'  => $platform,
            ], true);
        }

        return [
            'id'        => $id,
            'fcm_token' => $fcmToken,
            'platform'  => $platform,
        ];
    }

    /**
     * Fetch user's notifications with unread count and optional mark_read behavior.
     *
     * @return array<string, mixed>
     */
    public function listUserNotifications(
        int $userId,
        bool $unreadOnly,
        bool $markRead,
        int $page,
        int $perPage
    ): array {
        $builder = $this->notificationModel->where('user_id', $userId);
        if ($unreadOnly) {
            $builder->where('is_read', 0);
        }

        $total  = $builder->countAllResults(false);
        $offset = ($page - 1) * $perPage;
        $rows   = $builder
            ->orderBy('id', 'DESC')
            ->limit($perPage, $offset)
            ->get()
            ->getResultArray();

        $unreadCount = (int) model(NotificationModel::class)
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->countAllResults();

        if ($markRead && $unreadCount > 0) {
            $this->markAllAsRead($userId);
            $unreadCount = 0;
        }

        $items = array_map(static function (array $row) use ($markRead): array {
            $data = is_string($row['data']) && $row['data'] !== '' ? json_decode($row['data'], true) : $row['data'];

            return [
                'id'         => (int) $row['id'],
                'title'      => $row['title'],
                'body'       => $row['body'],
                'type'       => $row['type'],
                'data'       => is_array($data) ? $data : new \stdClass(),
                'is_read'    => $markRead ? true : (bool) $row['is_read'],
                'created_at' => $row['created_at'],
            ];
        }, $rows);

        return [
            'unread_count' => $unreadCount,
            'items'        => $items,
            'pagination'   => [
                'page'        => $page,
                'per_page'    => $perPage,
                'total'       => $total,
                'total_pages' => $total > 0 ? (int) ceil($total / $perPage) : 0,
            ],
        ];
    }

    public function markAsRead(int $userId, int $notificationId): void
    {
        $row = $this->notificationModel->find($notificationId);
        if (! is_array($row)) {
            throw new ApiException('Notification not found.', 404);
        }
        if ((int) $row['user_id'] !== $userId) {
            throw new ApiException('Forbidden.', 403);
        }

        $this->notificationModel->update($notificationId, ['is_read' => 1]);
    }

    public function markAllAsRead(int $userId): int
    {
        $db = Database::connect();
        $db->table('notifications')
            ->where('user_id', $userId)
            ->where('is_read', 0)
            ->set(['is_read' => 1, 'updated_at' => date('Y-m-d H:i:s')])
            ->update();

        return (int) $db->affectedRows();
    }

    /**
     * Process failed FCM deliveries scheduled for retry.
     *
     * @return array{processed: int, sent: int, retried: int, failed: int}
     */
    public function processRetryQueue(int $limit = 50): array
    {
        $now  = date('Y-m-d H:i:s');
        $rows = $this->queueModel
            ->where('status', 'pending')
            ->groupStart()
                ->where('next_retry_at', null)
                ->orWhere('next_retry_at <=', $now)
            ->groupEnd()
            ->orderBy('id', 'ASC')
            ->limit($limit)
            ->findAll();

        $stats = ['processed' => 0, 'sent' => 0, 'retried' => 0, 'failed' => 0];

        foreach ($rows as $row) {
            $stats['processed']++;
            $data   = is_string($row['data']) && $row['data'] !== '' ? json_decode($row['data'], true) : [];
            $result = $this->fcmClient->sendToToken(
                (string) $row['fcm_token'],
                (string) $row['title'],
                (string) $row['body'],
                (string) ($row['type'] ?? 'general'),
                is_array($data) ? $data : []
            );

            if ($result['success']) {
                $this->queueModel->update($row['id'], [
                    'status'  => 'sent',
                    'sent_at' => date('Y-m-d H:i:s'),
                ]);
                $stats['sent']++;
                continue;
            }

            if ($result['invalid_token']) {
                $this->deviceTokenModel->where('fcm_token', $row['fcm_token'])->delete();
                $this->queueModel->update($row['id'], [
                    'status'     => 'failed',
                    'last_error' => 'Unregistered device token',
                ]);
                $stats['failed']++;
                continue;
            }

            $attempts    = (int) $row['attempts'] + 1;
            $maxAttempts = (int) $row['max_attempts'];
            $exhausted   = $attempts >= $maxAttempts;

            $backoffMinutes = match ($attempts) {
                2       => 15,
                default => 60,
            };

            $this->queueModel->update($row['id'], [
                'attempts'      => $attempts,
                'status'        => $exhausted ? 'failed' : 'pending',
                'last_error'    => substr((string) ($result['error'] ?? 'Retry failed'), 0, 255),
                'next_retry_at' => $exhausted ? null : date('Y-m-d H:i:s', strtotime("+{$backoffMinutes} minutes")),
            ]);

            if ($exhausted) {
                $stats['failed']++;
            } else {
                $stats['retried']++;
            }
        }

        return $stats;
    }

    /**
     * Notify employer when admin approves or rejects a job.
     */
    public function notifyJobModeration(int $employerId, int $jobId, string $jobTitle, string $decision, ?string $reason = null): int
    {
        if ($decision === 'approved' || $decision === 'active') {
            return $this->send(
                $employerId,
                'Job Approved',
                "Your job '{$jobTitle}' is now live on JobSathi.",
                'job_approved',
                ['job_id' => $jobId]
            );
        }

        $body = $reason !== null && trim($reason) !== ''
            ? "Your job '{$jobTitle}' was rejected: {$reason}"
            : "Your job '{$jobTitle}' was rejected by admin.";

        return $this->send(
            $employerId,
            'Job Rejected',
            $body,
            'job_rejected',
            ['job_id' => $jobId, 'reason' => $reason]
        );
    }

    /**
     * Send reminders for paid subscriptions expiring within $withinDays days.
     */
    public function sendPlanExpiryReminders(int $withinDays = 3): int
    {
        $db        = Database::connect();
        $today     = date('Y-m-d');
        $cutoff    = date('Y-m-d', strtotime("+{$withinDays} days"));
        $todayStart = $today . ' 00:00:00';

        $rows = $db->table('subscriptions s')
            ->select('s.id AS subscription_id, s.user_id, s.end_date, p.name AS plan_name')
            ->join('plans p', 'p.id = s.plan_id')
            ->where('s.status', 'active')
            ->where('p.price >', 0)
            ->where('s.end_date >=', $today)
            ->where('s.end_date <=', $cutoff)
            ->get()
            ->getResultArray();

        $sentCount = 0;
        foreach ($rows as $row) {
            $userId = (int) $row['user_id'];
            $alreadySent = $this->notificationModel
                ->where('user_id', $userId)
                ->where('type', 'plan_expiry_reminder')
                ->where('created_at >=', $todayStart)
                ->first();

            if ($alreadySent !== null) {
                continue;
            }

            $this->send(
                $userId,
                'Plan Expiring Soon',
                "Your {$row['plan_name']} plan expires on {$row['end_date']}. Renew to keep hiring smoothly.",
                'plan_expiry_reminder',
                [
                    'subscription_id' => (int) $row['subscription_id'],
                    'end_date'        => $row['end_date'],
                ]
            );
            $sentCount++;
        }

        return $sentCount;
    }

    /**
     * Send daily matching jobs digest to active seekers based on their preferred city.
     */
    public function sendDailyMatchingJobsDigest(): int
    {
        $db         = Database::connect();
        $since      = date('Y-m-d H:i:s', strtotime('-24 hours'));
        $todayStart = date('Y-m-d') . ' 00:00:00';

        // Aggregate new active jobs per city in the last 24 hours (single query)
        $cityCounts = $db->table('jobs')
            ->select('city_id, COUNT(*) AS jobs_count, MAX(id) AS latest_job_id')
            ->where('status', 'active')
            ->where('created_at >=', $since)
            ->groupBy('city_id')
            ->get()
            ->getResultArray();

        if ($cityCounts === []) {
            return 0;
        }

        $cityMap = [];
        foreach ($cityCounts as $c) {
            $cityMap[(int) $c['city_id']] = [
                'count'         => (int) $c['jobs_count'],
                'latest_job_id' => (int) $c['latest_job_id'],
            ];
        }

        $seekers = $db->table('users u')
            ->select('u.id, sp.city_id, c.name AS city_name')
            ->join('seeker_profiles sp', 'sp.user_id = u.id')
            ->join('cities c', 'c.id = sp.city_id')
            ->where('u.role', 'job_seeker')
            ->where('u.status', 'active')
            ->whereIn('sp.city_id', array_keys($cityMap))
            ->get()
            ->getResultArray();

        $sentCount = 0;
        foreach ($seekers as $seeker) {
            $userId = (int) $seeker['id'];
            $cityId = (int) $seeker['city_id'];

            $alreadySent = $this->notificationModel
                ->where('user_id', $userId)
                ->where('type', 'daily_job_digest')
                ->where('created_at >=', $todayStart)
                ->first();

            if ($alreadySent !== null) {
                continue;
            }

            $info  = $cityMap[$cityId];
            $count = $info['count'];
            $city  = (string) $seeker['city_name'];

            $this->send(
                $userId,
                "{$count} New Jobs in {$city}",
                "{$count} matching jobs were posted in {$city} in the last 24 hours. Apply now!",
                'daily_job_digest',
                [
                    'city_id'       => $cityId,
                    'jobs_count'    => $count,
                    'latest_job_id' => $info['latest_job_id'],
                ]
            );
            $sentCount++;
        }

        return $sentCount;
    }
}
