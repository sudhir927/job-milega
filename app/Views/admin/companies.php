<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white fw-semibold">Companies Verification</div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="companiesTable" class="table table-striped w-100">
                <thead>
                    <tr><th>ID</th><th>Company</th><th>Owner Email</th><th>City</th><th>Industry</th><th>Verified</th><th>Action</th></tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
$('#companiesTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: '/admin/companies/datatable',
    columns: [
        { data: 'id' },
        { data: 'name', render: v => escHtml(v) },
        { data: 'owner_email', render: v => escHtml(v || '-') },
        { data: 'city_name', render: v => escHtml(v || '-') },
        { data: 'industry', render: v => escHtml(v || '-') },
        { data: 'is_verified', render: v => Number(v) ? '<span class="badge bg-success">Verified</span>' : '<span class="badge bg-secondary">Unverified</span>' },
        {
            data: null,
            orderable: false,
            render: r => `<form method="post" action="/admin/companies/${r.id}/verify">
                <input type="hidden" name="${window.JS_CSRF_NAME}" value="${window.JS_CSRF_HASH}">
                <button class="btn btn-sm btn-${Number(r.is_verified)?'outline-warning':'success'}">${Number(r.is_verified)?'Revoke':'Verify'}</button>
            </form>`
        }
    ]
});
</script>
<?= $this->endSection() ?>
