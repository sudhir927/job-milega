<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <span class="fw-semibold">Payments History</span>
        <div class="d-flex gap-2">
            <select id="payStatusFilter" class="form-select form-select-sm w-auto">
                <option value="">All Statuses</option>
                <option value="paid">Paid</option>
                <option value="created">Created</option>
                <option value="failed">Failed</option>
            </select>
            <a href="/admin/payments/export" class="btn btn-sm btn-success"><i class="bi bi-download me-1"></i>Export CSV</a>
        </div>
    </div>
    <div class="card-body table-responsive">
        <table id="paymentsTable" class="table table-striped w-100">
            <thead>
                <tr><th>ID</th><th>User</th><th>Plan</th><th>Order ID</th><th>Payment ID</th><th>Amount</th><th>Status</th><th>Date</th></tr>
            </thead>
        </table>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
const payTable = $('#paymentsTable').DataTable({
    processing: true,
    serverSide: true,
    ajax: { url: '/admin/payments/datatable', data: d => { d.status = $('#payStatusFilter').val(); } },
    columns: [
        { data: 'id' },
        { data: 'user_email', render: v => escHtml(v) },
        { data: 'plan_name', render: v => escHtml(v) },
        { data: 'razorpay_order_id', render: v => escHtml(v) },
        { data: 'razorpay_payment_id', render: v => escHtml(v || '-') },
        { data: 'amount', render: v => `INR ${Number(v).toFixed(2)}` },
        { data: 'status', render: v => `<span class="badge bg-${v==='paid'?'success':(v==='failed'?'danger':'secondary')}">${escHtml(v)}</span>` },
        { data: 'created_at', render: v => escHtml(v) }
    ]
});
$('#payStatusFilter').on('change', () => payTable.ajax.reload());
</script>
<?= $this->endSection() ?>
