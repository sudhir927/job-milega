<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<?php
$websiteUrl = filter_var((string) ($company['website'] ?? ''), FILTER_VALIDATE_URL);
$websiteScheme = $websiteUrl ? strtolower((string) parse_url($websiteUrl, PHP_URL_SCHEME)) : '';
?>
<div class="container py-4">
    <a href="/companies" class="small text-decoration-none"><i class="bi bi-arrow-left me-1"></i>All companies</a>
    <section class="card portal-card shadow-sm mt-3 mb-4">
        <div class="card-body p-4 p-md-5">
            <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
                <?php if (! empty($company['logo'])): ?>
                    <img src="<?= esc(base_url((string) $company['logo'])) ?>" alt="" class="rounded border p-2" style="width:88px;height:88px;object-fit:contain;">
                <?php else: ?>
                    <div class="rounded bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center display-6" style="width:88px;height:88px;"><?= esc(mb_substr($company['name'], 0, 1)) ?></div>
                <?php endif; ?>
                <div class="flex-grow-1">
                    <h1 class="h2 fw-bold mb-1"><?= esc($company['name']) ?><?php if ($company['is_verified']): ?> <i class="bi bi-patch-check-fill text-primary" title="Verified"></i><?php endif; ?></h1>
                    <div class="text-secondary"><?= esc($company['industry'] ?: 'Company') ?><?= ! empty($company['city_name']) ? ' · ' . esc($company['city_name']) : '' ?></div>
                    <div class="small text-secondary mt-2"><?= (int) $company['active_jobs'] ?> current openings<?= ! empty($company['size']) ? ' · ' . esc($company['size']) . ' employees' : '' ?></div>
                </div>
                <?php if ($websiteUrl && in_array($websiteScheme, ['http', 'https'], true)): ?>
                    <a href="<?= esc($websiteUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary">Company website</a>
                <?php endif; ?>
            </div>
            <?php if (! empty($company['about'])): ?>
                <hr class="my-4">
                <h2 class="h6 fw-bold">About the company</h2>
                <p class="text-secondary mb-0"><?= nl2br(esc((string) $company['about'])) ?></p>
            <?php endif; ?>
        </div>
    </section>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Open jobs at <?= esc($company['name']) ?></h2>
        <a href="/jobs?company_id=<?= (int) $company['id'] ?>" class="small text-decoration-none">View all jobs</a>
    </div>
    <div class="row g-3">
        <?php if ($jobs === []): ?>
            <div class="col-12"><div class="card portal-card"><div class="card-body text-secondary">No active openings right now. Check back for future roles.</div></div></div>
        <?php else: ?>
            <?php foreach ($jobs as $job): ?>
                <div class="col-12 col-md-6">
                    <article class="card portal-card h-100">
                        <div class="card-body">
                            <h3 class="h6 fw-bold"><a class="text-decoration-none" href="/jobs/<?= esc($job['slug']) ?>"><?= esc($job['title']) ?></a></h3>
                            <div class="small text-secondary"><?= esc($job['category_name']) ?> · <?= esc($job['city_name']) ?></div>
                            <div class="small fw-semibold text-success mt-3">
                                <?php if ($job['salary_min'] || $job['salary_max']): ?>
                                    INR <?= number_format((int) ($job['salary_min'] ?? $job['salary_max'])) ?> - <?= number_format((int) ($job['salary_max'] ?? $job['salary_min'])) ?> / <?= esc($job['salary_type']) ?>
                                <?php else: ?>
                                    Salary as per experience
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>
<?= $this->endSection() ?>
