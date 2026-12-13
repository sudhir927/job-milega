<?= $this->extend('web/layout') ?>
<?= $this->section('content') ?>
<div class="container py-5" style="max-width:680px;">
    <h1 class="h3 fw-bold mb-3">Contact Us</h1>
    <div class="card border-0 shadow-sm p-4">
        <p class="mb-2"><strong>Support Phone:</strong> <?= esc($supportPhone) ?></p>
        <p class="mb-2"><strong>Email:</strong> support@jobsathi.in</p>
        <p class="text-muted small mb-0">Support Hours: Monday to Saturday, 9:30 AM – 6:30 PM IST</p>
    </div>
</div>
<?= $this->endSection() ?>
