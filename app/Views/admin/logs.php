<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Admin Activity Logs</div>
    <div class="card-body table-responsive">
        <table id="logsTable" class="table table-striped w-100">
            <thead>
                <tr><th>ID</th><th>Admin</th><th>Action</th><th>Details</th><th>Timestamp</th></tr>
            </thead>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#logsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: '/admin/logs/datatable',
    columns: [
        { data: 'id' },
        { data: 'admin_email', render: v => escHtml(v) },
        { data: 'action', render: v => `<span class="badge bg-dark">${escHtml(v)}</span>` },
        { data: 'details', render: v => `<code>${escHtml(v || '{}')}</code>` },
        { data: 'created_at', render: v => escHtml(v) }
    ]
});
</script>
<?= $this->endSection() ?>
