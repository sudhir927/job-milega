<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Reported Jobs</div>
    <div class="card-body table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th>ID</th><th>Job</th><th>Reporter</th><th>Reason</th><th>Status</th><th>Reported At</th><th>Action</th></tr></thead>
            <tbody>
            <?php if ($reports === []): ?>
                <tr><td colspan="7" class="text-center text-muted py-3">No job reports found.</td></tr>
            <?php else: ?>
                <?php foreach ($reports as $r): ?>
                    <tr>
                        <td><?= (int) $r['id'] ?></td>
                        <td><?= esc($r['job_title']) ?> <span class="badge bg-secondary"><?= esc($r['job_status']) ?></span></td>
                        <td><?= esc($r['reporter_email']) ?></td>
                        <td><?= esc($r['reason']) ?></td>
                        <td><span class="badge bg-<?= $r['status'] === 'open' ? 'danger' : 'success' ?>"><?= esc($r['status']) ?></span></td>
                        <td><?= esc($r['created_at']) ?></td>
                        <td>
                            <?php if ($r['status'] === 'open'): ?>
                                <form method="post" action="/admin/reports/<?= (int) $r['id'] ?>/resolve" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-success">Resolve</button>
                                </form>
                                <form method="post" action="/admin/reports/<?= (int) $r['id'] ?>/resolve" class="d-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="close_job" value="1">
                                    <button class="btn btn-sm btn-danger">Reject Job &amp; Resolve</button>
                                </form>
                            <?php else: ?>
                                <span class="text-muted small">Resolved</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
