<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm" style="max-width: 680px;">
    <div class="card-header bg-white fw-semibold">Push Notification Broadcast</div>
    <div class="card-body">
        <form method="post" action="/admin/broadcast">
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label">Audience</label>
                <select name="audience" id="audienceSelect" class="form-select" required>
                    <option value="all">All Users (Seekers + Employers)</option>
                    <option value="seekers">Job Seekers Only</option>
                    <option value="employers">Employers Only</option>
                    <option value="city">City Wise</option>
                </select>
            </div>
            <div class="mb-3 d-none" id="cityWrapper">
                <label class="form-label">Select City</label>
                <select name="city_id" class="form-select">
                    <option value="">Choose City</option>
                    <?php foreach ($cities as $c): ?><option value="<?= (int) $c['id'] ?>"><?= esc($c['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label">Title</label>
                <input type="text" name="title" class="form-control" maxlength="150" required placeholder="e.g. New Jobs Available Near You!">
            </div>
            <div class="mb-3">
                <label class="form-label">Message Body</label>
                <textarea name="body" rows="3" class="form-control" maxlength="255" required placeholder="Tap to view the latest openings in your city."></textarea>
            </div>
            <button class="btn btn-primary">Send Broadcast</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.getElementById('audienceSelect').addEventListener('change', function () {
    document.getElementById('cityWrapper').classList.toggle('d-none', this.value !== 'city');
});
</script>
<?= $this->endSection() ?>
