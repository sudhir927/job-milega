<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<style>
    .resume-sheet {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(18, 18, 36, 0.08);
        padding: 36px 40px;
        min-height: 820px;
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
        font-size: 0.82rem;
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
    .ai-banner {
        background: linear-gradient(135deg, #EEF2FF 0%, #FFF5F2 100%);
        border: 1px solid #C7D5FE;
        border-radius: 1rem;
    }
    @media print {
        nav, footer, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
        .col-lg-7 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
        .resume-sheet { border: none !important; box-shadow: none !important; border-radius: 0 !important; padding: 8px 0 !important; }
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
    $langsStr   = implode(', ', (array) ($profile['languages'] ?? []));
    $about      = (string) ($profile['about'] ?? '');
    $dob        = (string) ($empRow->dob ?? '');
    $photoPath  = (string) ($empRow->photo ?? '');
?>
<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div>
            <a href="/seeker/dashboard" class="small text-decoration-none">&larr; Back to Dashboard</a>
            <h1 class="h4 fw-bold mt-1 mb-0">AI Resume Builder <span class="badge rounded-pill ms-1" style="background:var(--jm-accent);font-size:.7rem;">Job Milega</span></h1>
            <p class="small text-secondary mb-0">Reads your full profile automatically, generates ATS-friendly content with AI, and exports clean PDF.</p>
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

    <!-- AI Auto-Fill Banner & ATS Score -->
    <div class="ai-banner p-3 p-md-4 mb-4 no-print">
        <div class="row g-3 align-items-center">
            <div class="col-md-7">
                <div class="fw-bold mb-1"><i class="bi bi-stars text-primary me-1"></i>Auto-Generate Resume from Your Profile</div>
                <div class="small text-secondary">Automatically creates a tailored <strong>Headline</strong>, <strong>Professional Summary</strong>, <strong>Work Achievements</strong>, and <strong>Recommended Skills</strong> using all your profile data.</div>
                <div id="aiStatusMsg" class="small text-success fw-semibold mt-1 d-none"></div>
            </div>
            <div class="col-md-5 text-md-end d-flex flex-wrap justify-content-md-end align-items-center gap-3">
                <div class="text-start">
                    <div class="small text-secondary fw-semibold">ATS Score</div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress" style="width:90px;height:8px;">
                            <div id="atsBar" class="progress-bar bg-success" style="width:0%"></div>
                        </div>
                        <span id="atsScore" class="small fw-bold text-dark">0%</span>
                    </div>
                </div>
                <button type="button" id="aiGenBtn" class="btn btn-accent rounded-pill px-4 fw-semibold">
                    <i class="bi bi-stars me-1"></i>AI Generate &amp; Auto-Fill
                </button>
            </div>
        </div>
    </div>

    <div class="row g-4 align-items-start">
        <!-- Left Editable Form -->
        <div class="col-lg-5 no-print">
            <form method="post" action="/seeker/profile" class="portal-card bg-white p-4" id="resumeBuilderForm">
                <?= csrf_field() ?>
                <div class="fw-bold mb-3"><i class="bi bi-pencil-square me-1 text-primary"></i>Complete Resume Details</div>

                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Full Name</label>
                    <input type="text" name="name" id="rbName" class="form-control form-control-sm" value="<?= esc($name) ?>">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Resume Headline <span class="badge bg-primary-subtle text-primary">AI</span></label>
                    <input type="text" id="rbHeadline" class="form-control form-control-sm" value="<?= esc($title !== '' ? $title . ($expYears > 0 ? ' | ' . $expYears . ' Years Exp' : '') : '') ?>" placeholder="Click AI Generate to create a strong headline">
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
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">LinkedIn / Portfolio Link (optional)</label>
                    <input type="url" id="rbLink" class="form-control form-control-sm" placeholder="https://linkedin.com/in/yourname">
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
                    <label class="form-label small fw-semibold mb-1">Professional Summary <span class="badge bg-primary-subtle text-primary">AI</span></label>
                    <textarea name="about" id="rbAbout" rows="3" class="form-control form-control-sm" placeholder="Click AI Generate or write your summary..."><?= esc($about) ?></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Key Achievements / Bullet Points (1 per line) <span class="badge bg-primary-subtle text-primary">AI</span></label>
                    <textarea id="rbBullets" rows="4" class="form-control form-control-sm" placeholder="Click AI Generate to create bullet points..."></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Education</label>
                    <input type="text" name="education" id="rbEdu" class="form-control form-control-sm" value="<?= esc($education) ?>" placeholder="e.g. B.Tech Computer Science">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Skills (comma separated) <span class="badge bg-primary-subtle text-primary">AI</span></label>
                    <input type="text" name="skills" id="rbSkills" class="form-control form-control-sm" value="<?= esc($skillsStr) ?>" placeholder="PHP, MySQL, React, Sales">
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold mb-1">Projects / Certifications (1 per line)</label>
                    <textarea id="rbProjects" rows="2" class="form-control form-control-sm" placeholder="e.g. Job Portal Web App (PHP, MySQL)"></textarea>
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Languages</label>
                        <input type="text" id="rbLangs" class="form-control form-control-sm" value="<?= esc($langsStr) ?>" placeholder="English, Hindi">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold mb-1">Date of Birth</label>
                        <input type="date" id="rbDob" class="form-control form-control-sm" value="<?= esc($dob) ?>">
                    </div>
                </div>
                <input type="hidden" name="expected_salary" value="<?= esc($salary) ?>">
                <input type="hidden" name="gender" value="<?= esc((string) ($profile['gender'] ?? '')) ?>">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">
                    <i class="bi bi-check2-circle me-1"></i>Save Details to Profile
                </button>
            </form>
        </div>

        <!-- Right Live Printable Resume Preview -->
        <div class="col-lg-7">
            <div class="resume-sheet tpl-modern" id="resumeSheet">
                <div class="resume-header d-flex align-items-center justify-content-between gap-3">
                    <div class="flex-grow-1">
                        <h2 class="h3 fw-bold mb-1" id="pvName"><?= esc($name !== '' ? $name : 'Your Name') ?></h2>
                        <div class="fw-semibold text-primary mb-2 small" id="pvHeadline"><?= esc($title !== '' ? $title . ($expYears > 0 ? ' | ' . $expYears . ' Years Exp' : '') : 'Your Professional Headline') ?></div>
                        <div class="small text-secondary d-flex flex-wrap gap-3">
                            <?php if ($email !== ''): ?><span><i class="bi bi-envelope me-1"></i><?= esc($email) ?></span><?php endif; ?>
                            <span id="pvPhoneWrap" class="<?= $phone === '' ? 'd-none' : '' ?>"><i class="bi bi-telephone me-1"></i><span id="pvPhone"><?= esc($phone) ?></span></span>
                            <span id="pvCityWrap" class="<?= $cityName === '' ? 'd-none' : '' ?>"><i class="bi bi-geo-alt me-1"></i><span id="pvCity"><?= esc($cityName) ?></span></span>
                            <span id="pvLinkWrap" class="d-none"><i class="bi bi-link-45deg me-1"></i><span id="pvLink"></span></span>
                        </div>
                    </div>
                    <?php if ($photoPath !== ''): ?>
                        <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border flex-shrink-0" style="width:78px;height:78px;object-fit:cover;">
                    <?php endif; ?>
                </div>

                <!-- Summary -->
                <div class="mb-4">
                    <div class="resume-section-title">Professional Summary</div>
                    <p class="small mb-0 text-secondary" id="pvAbout"><?= esc($about !== '' ? $about : 'Click "AI Generate & Auto-Fill" to create a strong ATS-friendly summary.') ?></p>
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
                    <ul class="small text-secondary mt-2 mb-1 ps-3 d-none" id="pvBullets"></ul>
                    <div class="small text-secondary mt-1<?= $notice === '' ? ' d-none' : '' ?>" id="pvNoticeWrap">Notice Period: <strong id="pvNotice"><?= esc($notice) ?></strong></div>
                </div>

                <!-- Projects & Certifications -->
                <div class="mb-4 d-none" id="pvProjectsWrap">
                    <div class="resume-section-title">Projects &amp; Certifications</div>
                    <ul class="small text-secondary mb-0 ps-3" id="pvProjects"></ul>
                </div>

                <!-- Education -->
                <div class="mb-4">
                    <div class="resume-section-title">Education</div>
                    <div class="small fw-semibold" id="pvEdu"><?= esc($education !== '' ? $education : 'Add your highest qualification') ?></div>
                </div>

                <!-- Skills -->
                <div class="mb-4">
                    <div class="resume-section-title">Key Skills</div>
                    <div id="pvSkills">
                        <?php foreach ((array) ($profile['skills'] ?? []) as $sk): ?>
                            <?php if (trim((string) $sk) !== ''): ?>
                                <span class="resume-skill-chip"><?= esc(trim((string) $sk)) ?></span>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Languages & Personal Details -->
                <div class="row g-2 pt-2 border-top small text-secondary" id="pvExtraRow">
                    <div class="col-6<?= $langsStr === '' ? ' d-none' : '' ?>" id="pvLangsWrap"><strong>Languages:</strong> <span id="pvLangs"><?= esc($langsStr) ?></span></div>
                    <div class="col-6<?= $dob === '' ? ' d-none' : '' ?>" id="pvDobWrap"><strong>DOB:</strong> <span id="pvDob"><?= esc($dob) ?></span></div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        let csrfName = '<?= csrf_token() ?>';
        let csrfHash = '<?= csrf_hash() ?>';

        const sheet = document.getElementById('resumeSheet');
        document.getElementById('tplSwitch')?.addEventListener('change', function () {
            sheet.classList.remove('tpl-modern', 'tpl-classic');
            sheet.classList.add(this.value);
        });

        const computeScore = () => {
            let score = 0;
            if (document.getElementById('rbName').value.trim()) score += 10;
            if (document.getElementById('rbPhone').value.trim()) score += 10;
            if (document.getElementById('rbHeadline').value.trim()) score += 10;
            if (document.getElementById('rbAbout').value.trim().length > 20) score += 15;
            if (document.getElementById('rbTitle').value.trim() || document.getElementById('rbCompany').value.trim()) score += 15;
            if (document.getElementById('rbBullets').value.trim()) score += 15;
            if (document.getElementById('rbEdu').value.trim()) score += 10;
            if (document.getElementById('rbSkills').value.trim()) score += 10;
            if (document.getElementById('rbLangs').value.trim()) score += 5;
            score = Math.min(100, score);
            document.getElementById('atsBar').style.width = score + '%';
            document.getElementById('atsScore').textContent = score + '%';
        };

        const renderBullets = (text, listEl) => {
            listEl.innerHTML = '';
            const lines = text.split('\n').map(l => l.replace(/^[•\-*]\s*/, '').trim()).filter(Boolean);
            lines.forEach(line => {
                const li = document.createElement('li');
                li.textContent = line;
                listEl.appendChild(li);
            });
            return lines.length > 0;
        };

        const renderSkills = (text) => {
            const box = document.getElementById('pvSkills');
            box.innerHTML = '';
            text.split(',').map(s => s.trim()).filter(Boolean).forEach(sk => {
                const span = document.createElement('span');
                span.className = 'resume-skill-chip';
                span.textContent = sk;
                box.appendChild(span);
            });
        };

        const bind = (id, targetId, fallback = '') => {
            const el = document.getElementById(id);
            const target = document.getElementById(targetId);
            if (!el || !target) return;
            el.addEventListener('input', () => {
                target.textContent = el.value.trim() || fallback;
                computeScore();
            });
        };

        bind('rbName', 'pvName', 'Your Name');
        bind('rbHeadline', 'pvHeadline', 'Your Professional Headline');
        bind('rbAbout', 'pvAbout', 'Click "AI Generate & Auto-Fill" to create a strong ATS-friendly summary.');
        bind('rbEdu', 'pvEdu', 'Add your highest qualification');

        document.getElementById('rbPhone')?.addEventListener('input', function () {
            document.getElementById('pvPhone').textContent = this.value.trim();
            document.getElementById('pvPhoneWrap').classList.toggle('d-none', !this.value.trim());
            computeScore();
        });
        document.getElementById('rbLink')?.addEventListener('input', function () {
            document.getElementById('pvLink').textContent = this.value.trim();
            document.getElementById('pvLinkWrap').classList.toggle('d-none', !this.value.trim());
        });
        document.getElementById('rbCity')?.addEventListener('change', function () {
            const name = this.options[this.selectedIndex]?.dataset?.name || '';
            document.getElementById('pvCity').textContent = name;
            document.getElementById('pvCityWrap').classList.toggle('d-none', !name);
        });
        document.getElementById('rbLangs')?.addEventListener('input', function () {
            document.getElementById('pvLangs').textContent = this.value.trim();
            document.getElementById('pvLangsWrap').classList.toggle('d-none', !this.value.trim());
            computeScore();
        });
        document.getElementById('rbDob')?.addEventListener('input', function () {
            document.getElementById('pvDob').textContent = this.value.trim();
            document.getElementById('pvDobWrap').classList.toggle('d-none', !this.value.trim());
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
            computeScore();
        };
        ['rbTitle', 'rbCompany', 'rbIndustry', 'rbDept', 'rbFrom', 'rbExp', 'rbNotice'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', updateExp);
        });

        document.getElementById('rbSkills')?.addEventListener('input', function () {
            renderSkills(this.value);
            computeScore();
        });
        document.getElementById('rbBullets')?.addEventListener('input', function () {
            const has = renderBullets(this.value, document.getElementById('pvBullets'));
            document.getElementById('pvBullets').classList.toggle('d-none', !has);
            computeScore();
        });
        document.getElementById('rbProjects')?.addEventListener('input', function () {
            const has = renderBullets(this.value, document.getElementById('pvProjects'));
            document.getElementById('pvProjectsWrap').classList.toggle('d-none', !has);
        });

        // AI Auto-Fill button handler
        document.getElementById('aiGenBtn')?.addEventListener('click', async function () {
            const btn = this;
            const statusMsg = document.getElementById('aiStatusMsg');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating...';

            try {
                const citySelect = document.getElementById('rbCity');
                const cityName = citySelect?.options[citySelect.selectedIndex]?.dataset?.name || '';
                const body = new URLSearchParams({
                    name: document.getElementById('rbName').value,
                    current_title: document.getElementById('rbTitle').value,
                    current_company: document.getElementById('rbCompany').value,
                    industry: document.getElementById('rbIndustry').value,
                    department: document.getElementById('rbDept').value,
                    education: document.getElementById('rbEdu').value,
                    experience_years: document.getElementById('rbExp').value,
                    notice_period: document.getElementById('rbNotice').value,
                    city_name: cityName,
                    skills: document.getElementById('rbSkills').value,
                    [csrfName]: csrfHash,
                });

                const res = await fetch('/seeker/resume-builder/ai-generate', { method: 'POST', body });
                const data = await res.json();
                if (data.csrf_hash) csrfHash = data.csrf_hash;

                if (data.status) {
                    if (data.headline) {
                        document.getElementById('rbHeadline').value = data.headline;
                        document.getElementById('pvHeadline').textContent = data.headline;
                    }
                    if (data.summary) {
                        document.getElementById('rbAbout').value = data.summary;
                        document.getElementById('pvAbout').textContent = data.summary;
                    }
                    if (Array.isArray(data.bullets)) {
                        const txt = data.bullets.join('\n');
                        document.getElementById('rbBullets').value = txt;
                        const has = renderBullets(txt, document.getElementById('pvBullets'));
                        document.getElementById('pvBullets').classList.toggle('d-none', !has);
                    }
                    if (Array.isArray(data.skills)) {
                        const sk = data.skills.join(', ');
                        document.getElementById('rbSkills').value = sk;
                        renderSkills(sk);
                    }
                    if (Array.isArray(data.languages) && !document.getElementById('rbLangs').value.trim()) {
                        const lg = data.languages.join(', ');
                        document.getElementById('rbLangs').value = lg;
                        document.getElementById('pvLangs').textContent = lg;
                        document.getElementById('pvLangsWrap').classList.remove('d-none');
                    }
                    statusMsg.textContent = '✨ Resume auto-filled using ' + (data.source || 'AI') + '! Review and click Download / Print PDF.';
                    statusMsg.classList.remove('d-none');
                    computeScore();
                }
            } catch (err) {
                statusMsg.textContent = 'Could not auto-generate right now. Please try again.';
                statusMsg.classList.remove('d-none', 'text-success');
                statusMsg.classList.add('text-danger');
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-stars me-1"></i>AI Generate & Auto-Fill';
            }
        });

        computeScore();
    })();
</script>
<?= $this->endSection() ?>
