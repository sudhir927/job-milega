<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <?php
        $proSub = db_connect()->table('subscriptions s')
            ->select('p.name AS plan_name')
            ->join('plans p', 'p.id = s.plan_id')
            ->where('s.user_id', (int) session()->get('web_user_id'))
            ->where('s.status', 'active')
            ->where('s.end_date >=', date('Y-m-d'))
            ->orderBy('s.id', 'DESC')
            ->get()
            ->getRowArray();
    ?>
    <?php
        $empRow = model(\App\Models\SeekerProfileModel::class)
            ->where('user_id', (int) session()->get('web_user_id'))
            ->first();
        $photoPath  = (string) ($empRow->photo ?? '');
        $isComplete = $photoPath !== '' && ! empty($profile['has_resume']) && ! empty($profile['skills']) && ! empty($profile['name']);
        $displayPct = $isComplete ? 100 : (int) $profile['profile_complete_percent'];
    ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <div class="d-flex align-items-center gap-2">
            <h1 class="h4 fw-bold mb-0">Job Seeker Dashboard</h1>
            <?php if ($proSub): ?>
                <span class="badge rounded-pill bg-primary px-3 py-1">
                    <i class="bi bi-patch-check-fill me-1"></i><?= esc($proSub['plan_name']) ?>
                </span>
            <?php endif; ?>
        </div>
        <?php if ($isComplete): ?>
            <span class="badge rounded-pill bg-success fs-6 px-3 py-2">
                <i class="bi bi-award-fill text-warning me-1"></i>Profile 100% Completed
            </span>
        <?php else: ?>
            <span class="badge bg-primary fs-6">Profile <?= $displayPct ?>% Complete</span>
        <?php endif; ?>
    </div>

    <div class="progress mb-2" style="height:8px;">
        <div class="progress-bar bg-success" style="width: <?= $displayPct ?>%"></div>
    </div>
    <?php
        $tips = [];
        if ($photoPath === '') { $tips[] = 'Upload profile photo'; }
        if (empty($profile['has_resume'])) { $tips[] = 'Upload your resume'; }
        if (empty($profile['skills'])) { $tips[] = 'Add your key skills'; }
    ?>
    <?php if ($tips !== []): ?>
        <div class="small text-secondary mb-4">
            <i class="bi bi-lightbulb text-warning me-1"></i><strong>Profile tips:</strong> <?= esc(implode(' • ', $tips)) ?> to get 2x recruiter views.
        </div>
    <?php else: ?>
        <div class="mb-4"></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="portal-card bg-white p-3 mb-3">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <?php if ($photoPath !== ''): ?>
                        <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="Profile Photo" class="rounded-circle border" style="width:72px;height:72px;object-fit:cover;">
                    <?php else: ?>
                        <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold fs-3" style="width:72px;height:72px;background:var(--jm-soft-blue);color:var(--jm-primary);">
                            <?= esc(mb_substr((string) ($profile['name'] ?? 'U'), 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <div class="fw-bold d-flex flex-wrap align-items-center gap-2">
                            <?= esc($profile['name'] ?? 'Job Seeker') ?>
                            <?php if ($isComplete): ?>
                                <i class="bi bi-award-fill text-warning fs-5" title="Profile Completed"></i>
                                <span class="badge rounded-pill text-bg-warning" style="font-size:.7rem;">Verified Profile</span>
                            <?php endif; ?>
                            <?php if ($proSub): ?>
                                <i class="bi bi-patch-check-fill text-primary" title="<?= esc($proSub['plan_name']) ?>"></i>
                                <span class="badge rounded-pill bg-primary" style="font-size:.7rem;"><?= esc($proSub['plan_name']) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="small text-secondary"><?= esc($profile['email'] ?? '') ?></div>
                    </div>
                </div>
                <form method="post" action="/seeker/photo" enctype="multipart/form-data" class="d-flex gap-2">
                    <?= csrf_field() ?>
                    <input type="file" name="photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp" required>
                    <button class="btn btn-sm btn-outline-primary text-nowrap">Upload Photo</button>
                </form>
            </div>
            <div class="portal-card bg-white p-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div class="fw-bold">Update Profile</div>
                    <div class="d-flex gap-2">
                        <a href="/seeker/resume-builder" class="btn btn-sm btn-accent rounded-pill px-3 fw-semibold"><i class="bi bi-stars me-1"></i>AI Resume Builder</a>
                        <a href="/seeker/profile-wizard" class="btn btn-sm btn-outline-primary rounded-pill">Step-by-Step Wizard</a>
                    </div>
                </div>
                <div class="card-body p-0">
                    <form method="post" action="/seeker/profile">
                        <?= csrf_field() ?>
                        <div class="mb-2"><label class="form-label small">Full Name</label><input type="text" name="name" class="form-control" value="<?= esc($profile['name'] ?? '') ?>"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Mobile</label><input type="text" name="phone" class="form-control" value="<?= esc($profile['phone'] ?? '') ?>" placeholder="9876543210"></div>
                            <div class="col-6">
                                <label class="form-label small">Gender</label>
                                <select name="gender" class="form-select">
                                    <option value="">Select</option>
                                    <?php foreach (['male', 'female', 'other'] as $g): ?>
                                        <option value="<?= $g ?>" <?= ($profile['gender'] ?? '') === $g ? 'selected' : '' ?>><?= ucfirst($g) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small">City</label>
                                <select name="city_id" class="form-select">
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($profile['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6"><label class="form-label small">Education</label><input type="text" name="education" class="form-control" value="<?= esc($profile['education'] ?? '') ?>" placeholder="12th Pass"></div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Experience (yrs)</label><input type="number" step="0.5" name="experience_years" class="form-control" value="<?= esc((string) ($profile['experience_years'] ?? '0')) ?>"></div>
                            <div class="col-6"><label class="form-label small">Expected Salary</label><input type="number" name="expected_salary" class="form-control" value="<?= esc((string) ($profile['expected_salary'] ?? '')) ?>"></div>
                        </div>
                        <div class="mb-2"><label class="form-label small">Skills (comma separated)</label><input type="text" name="skills" class="form-control" value="<?= esc(implode(', ', $profile['skills'] ?? [])) ?>" placeholder="Driving, Delivery"></div>
                        <div class="mb-3"><label class="form-label small">About</label><textarea name="about" rows="2" class="form-control"><?= esc($profile['about'] ?? '') ?></textarea></div>
                        <button class="btn btn-primary w-100">Save Profile</button>
                    </form>
                    <hr>
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-semibold">Resume</div>
                        <a href="/seeker/resume-builder" class="btn btn-sm btn-primary rounded-pill px-3"><i class="bi bi-magic me-1"></i>Build / Edit Resume</a>
                    </div>
                    <?php if (! empty($profile['has_resume'])): ?>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <a class="btn btn-outline-secondary btn-sm rounded-pill" href="/seeker/resume"><i class="bi bi-download me-1"></i>Download Resume</a>
                            <a class="btn btn-outline-primary btn-sm rounded-pill" href="/seeker/resume-wizard"><i class="bi bi-pencil-square me-1"></i>Edit Uploaded Resume</a>
                        </div>
                    <?php else: ?>
                        <p class="small text-muted">Add a PDF, DOC, or DOCX resume (maximum 5 MB), or build one with AI above.</p>
                    <?php endif; ?>
                    <form method="post" action="/seeker/resume" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <input type="file" name="resume" class="form-control mb-2" accept=".pdf,.doc,.docx" required>
                        <button class="btn btn-outline-primary w-100"><?= ! empty($profile['has_resume']) ? 'Replace Resume' : 'Upload Resume' ?></button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <?php
                $empRow = model(\App\Models\SeekerProfileModel::class)
                    ->where('user_id', (int) session()->get('web_user_id'))
                    ->first();
            ?>
            <?php if ($empRow && (! empty($empRow->current_company) || ! empty($empRow->current_title) || ! empty($empRow->notice_period) || ! empty($empRow->industry) || ! empty($empRow->department))): ?>
                <div class="portal-card bg-white p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="fw-bold"><i class="bi bi-briefcase me-1 text-primary"></i>Employment Details</div>
                        <a href="/seeker/profile-wizard" class="small fw-semibold text-decoration-none">Edit</a>
                    </div>
                    <div class="row g-2 small">
                        <?php if (! empty($empRow->current_title)): ?>
                            <div class="col-6"><span class="text-secondary">Job Title:</span> <strong class="d-block"><?= esc($empRow->current_title) ?></strong></div>
                        <?php endif; ?>
                        <?php if (! empty($empRow->current_company)): ?>
                            <div class="col-6"><span class="text-secondary">Company:</span> <strong class="d-block"><?= esc($empRow->current_company) ?></strong></div>
                        <?php endif; ?>
                        <?php if (! empty($empRow->employment_from)): ?>
                            <div class="col-6"><span class="text-secondary">Duration:</span> <strong class="d-block"><?= esc($empRow->employment_from) ?> – Present</strong></div>
                        <?php endif; ?>
                        <?php if (! empty($empRow->notice_period)): ?>
                            <div class="col-6"><span class="text-secondary">Notice Period:</span> <strong class="d-block"><?= esc($empRow->notice_period) ?></strong></div>
                        <?php endif; ?>
                        <?php if (! empty($empRow->industry)): ?>
                            <div class="col-6"><span class="text-secondary">Industry:</span> <strong class="d-block"><?= esc($empRow->industry) ?></strong></div>
                        <?php endif; ?>
                        <?php if (! empty($empRow->department)): ?>
                            <div class="col-6"><span class="text-secondary">Department:</span> <strong class="d-block"><?= esc($empRow->department) ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">My Applications (<?= count($applications) ?>)</div>
                <div class="list-group list-group-flush">
                    <?php if ($applications === []): ?>
                        <div class="list-group-item text-muted small py-3">You haven't applied to any jobs yet. <a href="/jobs">Browse jobs</a>.</div>
                    <?php else: ?>
                        <?php foreach ($applications as $app): ?>
                            <a href="/jobs/<?= esc($app['slug']) ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold"><?= esc($app['title']) ?></div>
                                    <div class="small text-muted"><?= esc($app['company_name']) ?> &bull; <?= esc($app['city_name']) ?></div>
                                </div>
                                <span class="badge bg-<?= $app['status'] === 'shortlisted' ? 'success' : ($app['status'] === 'rejected' ? 'danger' : 'secondary') ?>">
                                    <?= esc(ucfirst($app['status'])) ?>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Saved Jobs (<?= count($savedJobs) ?>)</div>
                <div class="list-group list-group-flush">
                    <?php if ($savedJobs === []): ?>
                        <div class="list-group-item text-muted small py-3">No saved jobs yet.</div>
                    <?php else: ?>
                        <?php foreach ($savedJobs as $sj): ?>
                            <a href="/jobs/<?= esc($sj['slug']) ?>" class="list-group-item list-group-item-action">
                                <div class="fw-semibold"><?= esc($sj['title']) ?></div>
                                <div class="small text-muted"><?= esc($sj['company_name']) ?> &bull; <?= esc($sj['city_name']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
