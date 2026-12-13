<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Upload / Edit Banner</div>
            <div class="card-body">
                <form method="post" action="/admin/banners/save" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" id="bId" value="0">
                    <div class="mb-2"><label class="form-label">Title</label><input type="text" name="title" id="bTitle" class="form-control"></div>
                    <div class="mb-2"><label class="form-label">Image (JPG/PNG, max 2MB)</label><input type="file" name="image" class="form-control" accept="image/png,image/jpeg"></div>
                    <div class="mb-2"><label class="form-label">Link URL</label><input type="text" name="link" id="bLink" class="form-control" placeholder="/jobs"></div>
                    <div class="mb-2"><label class="form-label">Sort Order</label><input type="number" name="sort_order" id="bSort" class="form-control" value="0"></div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_active" id="bActive" value="1" checked>
                        <label class="form-check-label" for="bActive">Active</label>
                    </div>
                    <button class="btn btn-primary">Save Banner</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white fw-semibold">Banners</div>
            <div class="card-body table-responsive">
                <table class="table table-striped align-middle">
                    <thead><tr><th>Preview</th><th>Title</th><th>Link</th><th>Order</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($banners as $b): ?>
                        <tr>
                            <td><img src="/<?= esc($b['image']) ?>" alt="" style="height:40px;max-width:90px;object-fit:cover;" class="rounded"></td>
                            <td><?= esc($b['title'] ?? '-') ?></td>
                            <td><?= esc($b['link'] ?? '-') ?></td>
                            <td><?= (int) $b['sort_order'] ?></td>
                            <td><span class="badge bg-<?= $b['is_active'] ? 'success' : 'secondary' ?>"><?= $b['is_active'] ? 'Active' : 'Inactive' ?></span></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-outline-primary" onclick='editBanner(<?= json_encode($b) ?>)'>Edit</button>
                                <form method="post" action="/admin/banners/<?= (int) $b['id'] ?>/delete" class="d-inline" onsubmit="return confirm('Delete banner?')">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger">Del</button>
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
function editBanner(b) {
    document.getElementById('bId').value = b.id;
    document.getElementById('bTitle').value = b.title || '';
    document.getElementById('bLink').value = b.link || '';
    document.getElementById('bSort').value = b.sort_order || 0;
    document.getElementById('bActive').checked = Number(b.is_active) === 1;
}
</script>
<?= $this->endSection() ?>
