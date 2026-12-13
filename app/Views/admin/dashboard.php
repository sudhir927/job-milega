<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Job Seekers</div>
                <div class="fs-3 fw-bold text-primary"><?= number_format($stats['seekers']) ?></div>
                <div class="small text-muted">Employers: <?= number_format($stats['employers']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Active Jobs</div>
                <div class="fs-3 fw-bold text-success"><?= number_format($stats['active_jobs']) ?></div>
                <div class="small text-warning">Pending approval: <?= number_format($stats['pending_jobs']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Applications</div>
                <div class="fs-3 fw-bold text-info"><?= number_format($stats['applications']) ?></div>
                <div class="small text-danger">Open reports: <?= number_format($stats['open_reports']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body">
                <div class="text-muted small">Total Revenue</div>
                <div class="fs-3 fw-bold text-dark">INR <?= number_format($stats['total_revenue'], 2) ?></div>
                <div class="small text-muted">Total jobs: <?= number_format($stats['total_jobs']) ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Monthly Revenue (INR)</div>
            <div class="card-body"><canvas id="revenueChart" height="140"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white fw-semibold">Monthly Job Applications</div>
            <div class="card-body"><canvas id="appsChart" height="140"></canvas></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Pending Job Approvals</span>
                <a href="/admin/jobs?status=pending" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead class="table-light"><tr><th>Title</th><th>Company</th><th>City</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php if ($pendingJobs === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No pending jobs.</td></tr>
                    <?php else: ?>
                        <?php foreach ($pendingJobs as $job): ?>
                            <tr>
                                <td><?= esc($job['title']) ?></td>
                                <td><?= esc($job['company_name']) ?></td>
                                <td><?= esc($job['city_name']) ?></td>
                                <td>
                                    <form method="post" action="/admin/jobs/<?= (int) $job['id'] ?>/approve" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-success">Approve</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <span class="fw-semibold">Recent Admin Activity</span>
                <a href="/admin/logs" class="btn btn-sm btn-outline-secondary">All Logs</a>
            </div>
            <ul class="list-group list-group-flush">
                <?php if ($recentLogs === []): ?>
                    <li class="list-group-item text-muted small">No activity logged yet.</li>
                <?php else: ?>
                    <?php foreach ($recentLogs as $log): ?>
                        <li class="list-group-item d-flex justify-content-between small">
                            <span><strong><?= esc($log['action']) ?></strong> <span class="text-muted">by <?= esc($log['admin_email']) ?></span></span>
                            <span class="text-muted"><?= esc($log['created_at']) ?></span>
                        </li>
                    <?php endforeach; ?>
                <?php endif; ?>
            </ul>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const labels = <?= json_encode($stats['chart_labels']) ?>;
new Chart(document.getElementById('revenueChart'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'Revenue (INR)', data: <?= json_encode($stats['chart_revenue']) ?>, backgroundColor: '#0d6efd' }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
new Chart(document.getElementById('appsChart'), {
    type: 'line',
    data: { labels, datasets: [{ label: 'Applications', data: <?= json_encode($stats['chart_applications']) ?>, borderColor: '#198754', tension: 0.3, fill: true }] },
    options: { responsive: true, plugins: { legend: { display: false } } }
});
</script>
<?= $this->endSection() ?>
