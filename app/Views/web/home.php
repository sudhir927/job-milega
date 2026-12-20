<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<section class="portal-hero py-5">
    <div class="container py-lg-3">
        <div class="mx-auto text-center" style="max-width:920px;">
            <span class="badge rounded-pill px-3 py-2 mb-3 fw-semibold" style="background-color:var(--jm-soft-blue);color:var(--jm-primary);">
                <i class="bi bi-stars me-1"></i>India's Career Partner — Job Milega
            </span>
            <h1 class="display-5 fw-bold mb-2" style="letter-spacing:-0.035em;">Find your <span class="jm-gradient-text">dream job</span> now</h1>
            <p class="lead text-secondary mb-4" style="font-size:1.1rem;">Explore roles across industries, discover top companies, and build an AI resume to get hired faster.</p>

            <form method="get" action="/jobs" class="portal-search p-2 rounded-pill text-dark">
                <div class="row g-2 align-items-center">
                    <div class="col-12 col-md-4">
                        <div class="input-group">
                            <span class="input-group-text bg-transparent border-0 text-secondary ps-3"><i class="bi bi-search"></i></span>
                            <input id="home-keyword" type="text" name="q" class="form-control border-0 shadow-none" placeholder="Enter skills / designations / companies">
                        </div>
                    </div>
                    <div class="col-6 col-md-3 border-start-md">
                        <select id="home-city" name="city_id" class="form-select border-0 shadow-none">
                            <option value="">Select location</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3 border-start-md">
                        <select id="home-category" name="category_id" class="form-select border-0 shadow-none">
                            <option value="">All categories</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-2 d-grid">
                        <button class="btn btn-primary rounded-pill py-2 fw-semibold">Search</button>
                    </div>
                </div>
            </form>
            <div class="d-flex flex-wrap justify-content-center gap-2 mt-4">
                <a href="/jobs?q=Remote" class="chip-pill"><i class="bi bi-laptop me-1 text-primary"></i>Remote</a>
                <a href="/jobs?q=Fresher" class="chip-pill"><i class="bi bi-mortarboard me-1 text-primary"></i>Fresher</a>
                <a href="/jobs?q=Software" class="chip-pill"><i class="bi bi-code-slash me-1 text-primary"></i>IT &amp; Software</a>
                <a href="/jobs?q=Sales" class="chip-pill"><i class="bi bi-graph-up-arrow me-1 text-primary"></i>Sales</a>
                <a href="/jobs?q=Marketing" class="chip-pill"><i class="bi bi-megaphone me-1 text-primary"></i>Marketing</a>
                <a href="/seeker/dashboard" class="chip-pill" style="border-color:var(--jm-accent);color:var(--jm-accent);"><i class="bi bi-file-earmark-arrow-up me-1"></i>Upload Resume</a>
            </div>
        </div>
    </div>
</section>

