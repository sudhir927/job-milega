<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Create / Edit Plan</div>
            <div class="card-body">
                <form method="post" action="/admin/plans/save">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="pId" value="0">
                    <div class="mb-2"><label class="form-label">Name</label><input type="text" name="name" id="pName" class="form-control" required></div>
                    <div class="mb-2">
                        <label class="form-label">For Role</label>
                        <select name="for_role" id="pRole" class="form-select"><option value="employer">Employer</option><option value="job_seeker">Job Seeker</option></select>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col"><label class="form-label">Price (INR)</label><input type="number" step="0.01" name="price" id="pPrice" class="form-control" value="0" required></div>
                        <div class="col"><label class="form-label">Days</label><input type="number" name="duration_days" id="pDays" class="form-control" value="30" required></div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col"><label class="form-label">Job Posts</label><input type="number" name="job_posts_limit" id="pJobs" class="form-control" value="1"></div>
                        <div class="col"><label class="form-label">Unlocks</label><input type="number" name="contact_unlock_limit" id="pUnlocks" class="form-control" value="0"></div>
                        <div class="col"><label class="form-label">Featured</label><input type="number" name="featured_limit" id="pFeat" class="form-control" value="0"></div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="pActive" value="1" checked>
                        <label class="form-check-label" for="pActive">Active</label>
                    </div>
                    <button class="btn btn-primary">Save Plan</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Subscription Plans</div>
            <div class="card-body table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Name</th><th>Role</th><th>Price</th><th>Days</th><th>Quotas (J/U/F)</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($plans as $plan): ?>
                        <tr>
                            <td><?= esc($plan['name']) ?></td>
                            <td><?= esc($plan['for_role']) ?></td>
                            <td>INR <?= number_format((float) $plan['price'], 2) ?></td>
                            <td><?= (int) $plan['duration_days'] ?></td>
                            <td><?= (int) $plan['job_posts_limit'] ?> / <?= (int) $plan['contact_unlock_limit'] ?> / <?= (int) $plan['featured_limit'] ?></td>
                            <td><span class="badge bg-<?= $plan['is_active'] ? 'success' : 'secondary' ?>"><?= $plan['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick='editPlan(<?= json_encode($plan) ?>)'>Edit</button>
                                <form method="post" action="/admin/plans/<?= (int) $plan['id'] ?>/delete" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger">Disable</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function editPlan(p) {
    document.getElementById('pId').value = p.id;
    document.getElementById('pName').value = p.name;
    document.getElementById('pRole').value = p.for_role;
    document.getElementById('pPrice').value = p.price;
    document.getElementById('pDays').value = p.duration_days;
    document.getElementById('pJobs').value = p.job_posts_limit;
    document.getElementById('pUnlocks').value = p.contact_unlock_limit;
    document.getElementById('pFeat').value = p.featured_limit;
    document.getElementById('pActive').checked = Number(p.is_active) === 1;
}
</script>
<?= $this->endSection() ?>
