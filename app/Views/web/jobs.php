<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <h1 class="h4 fw-bold mb-3"><?= esc($heading ?? 'Browse Jobs') ?></h1>

    <form method="get" action="/jobs" class="card border-0 shadow-sm mb-4">
        <div class="card-body row g-2">
            <?php if (! empty($filters['company_id'])): ?>
                <input type="hidden" name="company_id" value="<?= esc($filters['company_id']) ?>">
            <?php endif; ?>
            <div class="col-12 col-md-3">
                <input type="text" name="q" class="form-control" value="<?= esc($filters['q'] ?? '') ?>" placeholder="Keyword (Driver, Sales...)">
            </div>
            <div class="col-6 col-md-2">
                <select name="city_id" class="form-select">
                    <option value="">All Cities</option>
                    <?php foreach ($cities as $c): ?>
                        <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['city_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat['id'] ?>" <?= (string) ($filters['category_id'] ?? '') === (string) $cat['id'] ? 'selected' : '' ?>><?= esc($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <input type="number" name="salary_min" class="form-control" value="<?= esc($filters['salary_min'] ?? '') ?>" placeholder="Min Salary">
            </div>
            <div class="col-6 col-md-2">
                <input type="number" name="experience" min="0" max="60" step="0.5" class="form-control" value="<?= esc($filters['experience'] ?? '') ?>" placeholder="Min experience">
            </div>
            <div class="col-6 col-md-2">
                <select name="job_type" class="form-select">
                    <option value="">Any job type</option>
                    <?php foreach (['full_time' => 'Full time', 'part_time' => 'Part time', 'shift' => 'Shift', 'wfh' => 'Work from home'] as $value => $label): ?>
                        <option value="<?= esc($value) ?>" <?= ($filters['job_type'] ?? '') === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="sort" class="form-select">
                    <option value="latest" <?= ($filters['sort'] ?? '') === 'latest' ? 'selected' : '' ?>>Latest</option>
                    <option value="salary" <?= ($filters['sort'] ?? '') === 'salary' ? 'selected' : '' ?>>Highest Salary</option>
                </select>
            </div>
            <div class="col-12 col-md-1 d-grid">
                <button class="btn btn-primary">Go</button>
            </div>
        </div>
    </form>

    <?php $items = $results['items'] ?? []; $pag = $results['pagination'] ?? []; ?>
    <div class="small text-muted mb-3"><?= (int) ($pag['total'] ?? 0) ?> jobs found</div>

    <div class="row g-3">
        <?php if ($items === []): ?>
            <div class="col-12"><div class="alert alert-light border">No matching jobs found. Try clearing some filters.</div></div>
        <?php else: ?>
            <?php foreach ($items as $job): ?>
                <div class="col-12 col-md-6">
                    <div class="card border-0 shadow-sm h-100 job-card">
                        <div class="card-body">
                            <div class="d-flex justify-content-between">
                                <h2 class="h6 fw-bold mb-1">
                                    <a href="/jobs/<?= esc($job['slug']) ?>" class="text-decoration-none text-dark"><?= esc($job['title']) ?></a>
                                </h2>
                                <?php if ($job['is_featured']): ?><span class="badge bg-warning text-dark">Featured</span><?php endif; ?>
                            </div>
                            <div class="small text-muted mb-2">
                                <?= esc($job['company_name']) ?>
                                <?php if ($job['company_verified']): ?><i class="bi bi-patch-check-fill text-primary" title="Verified Company"></i><?php endif; ?>
                                &bull; <?= esc($job['city_name']) ?><?= $job['locality'] ? ' (' . esc($job['locality']) . ')' : '' ?>
                            </div>
                            <div class="d-flex flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="small fw-semibold text-success">
                                    <?php if ($job['salary_min'] || $job['salary_max']): ?>
                                        INR <?= number_format((int) ($job['salary_min'] ?? $job['salary_max'])) ?> - <?= number_format((int) ($job['salary_max'] ?? $job['salary_min'])) ?> / <?= esc($job['salary_type']) ?>
                                    <?php else: ?>
                                        Competitive salary
                                    <?php endif; ?>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <?php if (session()->get('web_user_role') === 'job_seeker'): ?>
                                        <form method="post" action="/seeker/jobs/<?= (int) $job['id'] ?>/save" class="m-0">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-outline-secondary rounded-pill" title="Save Job"><i class="bi bi-heart"></i></button>
                                        </form>
                                        <form method="post" action="/seeker/jobs/<?= (int) $job['id'] ?>/apply" class="m-0">
                                            <?= csrf_field() ?>
                                            <button class="btn btn-sm btn-primary rounded-pill px-3">Quick Apply</button>
                                        </form>
                                    <?php else: ?>
                                        <a href="/jobs/<?= esc($job['slug']) ?>" class="btn btn-sm btn-primary rounded-pill px-3">View &amp; Apply</a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (($pag['total_pages'] ?? 0) > 1): ?>
        <nav class="mt-4">
            <ul class="pagination justify-content-center">
                <?php for ($p = 1; $p <= (int) $pag['total_pages']; $p++): ?>
                    <?php $qs = http_build_query(array_merge(array_filter($filters, static fn ($v) => $v !== null && $v !== ''), ['page' => $p])); ?>
                    <li class="page-item <?= $p === (int) $pag['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="/jobs?<?= esc($qs) ?>"><?= $p ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
