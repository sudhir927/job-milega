<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<section class="portal-hero py-5">
    <div class="container text-center" style="max-width:820px;">
        <span class="badge rounded-pill px-3 py-1 mb-3 fw-semibold" style="background:var(--jm-soft-blue);color:var(--jm-primary);">by Job Milega 360</span>
        <h1 class="display-6 fw-bold mb-2">Accelerate your job search with <span style="color:#D97706;">PRO</span></h1>
        <p class="lead text-secondary mb-4">Get hired faster with smart resume tools, one-click auto apply, and curated interview preparation.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="/pricing" class="btn btn-accent rounded-pill px-4 fw-semibold"><i class="bi bi-lightning-charge-fill me-1"></i>Buy Pro Plan</a>
            <a href="/seeker/dashboard" class="btn btn-primary rounded-pill px-4 fw-semibold">Update Profile &amp; Resume</a>
            <a href="/jobs" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">Browse Jobs</a>
        </div>
    </div>
</section>

<div class="container py-5">
    <h2 class="h4 fw-bold text-center mb-4">Job Seeker Pro Plans</h2>
    <div class="row g-4 mb-5">
        <?php
            $proPlans = [
                ['name' => 'Pro Starter', 'price' => '500', 'days' => '30 days', 'badge' => 'Priority Tag', 'desc' => 'Show PRO badge on your profile & rank above free users.'],
                ['name' => 'Pro Plus', 'price' => '1,000', 'days' => '60 days', 'badge' => 'Most Popular', 'desc' => 'Top placement in recruiter searches + Priority shortlist tag.'],
                ['name' => 'Pro Max', 'price' => '2,000', 'days' => '90 days', 'badge' => 'Top Spotlight', 'desc' => 'Maximum visibility to top companies + Featured candidate tag.'],
            ];
        ?>
        <?php foreach ($proPlans as $pp): ?>
            <div class="col-md-4">
                <div class="portal-card job-card bg-white p-4 h-100 d-flex flex-column">
                    <span class="badge rounded-pill align-self-start mb-2" style="background:var(--jm-soft-blue);color:var(--jm-primary);"><?= esc($pp['badge']) ?></span>
                    <h3 class="h5 fw-bold mb-1"><?= esc($pp['name']) ?></h3>
                    <div class="fs-3 fw-bold text-primary mb-1">₹<?= esc($pp['price']) ?></div>
                    <div class="small text-secondary mb-3">Valid for <?= esc($pp['days']) ?></div>
                    <p class="small text-secondary flex-grow-1"><?= esc($pp['desc']) ?></p>
                    <?php if (session()->get('web_user_role') === 'job_seeker'): ?>
                        <button type="button" class="btn btn-primary rounded-pill w-100 fw-semibold mt-2 js-buy-pro" data-plan-name="<?= esc($pp['name']) ?>" data-amount="<?= (int) str_replace(',', '', $pp['price']) * 100 ?>">Buy <?= esc($pp['name']) ?></button>
                    <?php else: ?>
                        <a href="/login?role=job_seeker" class="btn btn-primary rounded-pill w-100 fw-semibold mt-2">Login &amp; Buy <?= esc($pp['name']) ?></a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="portal-card job-card bg-white p-4 h-100">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;background:var(--jm-soft-blue);color:var(--jm-primary);">
                    <i class="bi bi-file-earmark-person fs-4"></i>
                </div>
                <h2 class="h5 fw-bold mb-2">Resume &amp; Profile Boost</h2>
                <p class="small text-secondary mb-3">Upload your resume, highlight your top skills, and rank higher in recruiter searches.</p>
                <a href="/seeker/dashboard" class="small fw-semibold text-decoration-none">Go to Profile <i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="portal-card job-card bg-white p-4 h-100">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;background:#FFF5F2;color:var(--jm-accent);">
                    <i class="bi bi-lightning-charge fs-4"></i>
                </div>
                <h2 class="h5 fw-bold mb-2">Quick Auto Apply</h2>
                <p class="small text-secondary mb-3">Apply to matching roles in one click directly from job cards and save favorites.</p>
                <a href="/jobs" class="small fw-semibold text-decoration-none">Explore Jobs <i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
        <div class="col-md-4">
            <div class="portal-card job-card bg-white p-4 h-100">
                <div class="rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;background:#ECFDF5;color:#059669;">
                    <i class="bi bi-mic fs-4"></i>
                </div>
                <h2 class="h5 fw-bold mb-2">Interview Prep</h2>
                <p class="small text-secondary mb-3">Practice top company and role-specific interview questions before your call.</p>
                <a href="/interviews" class="small fw-semibold text-decoration-none">Start Prep <i class="bi bi-chevron-right"></i></a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if (session()->get('web_user_role') === 'job_seeker'): ?>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
    document.querySelectorAll('.js-buy-pro').forEach(btn => {
        btn.addEventListener('click', () => {
            const rzp = new Razorpay({
                key: '<?= esc(env('razorpay.keyId', 'rzp_test_R5yxdwAdZebmDN')) ?>',
                amount: Number(btn.dataset.amount),
                currency: 'INR',
                name: 'Job Milega Pro',
                description: btn.dataset.planName + ' (Job Seeker Pro)',
                handler: async function () {
                    const body = new URLSearchParams({
                        plan_name: btn.dataset.planName,
                        '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
                    });
                    await fetch('/seeker/pro/activate', { method: 'POST', body });
                    window.location.href = '/seeker/dashboard';
                }
            });
            rzp.open();
        });
    });
</script>
<?php endif; ?>
<?= $this->endSection() ?>
