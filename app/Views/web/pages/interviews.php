<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-4">
    <div class="portal-card bg-white p-4 mb-4">
        <span class="badge rounded-pill mb-2 px-3 py-1" style="background:var(--jm-soft-blue);color:var(--jm-primary);">Job Milega Interview Prep</span>
        <h1 class="h3 fw-bold mb-1"><?= esc($topic !== '' ? $topic . ' Interview Questions' : 'Interview Questions & Answers') ?></h1>
        <p class="text-secondary small mb-3">Commonly asked interview rounds, tips, and sample questions to help you get hired faster.</p>
        <form method="get" action="/interviews" class="d-flex gap-2" style="max-width:460px;">
            <input type="search" name="q" class="form-control form-control-sm rounded-pill px-3" value="<?= esc($topic) ?>" placeholder="Search company or role (e.g. TCS, Sales, Software)">
            <button class="btn btn-primary btn-sm rounded-pill px-4">Search</button>
        </form>
    </div>

    <div class="row g-4">
        <div class="col-lg-8 d-grid gap-3">
            <?php
                $questions = [
                    ['round' => 'HR / Intro', 'q' => 'Tell me about yourself and your relevant experience.', 'tip' => 'Keep it to 60–90 seconds: current role/education, 2 key achievements, and why this role fits you.'],
                    ['round' => 'Technical / Role', 'q' => 'What tools, software, or processes have you used in your previous work?', 'tip' => 'Give specific examples (e.g., Excel, Tally, CRM, PHP, Flutter, or customer handling) with measurable results.'],
                    ['round' => 'Scenario', 'q' => 'How do you handle tight deadlines or difficult customers?', 'tip' => 'Use the STAR method: Situation, Task, Action you took, and positive Result.'],
                    ['round' => 'Closing', 'q' => 'What are your salary expectations and notice period?', 'tip' => 'Share a realistic range based on market standards and confirm your earliest joining date.'],
                ];
            ?>
            <?php foreach ($questions as $idx => $item): ?>
                <div class="portal-card bg-white p-4 job-card">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="badge rounded-pill text-bg-light border"><?= esc($item['round']) ?></span>
                        <span class="small text-muted">Q<?= $idx + 1 ?></span>
                    </div>
                    <h2 class="h6 fw-bold mb-2"><?= esc($item['q']) ?></h2>
                    <div class="small text-secondary mb-0"><strong>Tip:</strong> <?= esc($item['tip']) ?></div>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="col-lg-4">
            <div class="portal-card bg-white p-4">
                <h3 class="h6 fw-bold mb-2">Ready to apply?</h3>
                <p class="small text-secondary mb-3">Explore live openings matching <?= esc($topic !== '' ? $topic : 'your skills') ?> on Job Milega.</p>
                <a href="/jobs<?= $topic !== '' ? '?q=' . urlencode($topic) : '' ?>" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold mb-2">Browse Matching Jobs</a>
                <a href="/seeker/dashboard" class="btn btn-outline-primary btn-sm rounded-pill w-100 fw-semibold">Upload Your Resume</a>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
