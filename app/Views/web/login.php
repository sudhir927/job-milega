<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<?php $isEmployer = (($pendingRole ?? 'job_seeker') === 'employer'); ?>
<div class="container py-5">
    <div class="row g-4 justify-content-center align-items-start">
        <!-- Left Naukri-style Benefits Sidebar -->
        <div class="col-lg-4 d-none d-lg-block">
            <div class="portal-card p-4 bg-white">
                <div class="text-center mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width:64px;height:64px;background:var(--jm-soft-blue);color:var(--jm-primary);">
                        <i class="bi <?= $isEmployer ? 'bi-building-check' : 'bi-person-badge' ?> fs-2"></i>
                    </span>
                </div>
                <?php if ($isEmployer): ?>
                    <span class="badge rounded-pill mb-2 d-table mx-auto" style="background:var(--jm-soft-blue);color:var(--jm-primary);">Job Milega Recruiter</span>
                    <h2 class="h5 fw-bold text-center mb-3">Hire the right talent faster</h2>
                    <ul class="list-unstyled small text-secondary mb-0 d-grid gap-3">
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Post jobs and reach thousands of active candidates</span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Search verified resumes &amp; filter by skills and city</span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Unlock candidate contacts &amp; connect on WhatsApp</span>
                        </li>
                    </ul>
                <?php else: ?>
                    <h2 class="h5 fw-bold text-center mb-3">On registering, you can</h2>
                    <ul class="list-unstyled small text-secondary mb-0 d-grid gap-3">
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Build your profile and let recruiters find you</span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Get job postings delivered right to your email</span>
                        </li>
                        <li class="d-flex align-items-start gap-2">
                            <i class="bi bi-check-circle-fill text-success mt-1"></i>
                            <span>Find a job and grow your career on Job Milega</span>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Main Auth Card -->
        <div class="col-md-9 col-lg-7">
            <div class="portal-card bg-white p-4 p-md-5 shadow-sm">
                <?php if (empty($pendingEmail)): ?>
                    <ul class="nav nav-pills nav-fill mb-4 p-1 rounded-pill" style="background:var(--jm-bg);" id="authTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active rounded-pill fw-semibold" id="login-tab" data-bs-toggle="pill" data-bs-target="#login-pane" type="button" role="tab">
                                <?= $isEmployer ? 'Recruiter Login' : 'Login' ?>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link rounded-pill fw-semibold" id="register-tab" data-bs-toggle="pill" data-bs-target="#register-pane" type="button" role="tab">
                                <?= $isEmployer ? 'Register as Employer' : 'Register' ?>
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <!-- Login Pane -->
                        <div class="tab-pane fade show active" id="login-pane" role="tabpanel">
                            <h1 class="h4 fw-bold mb-1"><?= $isEmployer ? 'Recruiter Login' : 'Login to Job Milega' ?></h1>
                            <p class="text-secondary small mb-4">
                                <?= $isEmployer ? 'Access your employer dashboard, jobs, and candidate pipeline' : 'Quick passwordless Email OTP login for Job Seekers & Employers' ?>
                            </p>

                            <form method="post" action="/login/send-otp">
                                <?= csrf_field() ?>
                                <?php if ($isEmployer): ?>
                                    <input type="hidden" name="role" value="employer">
                                <?php else: ?>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">I want to</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="role" id="loginRoleSeeker" value="job_seeker" checked>
                                                <label class="btn btn-outline-primary w-100 rounded-3" for="loginRoleSeeker"><i class="bi bi-search me-1"></i>Find a Job</label>
                                            </div>
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="role" id="loginRoleEmp" value="employer">
                                                <label class="btn btn-outline-primary w-100 rounded-3" for="loginRoleEmp"><i class="bi bi-briefcase me-1"></i>Hire Talent</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold small"><?= $isEmployer ? 'Work Email ID' : 'Email ID' ?></label>
                                    <input type="email" name="email" class="form-control form-control-lg rounded-3" value="<?= esc(old('email')) ?>" placeholder="<?= $isEmployer ? 'hr@company.com' : 'Tell us your Email ID' ?>" required>
                                </div>
                                <button class="btn btn-primary btn-lg w-100 rounded-pill fw-semibold">Send 6-Digit OTP</button>
                            </form>
                        </div>

                        <!-- Register Pane -->
                        <div class="tab-pane fade" id="register-pane" role="tabpanel">
                            <h1 class="h4 fw-bold mb-1"><?= $isEmployer ? 'Create your Recruiter account' : 'Create your Job Milega profile' ?></h1>
                            <p class="text-secondary small mb-4">
                                <?= $isEmployer ? 'Start hiring verified talent on Job Milega' : 'Search & apply to jobs from India\'s growing job portal' ?>
                            </p>

                            <form method="post" action="/login/send-otp">
                                <?= csrf_field() ?>
                                <?php if ($isEmployer): ?>
                                    <input type="hidden" name="role" value="employer">
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Company Name<span class="text-danger">*</span></label>
                                        <input type="text" name="company_name" class="form-control rounded-3" placeholder="e.g. Acme Technologies Pvt Ltd" required>
                                    </div>
                                <?php else: ?>
                                    <div class="mb-3">
                                        <label class="form-label fw-semibold small">Account type<span class="text-danger">*</span></label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="role" id="regRoleSeeker" value="job_seeker" checked>
                                                <label class="btn btn-outline-primary w-100 rounded-3" for="regRoleSeeker">Job Seeker</label>
                                            </div>
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="role" id="regRoleEmp" value="employer">
                                                <label class="btn btn-outline-primary w-100 rounded-3" for="regRoleEmp">Employer</label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Full name<span class="text-danger">*</span></label>
                                    <input type="text" name="name" class="form-control rounded-3" placeholder="What is your name?" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small"><?= $isEmployer ? 'Work Email ID' : 'Email ID' ?><span class="text-danger">*</span></label>
                                    <input type="email" name="email" class="form-control rounded-3" placeholder="<?= $isEmployer ? 'hr@company.com' : 'Tell us your Email ID' ?>" required>
                                    <div class="form-text">We'll send your verification OTP to this email</div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Mobile number<span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-white">+91</span>
                                        <input type="tel" name="phone" class="form-control" maxlength="10" pattern="[0-9]{10}" placeholder="Enter your mobile number" required>
                                    </div>
                                </div>
                                <?php if (! $isEmployer): ?>
                                    <div class="mb-3" id="workStatusGroup">
                                        <label class="form-label fw-semibold small">Work status</label>
                                        <div class="row g-2">
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="work_status" id="wsExperienced" value="experienced" checked>
                                                <label class="btn btn-outline-secondary w-100 text-start p-3 rounded-3" for="wsExperienced">
                                                    <div class="fw-semibold text-dark small">I'm experienced</div>
                                                    <div class="text-muted" style="font-size:.75rem;">I have work experience</div>
                                                </label>
                                            </div>
                                            <div class="col-6">
                                                <input type="radio" class="btn-check" name="work_status" id="wsFresher" value="fresher">
                                                <label class="btn btn-outline-secondary w-100 text-start p-3 rounded-3" for="wsFresher">
                                                    <div class="fw-semibold text-dark small">I'm a fresher</div>
                                                    <div class="text-muted" style="font-size:.75rem;">I am a student / graduate</div>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <div class="form-check mb-4">
                                    <input class="form-check-input" type="checkbox" id="waUpdates" checked>
                                    <label class="form-check-label small text-secondary" for="waUpdates">
                                        Send me important updates &amp; alerts via Email and WhatsApp
                                    </label>
                                </div>
                                <button class="btn btn-primary btn-lg w-100 rounded-pill fw-semibold">
                                    <?= $isEmployer ? 'Register as Employer' : 'Register now' ?>
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="text-center mt-4 pt-3 border-top small text-secondary">
                        <?php if ($isEmployer): ?>
                            Looking for a job? <a href="/login" class="fw-semibold text-decoration-none">Job Seeker Login</a>
                        <?php else: ?>
                            Hiring talent? <a href="/login?role=employer" class="fw-semibold text-decoration-none">Recruiter Login</a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <h1 class="h4 fw-bold mb-1">Verify your Email</h1>
                    <p class="text-secondary small mb-3">Enter the 6-digit OTP sent to <strong><?= esc($pendingEmail) ?></strong> (<?= esc($pendingRole === 'employer' ? 'Employer' : 'Job Seeker') ?>)</p>
                    <?php if (config(\Config\JobSathi::class)->otpDriver === 'dev' && trim((string) env('RESEND_API_KEY', '')) === ''): ?>
                        <div class="alert alert-info py-2 small rounded-3">
                            <i class="bi bi-info-circle me-1"></i><strong>Dev Mode:</strong> Real email API not configured yet — use OTP <strong>123456</strong> to login.
                        </div>
                    <?php endif; ?>

                    <form method="post" action="/login/verify-otp">
                        <?= csrf_field() ?>
                        <input type="hidden" name="email" value="<?= esc($pendingEmail) ?>">
                        <input type="hidden" name="role" value="<?= esc($pendingRole) ?>">
                        <div class="mb-4">
                            <label class="form-label fw-semibold small">Enter 6-Digit OTP</label>
                            <input type="text" name="otp" class="form-control form-control-lg text-center rounded-3" maxlength="6" pattern="[0-9]{6}" placeholder="123456" required autofocus>
                        </div>
                        <button class="btn btn-primary btn-lg w-100 rounded-pill fw-semibold mb-2">Verify &amp; Continue</button>
                    </form>
                    <form method="post" action="/login/reset">
                        <?= csrf_field() ?>
                        <button class="btn btn-link btn-sm w-100 text-muted">Change email address</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const seekerRadio = document.getElementById('regRoleSeeker');
        const empRadio = document.getElementById('regRoleEmp');
        const workStatusGroup = document.getElementById('workStatusGroup');
        if (!seekerRadio || !empRadio || !workStatusGroup) return;

        function toggleWorkStatus() {
            workStatusGroup.style.display = empRadio.checked ? 'none' : '';
        }
        seekerRadio.addEventListener('change', toggleWorkStatus);
        empRadio.addEventListener('change', toggleWorkStatus);
        toggleWorkStatus();
    })();
</script>
<?= $this->endSection() ?>
