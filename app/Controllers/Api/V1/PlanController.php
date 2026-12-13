<?php

namespace App\Controllers\Api\V1;

use App\Libraries\ApiException;
use App\Services\PaymentService;
use App\Services\SubscriptionService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Subscription plans and current subscription endpoints.
 */
class PlanController extends ApiController
{
    /**
     * GET /api/v1/plans?for=employer
     */
    public function index(): ResponseInterface
    {
        $forRole = $this->request->getGet('for');
        $forRole = $forRole !== null ? trim((string) $forRole) : null;

        if ($forRole !== null && $forRole !== '' && ! in_array($forRole, ['employer', 'job_seeker'], true)) {
            return $this->error('Invalid role filter. Use employer or job_seeker.', 422);
        }

        $plans = (new PaymentService())->listPlans($forRole);

        return $this->success(['items' => $plans], 'Plans fetched successfully.');
    }

    /**
     * GET /api/v1/subscription/current
     */
    public function currentSubscription(): ResponseInterface
    {
        $user = $this->authUser();

        try {
            $sub = (new SubscriptionService())->getOrProvisionActiveSubscription((int) $user->id, $user->role);

            return $this->success($sub, 'Current subscription fetched.');
        } catch (ApiException $e) {
            return $this->error($e->getMessage(), $e->getStatusCode(), $e->getData());
        }
    }
}
