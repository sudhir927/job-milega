<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Jobs Moderation &amp; Management</span>
        <select id="jobStatusFilter" class="form-select form-select-sm w-auto">
            <option value="">All Statuses</option>
            <?php foreach (['pending', 'active', 'paused', 'closed', 'rejected'] as $st): ?>
                <option value="<?= $st ?>" <?= ($statusFilter ?? '') === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table id="jobsTable" class="table table-striped w-100">
                <thead>
                    <tr><th>ID</th><th>Title</th><th>Company</th><th>City / Cat</th><th>Status</th><th>Featured</th><th>Actions</th></tr>
                </thead>
            </table>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog"><form method="post" id="rejectForm" class="modal-content">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Reject Job</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body">
            <label class="form-label">Rejection Reason</label>
            <input type="text" name="reject_reason" class="form-control" required maxlength="255" placeholder="e.g. Incomplete job description">
        </div>
        <div class="modal-footer"><button class="btn btn-danger">Reject Job</button></div>
    </form></div>
</div>

<!-- Edit Modal -->
<div class="modal fade" id="editModal" tabindex="-1">
    <div class="modal-dialog modal-lg"><form method="post" id="editForm" class="modal-content">
        <?= csrf_field() ?>
        <div class="modal-header"><h5 class="modal-title">Edit Job</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body row g-3">
            <div class="col-md-12"><label class="form-label">Title</label><input type="text" name="title" id="ejTitle" class="form-control" required></div>
            <div class="col-md-6">
                <label class="form-label">Category</label>
                <select name="category_id" id="ejCategory" class="form-select">
                    <?php foreach ($categories as $cat): ?><option value="<?= (int) $cat['id'] ?>"><?= esc($cat['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">City</label>
                <select name="city_id" id="ejCity" class="form-select">
                    <?php foreach ($cities as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label">Salary Min</label><input type="number" name="salary_min" id="ejSalMin" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Salary Max</label><input type="number" name="salary_max" id="ejSalMax" class="form-control"></div>
            <div class="col-md-12"><label class="form-label">Description</label><textarea name="description" id="ejDesc" rows="4" class="form-control" required></textarea></div>
        </div>
        <div class="modal-footer"><button class="btn btn-primary">Save Changes</button></div>
    </form></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const jobsTable = $('#jobsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: { url: '/admin/jobs/datatable', data: d => { d.status = $('#jobStatusFilter').val(); } },
    columns: [
        { data: 'id' },
        { data: 'title', render: v => escHtml(v) },
        { data: 'company_name', render: v => escHtml(v) },
        { data: null, render: r => `${escHtml(r.city_name)} / ${escHtml(r.category_name)}` },
        { data: 'status', render: v => `<span class="badge bg-${v==='active'?'success':(v==='pending'?'warning text-dark':'secondary')}">${escHtml(v)}</span>` },
        { data: 'is_featured', render: v => Number(v) ? '<span class="badge bg-info text-dark">Featured</span>' : '-' },
        {
            data: null,
            orderable: false,
            render: r => {
                const csrf = `<input type="hidden" name="${window.JS_CSRF_NAME}" value="${window.JS_CSRF_HASH}">`;
                const rowJson = escHtml(JSON.stringify(r));
                return `<div class="d-flex flex-wrap gap-1">
                    ${r.status !== 'active' ? `<form method="post" action="/admin/jobs/${r.id}/approve">${csrf}<button class="btn btn-xs btn-sm btn-success">Approve</button></form>` : ''}
                    ${r.status !== 'rejected' ? `<button type="button" class="btn btn-sm btn-warning" onclick="openReject(${r.id})">Reject</button>` : ''}
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick='openEdit(${rowJson})'>Edit</button>
                    <form method="post" action="/admin/jobs/${r.id}/feature">${csrf}<button class="btn btn-sm btn-outline-info">${Number(r.is_featured)?'Unfeature':'Feature'}</button></form>
                    <form method="post" action="/admin/jobs/${r.id}/delete" onsubmit="return confirm('Delete job?')">${csrf}<button class="btn btn-sm btn-outline-danger">Del</button></form>
                </div>`;
            }
        }
    ]
});
$('#jobStatusFilter').on('change', () => jobsTable.ajax.reload());
function openReject(id) {
    document.getElementById('rejectForm').action = `/admin/jobs/${id}/reject`;
    new bootstrap.Modal(document.getElementById('rejectModal')).show();
}
function openEdit(r) {
    document.getElementById('editForm').action = `/admin/jobs/${r.id}/update`;
    document.getElementById('ejTitle').value = r.title || '';
    document.getElementById('ejCategory').value = r.category_id;
    document.getElementById('ejCity').value = r.city_id;
    document.getElementById('ejSalMin').value = r.salary_min || '';
    document.getElementById('ejSalMax').value = r.salary_max || '';
    document.getElementById('ejDesc').value = r.description || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
<?= $this->endSection() ?>
