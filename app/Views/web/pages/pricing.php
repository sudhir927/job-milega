<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<section class="portal-hero py-5">
    <div class="container text-center">
        <span class="badge rounded-pill text-bg-primary-subtle text-primary mb-3">Hiring plans</span>
        <h1 class="display-6 fw-bold mb-2">Choose a plan for your hiring goals</h1>
        <p class="text-secondary mb-0">Post openings, reach candidates, and manage your hiring from one place.</p>
        <?php if ($isEmployer && is_array($currentPlan)): ?>
            <div class="alert alert-primary d-inline-block mt-4 mb-0">
                Current plan: <strong><?= esc($currentPlan['plan_name']) ?></strong>
                &middot; <?= (int) $currentPlan['jobs_remaining'] ?> job posts remaining
                &middot; <?= (int) $currentPlan['unlocks_remaining'] ?> contact unlocks remaining
            </div>
        <?php endif; ?>
    </div>
</section>

<div class="container py-5">
    <div id="payment-status" class="alert d-none" role="status" aria-live="polite"></div>
    <div class="row g-3 justify-content-center">
        <?php foreach ($plans as $plan): ?>
            <?php $isCurrent = $isEmployer && (int) ($currentPlan['plan_id'] ?? 0) === (int) $plan['id']; ?>
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="card portal-card shadow-sm h-100">
                    <div class="card-body d-flex flex-column p-4">
                        <?php if ($isCurrent): ?><span class="badge text-bg-primary align-self-start mb-2">Current plan</span><?php endif; ?>
                        <h2 class="h5 fw-bold"><?= esc($plan['name']) ?></h2>
                        <div class="display-6 fw-bold text-primary my-2">
                            <?= (float) $plan['price'] > 0 ? '₹' . number_format((float) $plan['price'], 0) : 'Free' ?>
                        </div>
                        <div class="small text-secondary mb-3">Valid for <?= (int) $plan['duration_days'] ?> days</div>
                        <ul class="list-unstyled small flex-grow-1 mb-4">
                            <li class="mb-2"><i class="bi bi-check2 text-success me-2"></i><?= (int) $plan['job_posts_limit'] ?> job posts</li>
                            <li class="mb-2"><i class="bi bi-check2 text-success me-2"></i><?= (int) $plan['contact_unlock_limit'] ?> candidate contact unlocks</li>
                            <li class="mb-2"><i class="bi bi-check2 text-success me-2"></i><?= (int) $plan['featured_limit'] ?> featured jobs</li>
                        </ul>
                        <?php if (! $isEmployer): ?>
                            <a href="/login?role=employer" class="btn btn-outline-primary w-100">Sign in to choose</a>
                        <?php elseif ($isCurrent): ?>
                            <a href="/employer/dashboard" class="btn btn-outline-primary w-100">Go to dashboard</a>
                        <?php elseif ((float) $plan['price'] <= 0): ?>
                            <a href="/employer/dashboard" class="btn btn-outline-primary w-100">Included with your account</a>
                        <?php else: ?>
                            <button type="button" class="btn btn-primary w-100 js-buy-plan" data-plan-id="<?= (int) $plan['id'] ?>">Continue to payment</button>
                        <?php endif; ?>
                    </div>
                </article>
            </div>
        <?php endforeach; ?>
    </div>
    <?php if ($isEmployer): ?>
        <input type="hidden" id="csrf-name" value="<?= esc(csrf_token()) ?>">
        <input type="hidden" id="csrf-hash" value="<?= esc(csrf_hash()) ?>">
    <?php endif; ?>
</div>
<?= $this->endSection() ?>

<?php if ($isEmployer): ?>
    <?= $this->section('scripts') ?>
    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <script>
        const statusBox = document.getElementById('payment-status');
        const csrfName = document.getElementById('csrf-name').value;
        const csrfHash = document.getElementById('csrf-hash');

        function showPaymentMessage(message, success = false) {
            statusBox.className = `alert ${success ? 'alert-success' : 'alert-danger'}`;
            statusBox.textContent = message;
        }

        async function sendPaymentRequest(url, values) {
            const body = new URLSearchParams(values);
            body.set(csrfName, csrfHash.value);
            const response = await fetch(url, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body
            });
            const result = await response.json();
            if (result.csrf_hash) csrfHash.value = result.csrf_hash;
            if (!response.ok || result.status !== true) throw new Error(result.message || 'The payment request failed.');
            return result.data;
        }

        document.querySelectorAll('.js-buy-plan').forEach(button => {
            button.addEventListener('click', async () => {
                button.disabled = true;
                button.textContent = 'Preparing checkout…';
                try {
                    const order = await sendPaymentRequest('/employer/payments/create-order', {
                        plan_id: button.dataset.planId
                    });
                    const checkout = new Razorpay({
                        key: order.key_id,
                        amount: order.amount_paise,
                        currency: order.currency,
                        name: 'JobSathi',
                        description: `${order.plan.name} hiring plan`,
                        order_id: order.razorpay_order_id,
                        handler: async payment => {
                            try {
                                await sendPaymentRequest('/employer/payments/verify', {
                                    razorpay_order_id: payment.razorpay_order_id,
                                    razorpay_payment_id: payment.razorpay_payment_id,
                                    razorpay_signature: payment.razorpay_signature
                                });
                                showPaymentMessage('Payment confirmed. Your plan is active.', true);
                                window.location.reload();
                            } catch (error) {
                                showPaymentMessage(error.message);
                            }
                        },
                        theme: { color: '#2457C5' }
                    });
                    checkout.on('payment.failed', event => {
                        showPaymentMessage(event.error?.description || 'Payment was not completed.');
                    });
                    checkout.open();
                } catch (error) {
                    showPaymentMessage(error.message);
                } finally {
                    button.disabled = false;
                    button.textContent = 'Continue to payment';
                }
            });
        });
    </script>
    <?= $this->endSection() ?>
<?php endif; ?>
