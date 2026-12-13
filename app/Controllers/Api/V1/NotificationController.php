<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Models\DeviceTokenModel;
use App\Services\NotificationService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Device FCM token registration and in-app notification endpoints.
 */
class NotificationController extends ApiController
{
    private NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    /**
     * POST /api/v1/device-token
     */
    public function registerToken(): ResponseInterface
    {
        $data   = $this->requestData();
        $errors = $this->validatePayload($data, [
            'fcm_token' => 'required|string|min_length[10]|max_length[255]',
            'platform'  => 'permit_empty|in_list[android,ios,web]',
        ]);

        if ($errors !== null) {
            return $this->error('Validation failed.', 422, ['errors' => $errors]);
        }

        $res = $this->notificationService->registerDeviceToken(
            (int) $this->authUser()->id,
            (string) $data['fcm_token'],
            (string) ($data['platform'] ?? 'android')
        );

        return $this->success($res, 'Device token registered.');
    }

    /**
     * DELETE /api/v1/device-token
     */
    public function unregisterToken(): ResponseInterface
    {
        $data      = $this->requestData();
        $fcmToken  = trim((string) ($data['fcm_token'] ?? $this->request->getGet('fcm_token') ?? ''));
        $userId    = (int) $this->authUser()->id;
        $model     = model(DeviceTokenModel::class);

        if ($fcmToken !== '') {
            $model->where('user_id', $userId)->where('fcm_token', $fcmToken)->delete();
        } else {
            $model->where('user_id', $userId)->delete();
        }

        return $this->success(null, 'Device token removed.');
    }

    /**
     * GET /api/v1/notifications
     * Supports ?unread_only=1, ?mark_read=1, ?page=1, ?per_page=20
     */
    public function index(): ResponseInterface
    {
        $page       = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage    = max(1, min(100, (int) ($this->request->getGet('per_page') ?? 20)));
        $unreadOnly = in_array((string) $this->request->getGet('unread_only'), ['1', 'true'], true);
        $markRead   = in_array((string) $this->request->getGet('mark_read'), ['1', 'true'], true);

        $result = $this->notificationService->listUserNotifications(
            (int) $this->authUser()->id,
            $unreadOnly,
            $markRead,
            $page,
            $perPage
        );

        return $this->success($result, 'Notifications fetched.');
    }

    /**
     * PATCH /api/v1/notifications/{id}/read
     */
    public function markRead(int $notificationId): ResponseInterface
    {
        try {
            $this->notificationService->markAsRead((int) $this->authUser()->id, $notificationId);

            return $this->success(['id' => $notificationId, 'is_read' => true], 'Notification marked as read.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }

    /**
     * POST /api/v1/notifications/read-all
     */
    public function markAllRead(): ResponseInterface
    {
        $updated = $this->notificationService->markAllAsRead((int) $this->authUser()->id);

        return $this->success(['marked_count' => $updated], 'All notifications marked as read.');
    }
}
