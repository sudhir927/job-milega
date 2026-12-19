<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($pageTitle ?? 'Admin') ?> - Job Milega Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { background-color: #F8F9FA; font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif; color: #121224; }
        .sidebar { min-height: 100vh; background: #121224; color: #cbd5e1; width: 250px; }
        .sidebar a { color: #94a3b8; text-decoration: none; padding: .6rem 1rem; display: block; border-radius: .6rem; font-size: .92rem; font-weight: 500; transition: all .15s ease; }
        .sidebar a:hover { background: rgba(255,255,255,0.08); color: #fff; }
        .sidebar a.active { background: #275DF5; color: #fff; }
        .card { border: 1px solid #E7E9F0; border-radius: 1rem; box-shadow: 0 4px 16px rgba(18, 18, 36, 0.04); }
        @media (max-width: 991.98px) { .sidebar { width: 100%; min-height: auto; } }
    </style>
</head>
<body>
<div class="d-lg-flex">
    <aside class="sidebar p-3 flex-shrink-0">
        <div class="d-flex align-items-center justify-content-between mb-3 px-2">
            <a href="/admin" class="fs-5 fw-bold text-white p-0 bg-transparent">Job Milega Admin</a>
        </div>
        <?php $uri = trim(uri_string(), '/'); ?>
        <nav class="d-flex flex-column gap-1">
            <a href="/admin" class="<?= $uri === 'admin' ? 'active' : '' ?>"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a>
            <a href="/admin/seekers" class="<?= $uri === 'admin/seekers' ? 'active' : '' ?>"><i class="bi bi-people me-2"></i>Job Seekers</a>
            <a href="/admin/employers" class="<?= $uri === 'admin/employers' ? 'active' : '' ?>"><i class="bi bi-building me-2"></i>Employers</a>
            <a href="/admin/jobs" class="<?= $uri === 'admin/jobs' ? 'active' : '' ?>"><i class="bi bi-briefcase me-2"></i>Jobs</a>
            <a href="/admin/companies" class="<?= $uri === 'admin/companies' ? 'active' : '' ?>"><i class="bi bi-patch-check me-2"></i>Companies</a>
            <a href="/admin/categories" class="<?= $uri === 'admin/categories' ? 'active' : '' ?>"><i class="bi bi-tags me-2"></i>Categories</a>
            <a href="/admin/cities" class="<?= $uri === 'admin/cities' ? 'active' : '' ?>"><i class="bi bi-geo-alt me-2"></i>Cities</a>
            <a href="/admin/skills" class="<?= $uri === 'admin/skills' ? 'active' : '' ?>"><i class="bi bi-tools me-2"></i>Skills</a>
            <a href="/admin/plans" class="<?= $uri === 'admin/plans' ? 'active' : '' ?>"><i class="bi bi-card-checklist me-2"></i>Plans</a>
            <a href="/admin/payments" class="<?= $uri === 'admin/payments' ? 'active' : '' ?>"><i class="bi bi-currency-rupee me-2"></i>Payments</a>
            <a href="/admin/banners" class="<?= $uri === 'admin/banners' ? 'active' : '' ?>"><i class="bi bi-images me-2"></i>Banners</a>
            <a href="/admin/reports" class="<?= $uri === 'admin/reports' ? 'active' : '' ?>"><i class="bi bi-flag me-2"></i>Reported Jobs</a>
            <a href="/admin/broadcast" class="<?= $uri === 'admin/broadcast' ? 'active' : '' ?>"><i class="bi bi-megaphone me-2"></i>Push Broadcast</a>
            <a href="/admin/settings" class="<?= $uri === 'admin/settings' ? 'active' : '' ?>"><i class="bi bi-gear me-2"></i>Settings</a>
            <a href="/admin/logs" class="<?= $uri === 'admin/logs' ? 'active' : '' ?>"><i class="bi bi-journal-text me-2"></i>Activity Logs</a>
        </nav>
    </aside>

    <div class="flex-grow-1 min-w-0">
        <header class="bg-white border-bottom px-4 py-2 d-flex justify-content-between align-items-center">
            <h1 class="h5 mb-0 fw-semibold"><?= esc($pageTitle ?? 'Dashboard') ?></h1>
            <div class="d-flex align-items-center gap-3">
                <span class="text-muted small d-none d-sm-inline"><?= esc(session()->get('admin_email') ?? '') ?></span>
                <a href="/" class="btn btn-sm btn-outline-secondary">Public Site</a>
                <form method="post" action="/admin/logout" class="m-0">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger">Logout</button>
                </form>
            </div>
        </header>

        <main class="p-4">
            <?php if (session()->getFlashdata('success')): ?>
                <div class="alert alert-success alert-dismissible fade show">
                    <?= esc(session()->getFlashdata('success')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>
            <?php if (session()->getFlashdata('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <?= esc(session()->getFlashdata('error')) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?= $this->renderSection('content') ?>
        </main>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<script>
window.JS_CSRF_NAME = <?= json_encode(csrf_token()) ?>;
window.JS_CSRF_HASH = <?= json_encode(csrf_hash()) ?>;
function escHtml(s) {
    return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
