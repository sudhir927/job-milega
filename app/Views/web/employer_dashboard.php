<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex align-items-center gap-2 mb-3">
        <h1 class="h4 fw-bold mb-0">Employer Dashboard</h1>
        <?php if (! empty($dashboard['plan_remaining']['plan_name']) && strtolower((string) $dashboard['plan_remaining']['plan_name']) !== 'free'): ?>
            <span class="badge rounded-pill px-3 py-1" style="background:linear-gradient(135deg,#FF7555,#F59E0B);color:#fff;">
                <i class="bi bi-patch-check-fill me-1"></i>Premium
            </span>
        <?php endif; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="portal-card job-card p-3 h-100">
                <div class="small text-secondary fw-semibold">Active Jobs</div>
                <div class="fs-3 fw-bold text-success mt-1"><?= (int) $dashboard['active_jobs'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="portal-card job-card p-3 h-100">
                <div class="small text-secondary fw-semibold">Pending Approval</div>
                <div class="fs-3 fw-bold text-warning mt-1"><?= (int) $dashboard['pending_jobs'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="portal-card job-card p-3 h-100">
                <div class="small text-secondary fw-semibold">Total Applicants</div>
                <div class="fs-3 fw-bold text-primary mt-1"><?= (int) $dashboard['total_applicants'] ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="portal-card job-card p-3 h-100" style="background:linear-gradient(135deg,#EEF2FF 0%,#FFFFFF 100%);">
                <div class="d-flex justify-content-between align-items-center">
                    <span class="small text-secondary fw-semibold">Current Plan</span>
                    <span class="badge rounded-pill text-bg-primary"><?= esc($dashboard['plan_remaining']['plan_name'] ?? 'Free') ?></span>
                </div>
                <div class="small mt-2">
                    <strong><?= (int) ($dashboard['plan_remaining']['jobs_remaining'] ?? 0) ?></strong> job posts left &bull;
                    <strong><?= (int) ($dashboard['plan_remaining']['unlocks_remaining'] ?? 0) ?></strong> DB unlocks left
                </div>
                <a href="/pricing" class="btn btn-accent btn-sm rounded-pill w-100 mt-2 fw-semibold">
                    <i class="bi bi-lightning-charge-fill me-1"></i>Upgrade Plan
                </a>
            </div>
        </div>
    </div>
    <div class="d-flex justify-content-end mb-3">
        <a class="btn btn-outline-primary" href="/employer/candidates"><i class="bi bi-search me-1"></i>Search Candidates</a>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Company Profile</div>
                <div class="card-body">
                    <?php $co = $dashboard['company'] ?? []; ?>
                    <?php if (! empty($co)): ?>
                        <div class="alert <?= ! empty($co['is_verified']) ? 'alert-success' : 'alert-info' ?> py-2 small" role="status">
                            <?php if (! empty($co['is_verified'])): ?>
                                Company profile verified and visible in the public directory.
                            <?php else: ?>
                                Company profile saved. It will appear in the public directory after admin verification.
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <form method="post" action="/employer/company" enctype="multipart/form-data">
                        <?= csrf_field() ?>
                        <div class="d-flex align-items-center gap-3 mb-3">
                            <?php if (! empty($co['logo'])): ?>
                                <img src="/<?= esc(ltrim((string) $co['logo'], '/')) ?>" alt="Company Logo" class="rounded border bg-white" style="width:56px;height:56px;object-fit:contain;">
                            <?php else: ?>
                                <div class="rounded d-flex align-items-center justify-content-center fw-bold fs-4" style="width:56px;height:56px;background:var(--jm-soft-blue);color:var(--jm-primary);">
                                    <?= esc(mb_substr((string) ($co['name'] ?? 'C'), 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <label class="form-label small mb-1">Company Logo (JPG/PNG/WEBP)</label>
                                <input type="file" name="logo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp">
                            </div>
                        </div>
                        <div class="mb-2"><label class="form-label small">Company Name</label><input type="text" name="name" class="form-control" value="<?= esc($co['name'] ?? '') ?>" required></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Industry</label><input type="text" name="industry" class="form-control" value="<?= esc($co['industry'] ?? '') ?>"></div>
                            <div class="col-6">
                                <label class="form-label small">City</label>
                                <select name="city_id" class="form-select">
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" <?= (int) ($co['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-2"><label class="form-label small">Address</label><input type="text" name="address" class="form-control" value="<?= esc($co['address'] ?? '') ?>"></div>
                        <div class="mb-2"><label class="form-label small">About Company</label><textarea name="about" rows="2" class="form-control"><?= esc($co['about'] ?? '') ?></textarea></div>
                        <div class="mb-3">
                            <label class="form-label small">Verification / Registration Document (GST, PAN, or Certificate - PDF/JPG/PNG)</label>
                            <input type="file" name="document" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                        </div>
                        <button class="btn btn-outline-primary w-100">Save Company</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header bg-white fw-semibold">Post a New Job</div>
                <div class="card-body">
                    <form method="post" action="/employer/jobs">
                        <?= csrf_field() ?>
                        <div class="mb-2"><label class="form-label small">Job Title</label><input type="text" name="title" class="form-control" required placeholder="e.g. Delivery Boy Needed"></div>
                        <div class="row g-2 mb-2">
                            <div class="col-6">
                                <label class="form-label small">Category</label>
                                <select name="category_id" class="form-select" required>
                                    <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label small">City</label>
                                <select name="city_id" class="form-select" required>
                                    <?php foreach ($cities as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-4"><label class="form-label small">Min Salary</label><input type="number" name="salary_min" class="form-control" placeholder="12000"></div>
                            <div class="col-4"><label class="form-label small">Max Salary</label><input type="number" name="salary_max" class="form-control" placeholder="18000"></div>
                            <div class="col-4">
                                <label class="form-label small">Job Type</label>
                                <select name="job_type" class="form-select">
                                    <option value="full_time">Full Time</option>
                                    <option value="part_time">Part Time</option>
                                    <option value="shift">Shift</option>
                                    <option value="wfh">WFH</option>
                                </select>
                            </div>
                        </div>
                        <div class="row g-2 mb-2">
                            <div class="col-6"><label class="form-label small">Locality</label><input type="text" name="locality" class="form-control" placeholder="e.g. Gomti Nagar"></div>
                            <div class="col-6"><label class="form-label small">Openings</label><input type="number" name="openings" class="form-control" value="1" min="1"></div>
                        </div>
                        <div class="mb-2"><label class="form-label small">Skills (comma separated)</label><input type="text" name="skills" class="form-control" placeholder="Driving, Hindi"></div>
                        <div class="mb-3"><label class="form-label small">Description</label><textarea name="description" rows="3" class="form-control" required></textarea></div>
                        <button class="btn btn-primary w-100">Post Job</button>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">My Posted Jobs</div>
                <div class="list-group list-group-flush">
                    <?php if ($jobs === []): ?>
                        <div class="list-group-item text-muted small py-3">No jobs posted yet.</div>
                    <?php else: ?>
                        <?php foreach ($jobs as $job): ?>
                            <div class="list-group-item d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                                <div>
                                    <div class="fw-semibold"><?= esc($job['title']) ?></div>
                                    <div class="small text-muted"><?= esc($job['city_name']) ?> &bull; <?= (int) $job['applies_count'] ?> applicants</div>
                                </div>
                                <div class="d-flex flex-wrap align-items-center gap-2">
                                    <button type="button" class="btn btn-sm btn-success js-wa-share"
                                        data-title="<?= esc($job['title']) ?>"
                                        data-city="<?= esc($job['city_name']) ?>"
                                        data-company="<?= esc($co['name'] ?? 'Our Company') ?>"
                                        data-url="<?= esc(site_url('jobs/' . ($job['slug'] ?? $job['id']))) ?>"
                                        title="Share on WhatsApp">
                                        <i class="bi bi-whatsapp me-1"></i>Share
                                    </button>
                                    <a class="btn btn-sm btn-outline-primary" href="/employer/jobs/<?= (int) $job['id'] ?>/applicants">Applicants</a>
                                    <span class="badge bg-<?= $job['status'] === 'active' ? 'success' : ($job['status'] === 'pending' ? 'warning text-dark' : 'secondary') ?>">
                                        <?= esc(ucfirst($job['status'])) ?>
                                    </span>
                                    <?php if (in_array($job['status'], ['active', 'paused', 'closed', 'pending'], true)): ?>
                                        <form method="post" action="/employer/jobs/<?= (int) $job['id'] ?>/status" class="m-0">
                                            <?= csrf_field() ?>
                                            <?php if ($job['status'] === 'active'): ?>
                                                <button name="action" value="pause" class="btn btn-sm btn-outline-secondary">Pause</button>
                                            <?php elseif (in_array($job['status'], ['paused', 'closed'], true)): ?>
                                                <button name="action" value="reopen" class="btn btn-sm btn-outline-success">Reopen</button>
                                            <?php endif; ?>
                                            <?php if (in_array($job['status'], ['active', 'paused', 'pending'], true)): ?>
                                                <button name="action" value="close" class="btn btn-sm btn-outline-danger">Close</button>
                                            <?php endif; ?>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<!-- WhatsApp Job Share Modal -->
<div class="modal fade" id="waShareModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-whatsapp text-success me-2"></i>Share Job on WhatsApp</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label small fw-semibold">Customize your message before posting:</label>
                <textarea id="waMessageText" rows="6" class="form-control rounded-3"></textarea>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-light rounded-pill px-3" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="waSendBtn" class="btn btn-success rounded-pill px-4 fw-semibold">
                    <i class="bi bi-whatsapp me-1"></i>Post to WhatsApp
                </button>
            </div>
        </div>
    </div>
</div>
<script>
    (function () {
        const modalEl = document.getElementById('waShareModal');
        const msgBox  = document.getElementById('waMessageText');
        const sendBtn = document.getElementById('waSendBtn');
        if (!modalEl || !msgBox || !sendBtn) return;

        const bsModal = new bootstrap.Modal(modalEl);

        document.querySelectorAll('.js-wa-share').forEach(btn => {
            btn.addEventListener('click', () => {
                msgBox.value =
                    `We are hiring! 🚀\n` +
                    `Role: ${btn.dataset.title}\n` +
                    `Company: ${btn.dataset.company}\n` +
                    `Location: ${btn.dataset.city}\n\n` +
                    `Apply now on Job Milega:\n${btn.dataset.url}`;
                bsModal.show();
            });
        });

        sendBtn.addEventListener('click', () => {
            const url = 'https://wa.me/?text=' + encodeURIComponent(msgBox.value);
            window.open(url, '_blank', 'noopener');
        });
    })();
</script>
<?= $this->endSection() ?>
