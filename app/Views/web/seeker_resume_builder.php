<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<style>
    .resume-sheet {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(18, 18, 36, 0.08);
        padding: 36px 40px;
        min-height: 760px;
        color: #1E293B;
    }
    .resume-sheet.tpl-modern .resume-header {
        border-bottom: 3px solid #275DF5;
        padding-bottom: 16px;
        margin-bottom: 20px;
    }
    .resume-sheet.tpl-classic .resume-header {
        border-bottom: 2px solid #1E293B;
        padding-bottom: 14px;
        margin-bottom: 18px;
        text-align: center;
    }
    .resume-section-title {
        font-size: 0.85rem;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #275DF5;
        border-bottom: 1px solid #E2E8F0;
        padding-bottom: 4px;
        margin-bottom: 10px;
    }
    .resume-sheet.tpl-classic .resume-section-title {
        color: #1E293B;
    }
    .resume-skill-chip {
        display: inline-block;
        background: #EEF2FF;
        color: #1E3A8A;
        border-radius: 999px;
        padding: 3px 11px;
        font-size: 0.78rem;
        font-weight: 600;
        margin: 0 6px 6px 0;
    }
    @media print {
        nav, footer, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
        .col-lg-7 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
        .resume-sheet { border: none !important; box-shadow: none !important; border-radius: 0 !important; padding: 10px 0 !important; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $name       = (string) ($profile['name'] ?? '');
    $email      = (string) ($profile['email'] ?? '');
    $phone      = (string) ($profile['phone'] ?? '');
    $cityName   = (string) ($profile['city_name'] ?? '');
    $title      = (string) ($empRow->current_title ?? '');
    $company    = (string) ($empRow->current_company ?? '');
    $empFrom    = (string) ($empRow->employment_from ?? '');
    $expYears   = (string) ($profile['experience_years'] ?? '0');
    $salary     = (string) ($profile['expected_salary'] ?? '');
    $notice     = (string) ($empRow->notice_period ?? '');
    $industry   = (string) ($empRow->industry ?? '');
    $department = (string) ($empRow->department ?? '');
    $education  = (string) ($profile['education'] ?? '');
    $skillsStr  = implode(', ', (array) ($profile['skills'] ?? []));
    $about      = (string) ($profile['about'] ?? '');
    $photoPath  = (string) ($empRow->photo ?? '');
?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 no-print">
        <div>
            <a href="/seeker/dashboard" class="small text-decoration-none">&larr; Back to Dashboard</a>
            <h1 class="h4 fw-bold mt-1 mb-0">Job Milega Resume Builder</h1>
            <p class="small text-secondary mb-0">Edit on the left, see live preview on the right, save to profile or download PDF.</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <select id="tplSwitch" class="form-select form-select-sm rounded-pill px-3" style="width:auto;">
                <option value="tpl-modern">Modern Blue</option>
                <option value="tpl-classic">Classic Minimal</option>
            </select>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Download / Print PDF
            </button>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Left Editable Form -->
        <div class="col-lg-5 no-print">
            <form method="post" action="/seeker/profile" class="portal-card bg-white p-4">
                <?= csrf_field() ?>
                <div class="fw-bold mb-3"><i class="bi bi-pencil-square me-1 text-primary"></i>Edit Resume Details</div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Full Name</label>
                    <input type="text" name="name" id="rbName" class="form-control form-control-sm" value="<?= esc($name) ?>">
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Phone</label>
                        <input type="text" name="phone" id="rbPhone" class="form-control form-control-sm" value="<?= esc($phone) ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">City</label>
                        <select name="city_id" id="rbCity" class="form-select form-select-sm">
                            <option value="">Select City</option>
                            <?php foreach ($cities as $c): ?>
                                <option value="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" <?= (int) ($profile['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Job Title</label>
                        <input type="text" name="current_title" id="rbTitle" class="form-control form-control-sm" value="<?= esc($title) ?>" placeholder="e.g. Software Engineer">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Company</label>
                        <input type="text" name="current_company" id="rbCompany" class="form-control form-control-sm" value="<?= esc($company) ?>" placeholder="e.g. TCS">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-4">
                        <label class="form-label small fw-semibold mb-1">Start (MM/YYYY)</label>
                        <input type="month" name="employment_from" id="rbFrom" class="form-control form-control-sm" value="<?= esc($empFrom) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold mb-1">Exp (Yrs)</label>
                        <input type="number" step="0.5" min="0" name="experience_years" id="rbExp" class="form-control form-control-sm" value="<?= esc($expYears) ?>">
                    </div>
                    <div class="col-4">
                        <label class="form-label small fw-semibold mb-1">Notice Period</label>
                        <input type="text" name="notice_period" id="rbNotice" class="form-control form-control-sm" value="<?= esc($notice) ?>" placeholder="1 Month">
                    </div>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Industry</label>
                        <input type="text" name="industry" id="rbIndustry" class="form-control form-control-sm" value="<?= esc($industry) ?>" placeholder="IT Services">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Department</label>
                        <input type="text" name="department" id="rbDept" class="form-control form-control-sm" value="<?= esc($department) ?>" placeholder="Engineering">
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Education</label>
                    <input type="text" name="education" id="rbEdu" class="form-control form-control-sm" value="<?= esc($education) ?>" placeholder="e.g. B.Tech Computer Science">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Skills (comma separated)</label>
                    <input type="text" name="skills" id="rbSkills" class="form-control form-control-sm" value="<?= esc($skillsStr) ?>" placeholder="PHP, MySQL, React, Sales">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold mb-1">Professional Summary</label>
                    <textarea name="about" id="rbAbout" rows="3" class="form-control form-control-sm" placeholder="Write a brief summary of your strengths and experience..."><?= esc($about) ?></textarea>
                </div>
                <input type="hidden" name="expected_salary" value="<?= esc($salary) ?>">
                <input type="hidden" name="gender" value="<?= esc((string) ($profile['gender'] ?? '')) ?>">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i>Save Resume to Profile
                </button>
            </form>
        </div>

        <!-- Right Live Printable Resume Preview -->
        <div class="col-lg-7">
            <div class="resume-sheet tpl-modern" id="resumeSheet">
                <div class="resume-header d-flex align-items-center justify-content-between gap-3">
                    <div class="flex-grow-1">
                        <h2 class="h3 fw-bold mb-1" id="pvName"><?= esc($name !== '' ? $name : 'Your Name') ?></h2>
                        <div class="fw-semibold text-primary mb-2" id="pvTitle"><?= esc($title !== '' ? $title : 'Job Title / Headline') ?></div>
                        <div class="small text-secondary d-flex flex-wrap gap-3">
                            <?php if ($email !== ''): ?><span><i class="bi bi-envelope me-1"></i><?= esc($email) ?></span><?php endif; ?>
                            <span id="pvPhoneWrap" class="<?= $phone === '' ? 'd-none' : '' ?>"><i class="bi bi-telephone me-1"></i><span id="pvPhone"><?= esc($phone) ?></span></span>
                            <span id="pvCityWrap" class="<?= $cityName === '' ? 'd-none' : '' ?>"><i class="bi bi-geo-alt me-1"></i><span id="pvCity"><?= esc($cityName) ?></span></span>
                        </div>
                    </div>
                    <?php if ($photoPath !== ''): ?>
                        <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border flex-shrink-0" style="width:76px;height:76px;object-fit:cover;">
                    <?php endif; ?>
                </div>

                <!-- Summary -->
                <div class="mb-4">
                    <div class="resume-section-title">Professional Summary</div>
                    <p class="small mb-0 text-secondary" id="pvAbout"><?= esc($about !== '' ? $about : 'Add a short professional summary to introduce yourself to recruiters.') ?></p>
                </div>

                <!-- Experience -->
                <div class="mb-4">
                    <div class="resume-section-title">Work Experience</div>
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="fw-bold small" id="pvRoleCompany"><?= esc(trim($title . ($company !== '' ? ' at ' . $company : '')) ?: 'Add your current role & company') ?></div>
                            <div class="small text-secondary" id="pvMeta">
                                <?= esc($industry !== '' ? $industry : '') ?><?= ($industry !== '' && $department !== '') ? ' • ' : '' ?><?= esc($department !== '' ? $department : '') ?>
                            </div>
                        </div>
                        <div class="small text-secondary text-end">
                            <div id="pvDuration"><?= esc($empFrom !== '' ? $empFrom . ' – Present' : '') ?></div>
                            <div id="pvExp"><?= esc($expYears !== '' ? $expYears . ' Years Exp' : '') ?></div>
                        </div>
                    </div>
                    <div class="small text-secondary mt-1<?= $notice === '' ? ' d-none' : '' ?>" id="pvNoticeWrap">Notice Period: <strong id="pvNotice"><?= esc($notice) ?></strong></div>
                </div>

                <!-- Education -->
                <div class="mb-4">
                    <div class="resume-section-title">Education</div>
                    <div class="small fw-semibold" id="pvEdu"><?= esc($education !== '' ? $education : 'Add your highest qualification') ?></div>
                </div>

                <!-- Skills -->
                <div>
                    <div class="resume-section-title">Key Skills</div>
                    <div id="pvSkills">
                        <?php foreach ((array) ($profile['skills'] ?? []) as $sk): ?>
                            <?php if (trim((string) $sk) !== ''): ?>
                                <span class="resume-skill-chip"><?= esc(trim((string) $sk)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const sheet = document.getElementById('resumeSheet');
        document.getElementById('tplSwitch')?.addEventListener('change', function () {
            sheet.classList.remove('tpl-modern', 'tpl-classic');
            sheet.classList.add(this.value);
        });

        const bind = (id, targetId, fallback = '') => {
            const el = document.getElementById(id);
            const target = document.getElementById(targetId);
            if (!el || !target) return;
            el.addEventListener('input', () => {
                target.textContent = el.value.trim() || fallback;
            });
        };

        bind('rbName', 'pvName', 'Your Name');
        bind('rbTitle', 'pvTitle', 'Job Title / Headline');
        bind('rbAbout', 'pvAbout', 'Add a short professional summary to introduce yourself to recruiters.');
        bind('rbEdu', 'pvEdu', 'Add your highest qualification');

        document.getElementById('rbPhone')?.addEventListener('input', function () {
            document.getElementById('pvPhone').textContent = this.value.trim();
            document.getElementById('pvPhoneWrap').classList.toggle('d-none', !this.value.trim());
        });

        document.getElementById('rbCity')?.addEventListener('change', function () {
            const opt = this.options[this.selectedIndex];
            const name = opt?.dataset?.name || '';
            document.getElementById('pvCity').textContent = name;
            document.getElementById('pvCityWrap').classList.toggle('d-none', !name);
        });

        const updateExp = () => {
            const t = document.getElementById('rbTitle').value.trim();
            const c = document.getElementById('rbCompany').value.trim();
            const ind = document.getElementById('rbIndustry').value.trim();
            const dept = document.getElementById('rbDept').value.trim();
            const from = document.getElementById('rbFrom').value.trim();
            const exp = document.getElementById('rbExp').value.trim();
            const notice = document.getElementById('rbNotice').value.trim();

            document.getElementById('pvRoleCompany').textContent = (t + (c ? ' at ' + c : '')).trim() || 'Add your current role & company';
            document.getElementById('pvMeta').textContent = [ind, dept].filter(Boolean).join(' • ');
            document.getElementById('pvDuration').textContent = from ? from + ' – Present' : '';
            document.getElementById('pvExp').textContent = exp ? exp + ' Years Exp' : '';
            document.getElementById('pvNotice').textContent = notice;
            document.getElementById('pvNoticeWrap').classList.toggle('d-none', !notice);
        };
        ['rbTitle', 'rbCompany', 'rbIndustry', 'rbDept', 'rbFrom', 'rbExp', 'rbNotice'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', updateExp);
        });

        document.getElementById('rbSkills')?.addEventListener('input', function () {
            const box = document.getElementById('pvSkills');
            box.innerHTML = '';
            this.value.split(',').map(s => s.trim()).filter(Boolean).forEach(sk => {
                const span = document.createElement('span');
                span.className = 'resume-skill-chip';
                span.textContent = sk;
                box.appendChild(span);
            });
        });
    })();
</script>
<?= $this->endSection() ?>