<div class="container py-4">
    <?php if (! empty($feed['banners'])): ?>
        <div class="row g-3 mb-4">
            <?php foreach ($feed['banners'] as $b): ?>
                <div class="col-md-6">
                    <a href="<?= esc($b['link'] ?: '/jobs') ?>" class="d-block text-decoration-none">
                        <img src="/<?= esc($b['image']) ?>" alt="<?= esc($b['title'] ?? 'Job Milega') ?>" class="img-fluid rounded shadow-sm w-100" style="max-height:180px;object-fit:cover;">
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <div>
            <h2 class="h4 fw-bold mb-1">Explore by category</h2>
            <p class="text-secondary small mb-0">Find opportunities that match your skills and interests.</p>
        </div>
        <a href="/jobs" class="btn btn-sm btn-outline-primary">All jobs</a>
    </div>
    <div class="row g-2 mb-4">
        <?php foreach ($feed['categories'] as $cat): ?>
            <?php $catSlug = \App\Controllers\Web\WebBaseController::slugify((string) $cat['name']); ?>
            <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                <a href="/<?= esc($catSlug) ?>-jobs" class="card portal-card shadow-sm text-decoration-none text-dark h-100 job-card">
                    <div class="card-body p-3">
                        <i class="bi <?= esc($cat['icon'] ?: 'bi-briefcase') ?> fs-4 text-primary"></i>
                        <div class="small fw-semibold mt-2"><?= esc($cat['name']) ?></div>
                        <div class="text-muted mt-1" style="font-size:.75rem;"><?= (int) $cat['jobs_count'] ?> open jobs</div>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>

    <?php if (! empty($feed['companies'])): ?>
        <section class="mb-5">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <div>
                    <h2 class="h4 fw-bold mb-1">Companies to explore</h2>
                    <p class="text-secondary small mb-0">Get to know employers and see their open opportunities.</p>
                </div>
                <a href="/companies" class="btn btn-sm btn-outline-primary">View companies</a>
            </div>
            <div class="row g-3">
                <?php foreach ($feed['companies'] as $company): ?>
                    <div class="col-6 col-md-3">
                        <a href="/companies/<?= (int) $company['id'] ?>" class="card portal-card h-100 text-decoration-none text-dark job-card">
                            <div class="card-body">
                                <?php if (! empty($company['logo'])): ?>
                                    <img src="<?= esc(base_url((string) $company['logo'])) ?>" alt="" class="rounded mb-3" style="width:48px;height:48px;object-fit:contain;">
                                <?php else: ?>
                                    <div class="rounded bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center mb-3" style="width:48px;height:48px;"><?= esc(mb_substr($company['name'], 0, 1)) ?></div>
                                <?php endif; ?>
                                <div class="fw-semibold"><?= esc($company['name']) ?><?= $company['is_verified'] ? ' ✓' : '' ?></div>
                                <div class="small text-secondary mt-1"><?= esc($company['industry'] ?: 'Company') ?></div>
                                <div class="small text-secondary mt-2"><?= (int) $company['active_jobs'] ?> open jobs</div>
                            </div>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if (! empty($feed['featured_jobs'])): ?>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h4 fw-bold mb-0">Featured opportunities</h2>
            <a href="/jobs" class="small text-decoration-none">View all</a>
        </div>
        <div class="row g-3 mb-4">
            <?php foreach ($feed['featured_jobs'] as $job): ?>
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card border-0 shadow-sm h-100 job-card">
                        <div class="card-body">
                            <span class="badge bg-warning text-dark mb-2">Featured</span>
                            <h3 class="h6 fw-bold mb-1">
                                <a href="/jobs/<?= esc($job['slug']) ?>" class="text-decoration-none text-dark"><?= esc($job['title']) ?></a>
                            </h3>
                            <div class="small text-muted mb-2"><?= esc($job['company_name']) ?> &bull; <?= esc($job['city_name']) ?></div>
                            <div class="fw-semibold text-success small">
                                <?php if ($job['salary_min'] || $job['salary_max']): ?>
                                    INR <?= number_format((int) ($job['salary_min'] ?? $job['salary_max'])) ?> - <?= number_format((int) ($job['salary_max'] ?? $job['salary_min'])) ?> / <?= esc($job['salary_type']) ?>
                                <?php else: ?>
                                    Salary as per experience
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h4 fw-bold mb-0">Latest openings</h2>
        <a href="/jobs" class="small text-decoration-none">Browse all jobs</a>
    </div>
    <div class="row g-3 mb-4">
        <?php if (empty($feed['latest_jobs'])): ?>
            <div class="col-12">
                <div class="card portal-card">
                    <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
                        <div>
                            <h3 class="h6 fw-bold mb-1">No jobs are live just yet</h3>
                            <p class="text-secondary mb-0">New listings appear after review. Check back soon or browse companies.</p>
                        </div>
                        <a href="/companies" class="btn btn-outline-primary">Explore companies</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php foreach ($feed['latest_jobs'] as $job): ?>
                <div class="col-12 col-md-6">
                    <div class="card border-0 shadow-sm h-100 job-card">
                        <div class="card-body d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <h3 class="h6 fw-bold mb-1">
                                    <a href="/jobs/<?= esc($job['slug']) ?>" class="text-decoration-none text-dark"><?= esc($job['title']) ?></a>
                                </h3>
                                <div class="small text-muted mb-1"><?= esc($job['company_name']) ?> &bull; <?= esc($job['city_name']) ?></div>
                                <span class="badge bg-light text-dark border"><?= esc($job['category_name']) ?></span>
                                <span class="badge bg-light text-dark border"><?= esc(str_replace('_', ' ', $job['job_type'])) ?></span>
                            </div>
                            <a href="/jobs/<?= esc($job['slug']) ?>" class="btn btn-sm btn-outline-primary flex-shrink-0">View</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <h2 class="h5 fw-bold mb-3">Explore jobs by city</h2>
    <div class="d-flex flex-wrap gap-2 mb-5">
        <?php foreach (array_slice($cities, 0, 15) as $c): ?>
            <?php $cSlug = \App\Controllers\Web\WebBaseController::slugify((string) $c['name']); ?>
            <a href="/jobs-in-<?= esc($cSlug) ?>" class="chip-pill">
                <i class="bi bi-geo-alt me-1 text-primary"></i>Jobs in <?= esc($c['name']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Naukri Pro-style Banner -->
    <div class="portal-card bg-white p-4 mb-5 job-card">
        <div class="row align-items-center g-3">
            <div class="col-lg-8">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0">Accelerate your job search with <span style="color:#D97706;">PRO</span></h2>
                    <span class="badge rounded-pill text-bg-light border small">by Job Milega 360</span>
                </div>
                <p class="small text-secondary mb-3">Job Milega Pro helps you get hired faster: Resume tools, Interview prep, and Quick Apply.</p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="/seeker/dashboard" class="chip-pill"><i class="bi bi-file-earmark-person me-1 text-primary"></i>Resume maker &gt;</a>
                    <a href="/jobs" class="chip-pill"><i class="bi bi-lightning-charge me-1 text-primary"></i>Quick apply &gt;</a>
                    <a href="/interviews" class="chip-pill"><i class="bi bi-mic me-1 text-primary"></i>Interview prep &gt;</a>
                </div>
            </div>
            <div class="col-lg-4 text-lg-end">
                <a href="/pro" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">Explore Job Milega Pro</a>
            </div>
        </div>
    </div>

    <!-- Naukri-style Interview Prep Section -->
    <div class="portal-card p-4 mb-5" style="background:linear-gradient(135deg,#FFF7F3 0%,#F8F9FA 100%);">
        <div class="row g-3 align-items-stretch">
            <div class="col-lg-3 d-flex flex-column justify-content-center p-3">
                <span class="badge rounded-pill align-self-start mb-2 px-3 py-1" style="background:var(--jm-soft-blue);color:var(--jm-primary);">by Job Milega</span>
                <h2 class="h4 fw-bold mb-2">Prepare for your next interview</h2>
                <p class="small text-secondary mb-0">Explore top hiring companies and role-based openings.</p>
            </div>
            <div class="col-lg-5">
                <div class="portal-card bg-white p-3 h-100">
                    <div class="fw-bold mb-3">Interview questions by company</div>
                    <div class="row g-2">
                        <?php foreach (['TCS' => '2.5K+', 'Accenture' => '2K+', 'Amazon' => '1.7K+', 'Flipkart' => '488', 'Cognizant' => '1.6K+', 'Infosys' => '1.9K+'] as $coName => $cnt): ?>
                            <div class="col-6">
                                <a href="/interviews?q=<?= urlencode($coName) ?>" class="d-flex align-items-center justify-content-between p-2 rounded-3 border text-decoration-none text-dark job-card">
                                    <div>
                                        <div class="fw-semibold small"><?= esc($coName) ?></div>
                                        <div class="text-muted" style="font-size:.72rem;"><?= esc($cnt) ?> Interviews</div>
                                    </div>
                                    <i class="bi bi-chevron-right small text-secondary"></i>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="/companies" class="small fw-semibold text-decoration-none">View all companies <i class="bi bi-chevron-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="portal-card bg-white p-3 h-100">
                    <div class="fw-bold mb-3">Interview questions by role</div>
                    <div class="d-grid gap-2">
                        <?php foreach (['Software Engineer' => '7.2K+', 'Business Analyst' => '2.8K+', 'Sales & Marketing' => '991', 'HR Executive' => '894', 'Quality Engineer' => '1.3K+'] as $roleName => $qCnt): ?>
                            <a href="/interviews?q=<?= urlencode($roleName) ?>" class="d-flex justify-content-between align-items-center py-1 border-bottom text-decoration-none text-dark small">
                                <span class="fw-medium"><?= esc($roleName) ?></span>
                                <span class="text-muted" style="font-size:.78rem;">(<?= esc($qCnt) ?> questions)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-center mt-3">
                        <a href="/jobs" class="small fw-semibold text-decoration-none">View all roles <i class="bi bi-chevron-right"></i></a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Naukri-style Split CTA Banner -->
    <div class="portal-card p-4 p-md-5 mb-4" style="background:linear-gradient(135deg,#EEF2FF 0%,#FFFFFF 60%,#FFF5F2 100%);">
        <div class="row align-items-center g-4">
            <div class="col-md-7">
                <span class="badge rounded-pill mb-2 px-3 py-1" style="background:var(--jm-soft-blue);color:var(--jm-primary);">Stand out to recruiters</span>
                <h2 class="h4 fw-bold mb-2">Upload your resume &amp; get discovered faster</h2>
                <p class="text-secondary mb-0">Create your free Job Milega profile, upload your CV, and let top employers reach you directly on WhatsApp or email.</p>
            </div>
            <div class="col-md-5 text-md-end d-flex flex-wrap justify-content-md-end gap-2">
                <a href="/seeker/dashboard" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    <i class="bi bi-file-earmark-arrow-up me-1"></i>Upload Resume
                </a>
                <a href="/login?role=employer" class="btn btn-accent rounded-pill px-4 fw-semibold">
                    <i class="bi bi-briefcase me-1"></i>Post a Job
                </a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
