<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a href="/employer/dashboard" class="small text-decoration-none">&larr; Employer dashboard</a>
            <h1 class="h4 fw-bold mt-2 mb-0">Applicants for Job #<?= (int) $jobId ?></h1>
        </div>
        <a class="btn btn-outline-primary" href="/employer/candidates">Search Candidates</a>
    </div>

    <form method="get" class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small">Application status</label>
                <select name="status" class="form-select">
                    <?php foreach (['' => 'All statuses', 'applied' => 'Applied', 'viewed' => 'Viewed', 'shortlisted' => 'Shortlisted', 'rejected' => 'Rejected', 'hired' => 'Hired'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= ($filters['status'] ?? '') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small">Minimum experience (years)</label>
                <input type="number" min="0" max="60" step="0.5" name="experience" class="form-control" value="<?= esc((string) ($filters['experience'] ?? '')) ?>">
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label small">Candidate city</label>
                <select name="city_id" class="form-select">
                    <option value="">All cities</option>
                    <?php foreach ($cities as $city): ?>
                        <option value="<?= (int) $city['id'] ?>" <?= (string) ($filters['city_id'] ?? '') === (string) $city['id'] ? 'selected' : '' ?>><?= esc($city['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-2 d-grid">
                <button class="btn btn-primary">Filter</button>
            </div>
        </div>
    </form>

    <?php if ($applicants === []): ?>
        <div class="alert alert-light border">No applicants match these filters yet.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($applicants as $applicant): ?>
                <div class="col-12">
                    <article class="card border-0 shadow-sm">
                        <div class="card-body">
                            <div class="d-flex flex-wrap justify-content-between gap-3">
                                <div>
                                    <h2 class="h6 fw-bold mb-1"><?= esc($applicant['name'] ?: 'Candidate') ?></h2>
                                    <div class="small text-muted">
                                        <?= esc($applicant['city_name'] ?? 'City not set') ?>
                                        &bull; <?= number_format((float) ($applicant['experience_years'] ?? 0), 1) ?> years experience
                                        <?php if (! empty($applicant['education'])): ?>&bull; <?= esc($applicant['education']) ?><?php endif; ?>
                                    </div>
                                    <div class="small mt-2">
                                        <span class="badge text-bg-light"><?= esc(ucfirst($applicant['status'])) ?></span>
                                        <?php if (! empty($applicant['expected_salary'])): ?>
                                            <span class="ms-2">Expected ₹<?= number_format((int) $applicant['expected_salary']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if (! empty($applicant['skills'])): ?>
                                        <div class="d-flex flex-wrap gap-1 mt-2">
                                            <?php foreach ($applicant['skills'] as $skill): ?>
                                                <span class="badge rounded-pill text-bg-secondary"><?= esc($skill) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="text-md-end">
                                    <div><?= esc($applicant['phone'] ?? 'Phone unavailable') ?></div>
                                    <?php if (! empty($applicant['email'])): ?><div class="small text-muted"><?= esc($applicant['email']) ?></div><?php endif; ?>
                                    <?php if (empty($applicant['is_contact_unlocked'])): ?>
                                        <form method="post" action="/employer/candidates/<?= (int) $applicant['seeker_id'] ?>/unlock" class="mt-2">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="job_id" value="<?= (int) $jobId ?>">
                                            <button class="btn btn-sm btn-outline-primary">Unlock contact</button>
                                        </form>
                                    <?php else: ?>
                                        <div class="d-flex flex-wrap justify-content-md-end gap-2 mt-2">
                                            <?php
                                                $waDigits = preg_replace('/\D+/', '', (string) ($applicant['phone'] ?? ''));
                                                if ($waDigits !== ''):
                                                    $waNumber = strlen($waDigits) === 10 ? '91' . $waDigits : $waDigits;
                                            ?>
                                                <a href="https://wa.me/<?= esc($waNumber) ?>?text=<?= rawurlencode('Hi ' . ($applicant['name'] ?? '') . ', we shortlisted your profile on Job Milega and would like to schedule an interview. Please share your availability.') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                                                    <i class="bi bi-whatsapp me-1"></i>WhatsApp / Interview
                                                </a>
                                            <?php endif; ?>
                                            <?php if (! empty($applicant['resume_path'])): ?>
                                                <a href="/employer/candidates/<?= (int) $applicant['seeker_id'] ?>/resume" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                                    <i class="bi bi-file-earmark-pdf me-1"></i>View Resume
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <form method="post" action="/employer/applications/<?= (int) $applicant['application_id'] ?>" class="row g-2 align-items-end mt-3">
                                <?= csrf_field() ?>
                                <div class="col-12 col-sm-4">
                                    <label class="form-label small">Update status</label>
                                    <select name="status" class="form-select form-select-sm">
                                        <?php foreach (['viewed' => 'Viewed', 'shortlisted' => 'Shortlist', 'rejected' => 'Reject', 'hired' => 'Hired'] as $value => $label): ?>
                                            <option value="<?= esc($value) ?>" <?= $applicant['status'] === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6">
                                    <label class="form-label small">Note for candidate (optional)</label>
                                    <input type="text" name="note" maxlength="255" class="form-control form-control-sm" value="<?= esc($applicant['note'] ?? '') ?>">
                                </div>
                                <div class="col-12 col-sm-2 d-grid">
                                    <button class="btn btn-sm btn-primary">Save</button>
                                </div>
                            </form>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
