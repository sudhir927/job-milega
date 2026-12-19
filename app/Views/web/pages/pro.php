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
