<?= $this->extend('admin/layout') ?>

<?= $this->section('content') ?>
<div class="card border-0 shadow-sm" style="max-width: 680px;">
    <div class="card-header bg-white fw-semibold">Platform Settings</div>
    <div class="card-body">
        <form method="post" action="/admin/settings">
            <?= csrf_field() ?>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="autoApprove" name="auto_approve_jobs" value="1" <?= ($settings['auto_approve_jobs'] ?? '0') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="autoApprove">Auto-approve newly posted jobs (skip pending moderation)</label>
            </div>
            <div class="form-check form-switch mb-3">
                <input class="form-check-input" type="checkbox" id="maintMode" name="maintenance_mode" value="1" <?= ($settings['maintenance_mode'] ?? '0') === '1' ? 'checked' : '' ?>>
                <label class="form-check-label" for="maintMode">Maintenance Mode</label>
            </div>
            <div class="mb-3">
                <label class="form-label">Support Phone</label>
                <input type="text" name="support_phone" class="form-control" value="<?= esc($settings['support_phone'] ?? '') ?>">
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label">App Min Version</label>
                    <input type="text" name="app_min_version" class="form-control" value="<?= esc($settings['app_min_version'] ?? '1.0.0') ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">App Latest Version</label>
                    <input type="text" name="app_latest_version" class="form-control" value="<?= esc($settings['app_latest_version'] ?? '1.0.0') ?>">
                </div>
            </div>
            <button class="btn btn-primary">Save Settings</button>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
