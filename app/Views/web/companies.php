<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<section class="portal-hero py-5">
    <div class="container">
        <h1 class="display-6 fw-bold mb-2">Discover companies</h1>
        <p class="text-secondary mb-4">Explore verified employers and the teams behind your next opportunity.</p>
        <form method="get" action="/companies" class="portal-search bg-white p-3 rounded-4">
            <div class="row g-2">
                <div class="col-12 col-md-7">
                    <label class="form-label small fw-semibold mb-1" for="company-search">Company or industry</label>
                    <input id="company-search" type="search" name="q" value="<?= esc($filters['q'] ?? '') ?>" class="form-control form-control-lg" placeholder="Search companies or industries">
                </div>
                <div class="col-8 col-md-3">
                    <label class="form-label small fw-semibold mb-1" for="company-city">City</label>
                    <select id="company-city" name="city_id" class="form-select form-select-lg">
                        <option value="">All cities</option>
                        <?php foreach ($cities as $city): ?>
                            <option value="<?= (int) $city['id'] ?>" <?= (string) ($filters['city_id'] ?? '') === (string) $city['id'] ? 'selected' : '' ?>><?= esc($city['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-4 col-md-2 d-grid align-self-end">
                    <button class="btn btn-primary btn-lg">Search</button>
                </div>
            </div>
        </form>
    </div>
</section>

<div class="container py-4">
    <?php $items = $results['items'] ?? []; $pagination = $results['pagination'] ?? []; ?>
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h5 fw-bold mb-0"><?= (int) ($pagination['total'] ?? 0) ?> companies</h2>
        <a href="/login?role=employer" class="btn btn-sm btn-outline-primary">Add your company</a>
    </div>

    <div class="row g-3">
        <?php if ($items === []): ?>
            <div class="col-12">
                <div class="card portal-card">
                    <div class="card-body py-5 text-center">
                        <i class="bi bi-buildings display-6 text-secondary"></i>
                        <h3 class="h5 fw-bold mt-3">No companies match your search</h3>
                        <p class="text-secondary mb-0">Try another company name or city.</p>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($items as $company): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <a href="/companies/<?= (int) $company['id'] ?>" class="card portal-card h-100 text-decoration-none text-dark job-card">
                        <div class="card-body p-4">
                            <div class="d-flex align-items-center gap-3 mb-3">
                                <?php if (! empty($company['logo'])): ?>
                                    <img src="<?= esc(base_url((string) $company['logo'])) ?>" alt="" class="rounded border p-1" style="width:56px;height:56px;object-fit:contain;">
                                <?php else: ?>
                                    <div class="rounded bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center fs-4" style="width:56px;height:56px;"><?= esc(mb_substr($company['name'], 0, 1)) ?></div>
                                <?php endif; ?>
                                <div>
                                    <h3 class="h6 fw-bold mb-1"><?= esc($company['name']) ?></h3>
                                    <?php if ($company['is_verified']): ?><span class="small text-primary"><i class="bi bi-patch-check-fill me-1"></i>Verified employer</span><?php endif; ?>
                                </div>
                            </div>
                            <div class="small text-secondary"><?= esc($company['industry'] ?: 'Industry not specified') ?></div>
                            <?php if (! empty($company['city_name'])): ?><div class="small text-secondary mt-1"><i class="bi bi-geo-alt me-1"></i><?= esc($company['city_name']) ?></div><?php endif; ?>
                            <div class="small fw-semibold text-primary mt-3"><?= (int) $company['active_jobs'] ?> open jobs <span aria-hidden="true">&rarr;</span></div>
                        </div>
                    </a>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <?php if (($pagination['total_pages'] ?? 0) > 1): ?>
        <nav class="mt-4" aria-label="Company pages">
            <ul class="pagination justify-content-center">
                <?php for ($page = 1; $page <= (int) $pagination['total_pages']; $page++): ?>
                    <?php $query = http_build_query(array_merge(array_filter($filters, static fn ($value) => $value !== null && $value !== ''), ['page' => $page])); ?>
                    <li class="page-item <?= $page === (int) $pagination['page'] ? 'active' : '' ?>">
                        <a class="page-link" href="/companies?<?= esc($query) ?>"><?= $page ?></a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>
