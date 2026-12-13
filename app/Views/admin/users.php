<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <span class="fw-semibold"><?= esc($pageTitle) ?></span>
        <select id="statusFilter" class="form-select form-select-sm w-auto">
            <option value="">All Statuses</option>
            <option value="active">Active</option>
            <option value="blocked">Blocked</option>
        </select>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="usersTable" class="table table-striped w-100">
                <thead>
                    <tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Status</th><th>Last Login</th><th>Action</th></tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const table = $('#usersTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: {
        url: '/admin/users/datatable',
        data: d => {
            d.role = <?= json_encode($role) ?>;
            d.status = $('#statusFilter').val();
        }
    },
    columns: [
        { data: 'id' },
        { data: 'name', render: v => escHtml(v || '-') },
        { data: 'email', render: v => escHtml(v || '-') },
        { data: 'phone', render: v => escHtml(v || '-') },
        { data: 'status', render: v => `<span class="badge bg-${v === 'active' ? 'success' : 'danger'}">${escHtml(v)}</span>` },
        { data: 'last_login_at', render: v => escHtml(v || '-') },
        {
            data: null,
            orderable: false,
            render: row => {
                const nextStatus = row.status === 'active' ? 'blocked' : 'active';
                const label = row.status === 'active' ? 'Block' : 'Unblock';
                const btn = row.status === 'active' ? 'btn-outline-danger' : 'btn-outline-success';
                return `<form method="post" action="/admin/users/${row.id}/status" class="d-inline">
                    <input type="hidden" name="${window.JS_CSRF_NAME}" value="${window.JS_CSRF_HASH}">
                    <input type="hidden" name="status" value="${nextStatus}">
                    <button class="btn btn-sm ${btn}">${label}</button>
                </form>`;
            }
        }
    ]
});
$('#statusFilter').on('change', () => table.ajax.reload());
</script>
<?= $this->endSection() ?>
