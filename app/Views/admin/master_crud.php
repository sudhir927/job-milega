<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Add / Edit <?= esc(ucfirst($tab)) ?></div>
            <div class="card-body">
                <form method="post" action="/admin/<?= esc($tab) ?>/save">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="mId" value="0">
                    <div class="mb-3">
                        <label class="form-label">Name</label>
                        <input type="text" name="name" id="mName" class="form-control" required>
                    </div>
                    <?php if ($tab === 'categories'): ?>
                        <div class="mb-3"><label class="form-label">Icon Class</label><input type="text" name="icon" id="mIcon" class="form-control" placeholder="bi-briefcase"></div>
                        <div class="mb-3"><label class="form-label">Sort Order</label><input type="number" name="sort_order" id="mSort" class="form-control" value="0"></div>
                    <?php elseif ($tab === 'cities'): ?>
                        <div class="mb-3"><label class="form-label">State</label><input type="text" name="state" id="mState" class="form-control"></div>
                    <?php elseif ($tab === 'skills'): ?>
                        <div class="mb-3">
                            <label class="form-label">Category (Optional)</label>
                            <select name="category_id" id="mCatId" class="form-select">
                                <option value="">None</option>
                                <?php foreach ($categories ?? [] as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="mActive" value="1" checked>
                        <label class="form-check-label" for="mActive">Active</label>
                    </div>
                    <button class="btn btn-primary">Save</button>
                    <button type="button" class="btn btn-outline-secondary" onclick="resetMasterForm()">Reset</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">All <?= esc(ucfirst($tab)) ?></div>
            <div class="card-body table-responsive">
                <table class="table table-striped datatable-client">
                    <thead>
                        <tr>
                            <th>ID</th><th>Name</th>
                            <?php if ($tab === 'categories'): ?><th>Icon</th><th>Order</th>
                            <?php elseif ($tab === 'cities'): ?><th>State</th><?php endif; ?>
                            <th>Status</th><th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= (int) $item['id'] ?></td>
                            <td><?= esc($item['name']) ?></td>
                            <?php if ($tab === 'categories'): ?>
                                <td><?= esc($item['icon'] ?? '-') ?></td>
                                <td><?= (int) ($item['sort_order'] ?? 0) ?></td>
                            <?php elseif ($tab === 'cities'): ?>
                                <td><?= esc($item['state'] ?? '-') ?></td>
                            <?php endif; ?>
                            <td><span class="badge bg-<?= $item['is_active'] ? 'success' : 'secondary' ?>"><?= $item['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick='editMaster(<?= json_encode($item) ?>)'>Edit</button>
                                <form method="post" action="/admin/<?= esc($tab) ?>/<?= (int) $item['id'] ?>/delete" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger">Delete</button>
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
$('.datatable-client').DataTable();
function editMaster(item) {
    document.getElementById('mId').value = item.id;
    document.getElementById('mName').value = item.name || '';
    document.getElementById('mActive').checked = Number(item.is_active) === 1;
    if (document.getElementById('mIcon')) document.getElementById('mIcon').value = item.icon || '';
    if (document.getElementById('mSort')) document.getElementById('mSort').value = item.sort_order || 0;
    if (document.getElementById('mState')) document.getElementById('mState').value = item.state || '';
    if (document.getElementById('mCatId')) document.getElementById('mCatId').value = item.category_id || '';
}
function resetMasterForm() {
    document.getElementById('mId').value = 0;
    document.getElementById('mName').value = '';
    document.getElementById('mActive').checked = true;
}
</script>
<?= $this->endSection() ?>
