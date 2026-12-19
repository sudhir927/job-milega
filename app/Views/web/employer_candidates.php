<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <a href="/employer/dashboard" class="small text-decoration-none">&larr; Employer dashboard</a>
            <h1 class="h4 fw-bold mt-2 mb-0">Search Candidates</h1>
        </div>
    </div>

    <div class="row g-4">
        <!-- Left Naukri-style Filter Sidebar -->
        <div class="col-lg-3">
            <form method="get" action="/employer/candidates" class="portal-card bg-white p-3 sticky-top" style="top:80px;">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <span class="fw-bold"><i class="bi bi-funnel me-1 text-primary"></i>Filters</span>
                    <a href="/employer/candidates" class="small text-decoration-none">Reset</a>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Keyword / Name</label>
                    <input type="search" name="q" class="form-control form-control-sm" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Name, skill, education">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Nearby / City</label>
                    <select name="city_id" class="form-select form-select-sm">
                        <option value="">All cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= (int) $city['id'] ?>" <?= (string) ($filters['city'] ?? '') === (string) $city['id'] ? 'selected' : '' ?>><?= esc($city['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Category</label>
                    <select name="category_id" class="form-select form-select-sm">
                        <option value="">All categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= (int) $category['id'] ?>" <?= (string) ($filters['category'] ?? '') === (string) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Education</label>
                    <select name="education" class="form-select form-select-sm">
                        <option value="">Any education</option>
                        <?php foreach (['10th', '12th', 'Diploma', 'Graduate', 'Post Graduate'] as $edu): ?>
                            <option value="<?= esc($edu) ?>" <?= (string) ($filters['education'] ?? '') === $edu ? 'selected' : '' ?>><?= esc($edu) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Min Experience (Years)</label>
                    <input type="number" min="0" max="60" step="0.5" name="experience" class="form-control form-control-sm" value="<?= esc((string) ($filters['experience'] ?? '')) ?>" placeholder="e.g. 1">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Min Salary</label>
                        <input type="number" min="0" name="salary_min" class="form-control form-control-sm" value="<?= esc((string) ($filters['salary_min'] ?? '')) ?>" placeholder="₹">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Max Salary</label>
                        <input type="number" min="0" name="salary_max" class="form-control form-control-sm" value="<?= esc((string) ($filters['salary'] ?? '')) ?>" placeholder="₹">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Skills</label>
                    <input type="text" name="skills" class="form-control form-control-sm" value="<?= esc($filters['skills'] ?? '') ?>" placeholder="e.g. driving, sales">
                </div>
                <button class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">Apply Filters</button>
            </form>
        </div>

        <!-- Right Candidate Results -->
        <div class="col-lg-9">

    <?php if ($candidates === []): ?>
        <div class="alert alert-light border">No candidates match these filters. Try broadening your search.</div>
    <?php else: ?>
        <div class="row g-3">
            <?php foreach ($candidates as $candidate): ?>
                <div class="col-12 col-lg-6">
                    <article class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex justify-content-between gap-2">
                                <div>
                                    <h2 class="h6 fw-bold mb-1"><?= esc($candidate['name'] ?: 'Candidate') ?></h2>
                                    <div class="small text-muted"><?= esc($candidate['city_name'] ?? 'City not set') ?> &bull; <?= number_format((float) ($candidate['experience_years'] ?? 0), 1) ?> years experience</div>
                                </div>
                                <span class="badge text-bg-light align-self-start"><?= (int) ($candidate['profile_complete_percent'] ?? 0) ?>% profile</span>
                            </div>
                            <?php if (! empty($candidate['education'])): ?><div class="small mt-2"><?= esc($candidate['education']) ?></div><?php endif; ?>
                            <?php if (! empty($candidate['expected_salary'])): ?><div class="small text-success mt-1">Expected ₹<?= number_format((int) $candidate['expected_salary']) ?></div><?php endif; ?>
                            <?php if (! empty($candidate['skills'])): ?>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <?php foreach ($candidate['skills'] as $skill): ?>
                                        <span class="badge rounded-pill text-bg-secondary"><?= esc($skill) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            <?php if (! empty($candidate['about'])): ?><p class="small text-muted mt-2 mb-0"><?= esc($candidate['about']) ?></p><?php endif; ?>
                            <hr>
                            <div><?= esc($candidate['phone'] ?? 'Phone unavailable') ?></div>
                            <?php if (! empty($candidate['email'])): ?><div class="small text-muted"><?= esc($candidate['email']) ?></div><?php endif; ?>
                            <?php if (empty($candidate['is_contact_unlocked'])): ?>
                                <form method="post" action="/employer/candidates/<?= (int) $candidate['seeker_id'] ?>/unlock" class="mt-2">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-primary">Unlock contact</button>
                                </form>
                            <?php else: ?>
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    <?php
                                        $waDigits = preg_replace('/\D+/', '', (string) ($candidate['phone'] ?? ''));
                                        if ($waDigits !== ''):
                                            $waNumber = strlen($waDigits) === 10 ? '91' . $waDigits : $waDigits;
                                    ?>
                                        <a href="https://wa.me/<?= esc($waNumber) ?>" target="_blank" rel="noopener" class="btn btn-sm btn-success">
                                            <i class="bi bi-whatsapp me-1"></i>WhatsApp
                                        </a>
                                    <?php endif; ?>
                                    <?php if (! empty($candidate['resume_path'])): ?>
                                        <a href="/employer/candidates/<?= (int) $candidate['seeker_id'] ?>/resume" target="_blank" rel="noopener" class="btn btn-sm btn-outline-primary">
                                            <i class="bi bi-file-earmark-pdf me-1"></i>View Resume
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
