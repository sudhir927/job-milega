<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<script type="application/ld+json">
<?= $jsonLd ?>
</script>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <h1 class="h4 fw-bold mb-1"><?= esc($job['title']) ?></h1>
                            <div class="text-muted">
                                <?= esc($job['company_name']) ?>
                                <?php if ($job['company_verified']): ?><span class="badge bg-primary ms-1">Verified</span><?php endif; ?>
                            </div>
                        </div>
                        <?php if ($job['is_featured']): ?><span class="badge bg-warning text-dark">Featured</span><?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-3 my-3 small text-muted">
                        <span><i class="bi bi-geo-alt me-1"></i><?= esc($job['city_name']) ?><?= $job['locality'] ? ', ' . esc($job['locality']) : '' ?></span>
                        <span><i class="bi bi-tag me-1"></i><?= esc($job['category_name']) ?></span>
                        <span><i class="bi bi-clock me-1"></i><?= esc(str_replace('_', ' ', ucfirst($job['job_type']))) ?></span>
                        <span><i class="bi bi-people me-1"></i><?= (int) $job['openings'] ?> opening(s)</span>
                    </div>

                    <div class="alert alert-success py-2 fw-semibold">
                        <?php if ($job['salary_min'] || $job['salary_max']): ?>
                            Salary: INR <?= number_format((int) ($job['salary_min'] ?? $job['salary_max'])) ?> - <?= number_format((int) ($job['salary_max'] ?? $job['salary_min'])) ?> / <?= esc($job['salary_type']) ?>
                        <?php else: ?>
                            Salary disclosed at interview
                        <?php endif; ?>
                    </div>

                    <div class="d-flex flex-wrap gap-2 mb-4">
                        <?php if ($job['is_applied']): ?>
                            <button class="btn btn-success" disabled><i class="bi bi-check-circle me-1"></i>Already Applied</button>
                        <?php else: ?>
                            <form method="post" action="/jobs/<?= (int) $job['id'] ?>/apply" class="m-0">
                                <?= csrf_field() ?>
                                <button class="btn btn-primary fw-semibold">
                                    <?= session()->get('web_user_id') ? 'Apply Now' : 'Login to Apply' ?>
                                </button>
                            </form>
                        <?php endif; ?>

                        <form method="post" action="/jobs/<?= (int) $job['id'] ?>/save" class="m-0">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="<?= $job['is_saved'] ? 'unsave' : 'save' ?>">
                            <button class="btn btn-outline-secondary">
                                <i class="bi bi-bookmark<?= $job['is_saved'] ? '-fill' : '' ?> me-1"></i><?= $job['is_saved'] ? 'Saved' : 'Save Job' ?>
                            </button>
                        </form>
                    </div>

                    <h2 class="h6 fw-bold">Job Description</h2>
                    <p class="mb-3"><?= nl2br(esc((string) $job['description'])) ?></p>

                    <div class="row g-2 small text-muted mb-3">
                        <div class="col-sm-4"><strong>Min Experience:</strong> <?= (float) $job['experience_min'] ?> yrs</div>
                        <div class="col-sm-4"><strong>Education:</strong> <?= esc($job['education_req'] ?: 'Any') ?></div>
                        <div class="col-sm-4"><strong>Gender Pref:</strong> <?= esc(ucfirst($job['gender_pref'])) ?></div>
                    </div>

                    <?php if (! empty($job['skills'])): ?>
                        <h2 class="h6 fw-bold">Required Skills</h2>
                        <div class="d-flex flex-wrap gap-2">
                            <?php foreach ($job['skills'] as $sk): ?>
                                <span class="badge text-bg-light border"><?= esc($sk) ?></span>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white fw-semibold">About Company</div>
                <div class="card-body small">
                    <div class="fw-bold mb-1"><a href="/companies/<?= (int) $job['company']['id'] ?>" class="text-decoration-none"><?= esc($job['company']['name']) ?></a></div>
                    <?php if (! empty($job['company']['industry'])): ?><div class="text-muted mb-1">Industry: <?= esc($job['company']['industry']) ?></div><?php endif; ?>
                    <?php if (! empty($job['company']['address'])): ?><div class="text-muted mb-1">Address: <?= esc($job['company']['address']) ?></div><?php endif; ?>
                    <?php if (! empty($job['company']['about'])): ?><p class="mb-0 mt-2"><?= esc($job['company']['about']) ?></p><?php endif; ?>
                </div>
            </div>

            <?php if (! empty($similar)): ?>
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white fw-semibold">Similar Jobs</div>
                    <div class="list-group list-group-flush">
                        <?php foreach ($similar as $sim): ?>
                            <a href="/jobs/<?= esc($sim['slug']) ?>" class="list-group-item list-group-item-action">
                                <div class="fw-semibold small"><?= esc($sim['title']) ?></div>
                                <div class="text-muted" style="font-size:.78rem;"><?= esc($sim['company_name']) ?> &bull; <?= esc($sim['city_name']) ?></div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
