<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<style>
    :root {
        --rb-accent: #275DF5;
        --rb-accent-soft: #EEF2FF;
        --rb-font-scale: 1;
    }
    .resume-sheet {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        box-shadow: 0 10px 30px rgba(18, 18, 36, 0.08);
        padding: 36px 40px;
        min-height: 860px;
        color: #1E293B;
        font-size: calc(0.95rem * var(--rb-font-scale));
        line-height: 1.5;
    }
    .resume-sheet.tpl-modern .resume-header {
        border-bottom: 3px solid var(--rb-accent);
        padding-bottom: 16px;
        margin-bottom: 20px;
    }
    .resume-sheet.tpl-classic .resume-header {
        border-bottom: 2px solid #1E293B;
        padding-bottom: 14px;
        margin-bottom: 18px;
        text-align: center;
    }
    .resume-sheet.tpl-classic .resume-header .resume-contact-row {
        justify-content: center;
    }
    .resume-sheet.tpl-accent {
        border-top: 8px solid var(--rb-accent);
    }
    .resume-sheet.tpl-accent .resume-header {
        background: var(--rb-accent-soft);
        margin: -28px -40px 22px -40px;
        padding: 26px 40px 20px 40px;
        border-bottom: 1px solid #DCE3F5;
    }
    .resume-sheet.tpl-sidebar {
        padding: 0;
        overflow: hidden;
    }
    .resume-sidebar-grid {
        display: grid;
        grid-template-columns: 34% 66%;
        min-height: 860px;
    }
    .resume-sidebar-left {
        background: #121224;
        color: #F1F5F9;
        padding: 30px 22px;
    }
    .resume-sidebar-left .resume-section-title {
        color: #93C5FD;
        border-bottom-color: rgba(255,255,255,0.18);
    }
    .resume-sidebar-left .resume-skill-chip {
        background: rgba(255,255,255,0.12);
        color: #fff;
    }
    .resume-sidebar-right {
        padding: 32px 28px;
    }
    .resume-accent-text { color: var(--rb-accent) !important; }
    .resume-section-title {
        font-size: 0.78rem;
        font-weight: 700;
        letter-spacing: 0.09em;
        text-transform: uppercase;
        color: var(--rb-accent);
        border-bottom: 1.5px solid #E2E8F0;
        padding-bottom: 4px;
        margin-bottom: 10px;
    }
    .resume-sheet.tpl-classic .resume-section-title {
        color: #1E293B;
        border-bottom-color: #CBD5E1;
    }
    .resume-skill-chip {
        display: inline-block;
        background: var(--rb-accent-soft);
        color: var(--rb-accent);
        border-radius: 999px;
        padding: 3px 11px;
        font-size: 0.76rem;
        font-weight: 600;
        margin: 0 6px 6px 0;
    }
    .color-swatch {
        width: 24px;
        height: 24px;
        border-radius: 50%;
        border: 2px solid #fff;
        box-shadow: 0 0 0 1px #CBD5E1;
        cursor: pointer;
        transition: transform .15s ease;
    }
    .color-swatch.active, .color-swatch:hover {
        transform: scale(1.15);
        box-shadow: 0 0 0 2px #121224;
    }
    .ai-banner {
        background: linear-gradient(135deg, #EEF2FF 0%, #FFF5F2 100%);
        border: 1px solid #C7D5FE;
        border-radius: 1rem;
    }
    .ats-check-item {
        font-size: 0.78rem;
        display: flex;
        align-items: center;
        gap: 6px;
    }
    .resume-sheet.tpl-bold {
        padding: 0;
        overflow: hidden;
    }
    .resume-sheet.tpl-bold .resume-header {
        background: var(--rb-accent);
        color: #fff;
        padding: 28px 40px 22px 40px;
        margin-bottom: 22px;
    }
    .resume-sheet.tpl-bold .resume-header .text-secondary,
    .resume-sheet.tpl-bold .resume-header .resume-accent-text {
        color: rgba(255,255,255,0.92) !important;
    }
    .resume-sheet.tpl-bold #standardLayout > div:not(.resume-header) {
        padding-left: 40px;
        padding-right: 40px;
    }
    .resume-sheet.tpl-bold #standardLayout > div:last-child {
        padding-bottom: 30px;
    }
    .resume-sheet.tpl-timeline #standardLayout > div:not(.resume-header) {
        border-left: 2px solid var(--rb-accent);
        padding-left: 18px;
        margin-left: 6px;
        position: relative;
    }
    .resume-sheet.tpl-timeline .resume-section-title::before {
        content: "";
        position: absolute;
        left: -6px;
        top: 3px;
        width: 10px;
        height: 10px;
        border-radius: 50%;
        background: var(--rb-accent);
    }
    .resume-sheet.tpl-timeline .resume-header {
        border-bottom: 2px solid #E2E8F0;
        padding-bottom: 14px;
        margin-bottom: 20px;
    }
    .resume-sheet.tpl-card {
        background: #F8FAFC;
        padding: 28px;
    }
    .resume-sheet.tpl-card .resume-header {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-left: 5px solid var(--rb-accent);
        border-radius: 10px;
        padding: 20px 24px;
        margin-bottom: 14px;
    }
    .resume-sheet.tpl-card #standardLayout > div:not(.resume-header) {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 10px;
        padding: 16px 20px;
        margin-bottom: 12px !important;
    }
    .resume-sheet.tpl-serif {
        font-family: Georgia, "Times New Roman", serif;
    }
    .resume-sheet.tpl-serif .resume-header {
        border-bottom: 2px double #1E293B;
        padding-bottom: 14px;
        margin-bottom: 18px;
        text-align: center;
    }
    .resume-sheet.tpl-serif .resume-header .resume-contact-row {
        justify-content: center;
    }
    .resume-sheet.tpl-serif .resume-section-title {
        color: #1E293B;
        letter-spacing: 0.12em;
        border-bottom: 1px solid #94A3B8;
    }
    .resume-sheet.tpl-sidebar-light {
        padding: 0;
        overflow: hidden;
    }
    .resume-sheet.tpl-sidebar-light .resume-sidebar-left {
        background: var(--rb-accent-soft);
        color: #1E293B;
        border-right: 1px solid #DCE3F5;
    }
    .resume-sheet.tpl-sidebar-light .resume-sidebar-left .resume-section-title {
        color: var(--rb-accent);
        border-bottom-color: #CBD5E1;
    }
    .resume-sheet.tpl-sidebar-light .resume-sidebar-left .resume-skill-chip {
        background: #fff;
        color: var(--rb-accent);
        border: 1px solid #DCE3F5;
    }
    .resume-sheet.tpl-split-dark {
        padding: 0;
        overflow: hidden;
    }
    .resume-sheet.tpl-split-dark .resume-header {
        background: #121224;
        color: #fff;
        padding: 28px 40px 22px 40px;
        margin-bottom: 22px;
        border-bottom: 4px solid var(--rb-accent);
    }
    .resume-sheet.tpl-split-dark .resume-header .text-secondary {
        color: #CBD5E1 !important;
    }
    .resume-sheet.tpl-split-dark #standardLayout > div:not(.resume-header) {
        padding-left: 40px;
        padding-right: 40px;
    }
    .resume-sheet.tpl-split-dark #standardLayout > div:last-child {
        padding-bottom: 30px;
    }
    .tpl-chip {
        font-size: 0.76rem;
        padding: 4px 12px;
        border-radius: 999px;
        border: 1px solid #E2E8F0;
        background: #fff;
        color: #334155;
        cursor: pointer;
        font-weight: 600;
        transition: all .15s ease;
    }
    .tpl-chip:hover { border-color: var(--rb-accent); color: var(--rb-accent); }
    .tpl-chip.active { background: var(--rb-accent); border-color: var(--rb-accent); color: #fff; }
    @media (max-width: 767.98px) {
        .resume-sidebar-grid { grid-template-columns: 1fr; }
    }
    @media print {
        nav, footer, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .container { max-width: 100% !important; width: 100% !important; padding: 0 !important; margin: 0 !important; }
        .col-lg-7 { width: 100% !important; flex: 0 0 100% !important; max-width: 100% !important; }
        .resume-sheet { border: none !important; box-shadow: none !important; border-radius: 0 !important; }
        .resume-sheet.tpl-modern, .resume-sheet.tpl-classic { padding: 10px 0 !important; }
        .resume-sidebar-left { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-sheet.tpl-accent .resume-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-sheet.tpl-bold .resume-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-sheet.tpl-split-dark .resume-header { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-sheet.tpl-sidebar-light .resume-sidebar-left { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-sheet.tpl-card { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .resume-skill-chip { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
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
    <!-- Top Header Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div>
            <a href="/seeker/dashboard" class="small text-decoration-none">&larr; Back to Dashboard</a>
            <h1 class="h4 fw-bold mt-1 mb-0">AI Resume Builder <span class="badge rounded-pill ms-1" style="background:var(--jm-accent);font-size:.7rem;">Pro Studio</span></h1>
            <p class="small text-secondary mb-0">10 ATS templates, color themes, keyword matcher, AI content generator &amp; clean PDF export.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <?php if (! empty($profile['has_resume'])): ?>
                <a href="/seeker/resume" target="_blank" rel="noopener" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold" title="Compare with your uploaded PDF/DOC resume">
                    <i class="bi bi-file-earmark-arrow-down me-1"></i>Uploaded Resume
                </a>
            <?php endif; ?>
            <a href="/seeker/resume-wizard" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-signpost-split me-1"></i>Step-by-Step Mode
            </a>
            <select id="tplSwitch" class="form-select form-select-sm rounded-pill px-3" style="width:auto;" title="Choose template">
                <option value="tpl-modern">1. Modern Blue</option>
                <option value="tpl-sidebar">2. Executive Sidebar</option>
                <option value="tpl-accent">3. Header Banner</option>
                <option value="tpl-classic">4. Classic Minimal</option>
                <option value="tpl-bold">5. Bold Color Header</option>
                <option value="tpl-timeline">6. Career Timeline</option>
                <option value="tpl-card">7. Card Blocks</option>
                <option value="tpl-serif">8. Academic Serif</option>
                <option value="tpl-sidebar-light">9. Soft Sidebar</option>
                <option value="tpl-split-dark">10. Dark Executive</option>
            </select>
            <select id="densitySwitch" class="form-select form-select-sm rounded-pill px-3" style="width:auto;" title="Text spacing">
                <option value="0.92">Compact</option>
                <option value="1" selected>Normal</option>
                <option value="1.08">Spacious</option>
            </select>
            <div class="d-flex align-items-center gap-1 px-2">
                <button type="button" class="color-swatch active" data-color="#275DF5" data-soft="#EEF2FF" style="background:#275DF5;" title="Royal Blue"></button>
                <button type="button" class="color-swatch" data-color="#0F766E" data-soft="#CCFBF1" style="background:#0F766E;" title="Teal"></button>
                <button type="button" class="color-swatch" data-color="#121224" data-soft="#E2E8F0" style="background:#121224;" title="Midnight"></button>
                <button type="button" class="color-swatch" data-color="#7C3AED" data-soft="#EDE9FE" style="background:#7C3AED;" title="Indigo"></button>
                <button type="button" class="color-swatch" data-color="#DC2626" data-soft="#FEE2E2" style="background:#DC2626;" title="Crimson"></button>
            </div>
            <button type="button" id="copyResumeBtn" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold">
                <i class="bi bi-clipboard me-1"></i>Copy Text
            </button>
            <button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold">
                <i class="bi bi-file-earmark-pdf me-1"></i>Download PDF
            </button>
        </div>
    </div>

    <!-- Quick 10 Template Selector Bar -->
    <div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print">
        <span class="small fw-semibold text-secondary me-1"><i class="bi bi-layout-text-window-reverse me-1 text-primary"></i>Templates (10):</span>
        <button type="button" class="tpl-chip active" data-tpl="tpl-modern">1. Modern</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-sidebar">2. Exec Sidebar</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-accent">3. Banner</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-classic">4. Classic</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-bold">5. Bold</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-timeline">6. Timeline</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-card">7. Cards</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-serif">8. Serif</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-sidebar-light">9. Soft Sidebar</button>
        <button type="button" class="tpl-chip" data-tpl="tpl-split-dark">10. Dark Header</button>
    </div>

    <!-- AI Auto-Fill Banner & ATS Score Checklist -->
    <div class="ai-banner p-3 p-md-4 mb-4 no-print">
        <div class="row g-3 align-items-center">
            <div class="col-lg-7">
                <div class="fw-bold mb-1"><i class="bi bi-stars text-primary me-1"></i>Auto-Generate Resume from Your Profile</div>
                <div class="small text-secondary mb-2">Creates a tailored <strong>Headline</strong>, <strong>Professional Summary</strong>, <strong>Work Achievements</strong>, and <strong>ATS-Matched Skills</strong> in one click.</div>
                <div class="d-flex flex-wrap gap-3" id="atsChecklist"></div>
                <div id="aiStatusMsg" class="small text-success fw-semibold mt-2 d-none"></div>
            </div>
            <div class="col-lg-5 text-lg-end d-flex flex-wrap justify-content-lg-end align-items-center gap-3">
                <div class="text-start">
                    <div class="small text-secondary fw-semibold">ATS Score</div>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress" style="width:100px;height:8px;">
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
            <!-- Tabs: Edit Details | JD Keyword Matcher -->
            <ul class="nav nav-pills nav-fill mb-3 p-1 rounded-pill bg-white border" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active rounded-pill small fw-semibold py-1" data-bs-toggle="pill" data-bs-target="#tabEdit" type="button">Edit Details</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link rounded-pill small fw-semibold py-1" data-bs-toggle="pill" data-bs-target="#tabMatcher" type="button"><i class="bi bi-search me-1"></i>JD Keyword Matcher</button>
                </li>
            </ul>

            <div class="tab-content">
                <div class="tab-pane fade show active" id="tabEdit">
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
                            <label class="form-label small fw-semibold mb-1">LinkedIn / Portfolio Link</label>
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
                                <label class="form-label small fw-semibold mb-1">Start</label>
                                <input type="month" name="employment_from" id="rbFrom" class="form-control form-control-sm" value="<?= esc($empFrom) ?>">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Exp (Yrs)</label>
                                <input type="number" step="0.5" min="0" name="experience_years" id="rbExp" class="form-control form-control-sm" value="<?= esc($expYears) ?>">
                            </div>
                            <div class="col-4">
                                <label class="form-label small fw-semibold mb-1">Notice</label>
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
                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Awards / Strengths (comma separated)</label>
                            <input type="text" id="rbAwards" class="form-control form-control-sm" placeholder="e.g. Star Performer, Quick Learner">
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

                <!-- JD Keyword Matcher Tab -->
                <div class="tab-pane fade" id="tabMatcher">
                    <div class="portal-card bg-white p-4">
                        <div class="fw-bold mb-1"><i class="bi bi-bullseye text-primary me-1"></i>Job Description Keyword Matcher</div>
                        <p class="small text-secondary mb-3">Paste a target job description below. We'll highlight which important skills/keywords are missing from your resume so you can pass ATS checks.</p>
                        <textarea id="jdInput" rows="7" class="form-control form-control-sm mb-3" placeholder="Paste job description here (e.g. Looking for PHP, MySQL, REST API, Git, Agile, Communication)..."></textarea>
                        <button type="button" id="jdCheckBtn" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold mb-3">Check Keyword Match</button>
                        <div id="jdResults" class="d-none">
                            <div class="small fw-bold mb-1">Match Score: <span id="jdScore" class="text-primary">0%</span></div>
                            <div class="small text-success fw-semibold mb-1">Matched Keywords:</div>
                            <div id="jdMatched" class="mb-2 d-flex flex-wrap gap-1"></div>
                            <div class="small text-danger fw-semibold mb-1">Missing Keywords (click to add to Skills):</div>
                            <div id="jdMissing" class="d-flex flex-wrap gap-1"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Live Printable Resume Preview -->
        <div class="col-lg-7">
            <div class="resume-sheet tpl-modern" id="resumeSheet">
                <!-- Standard Layouts (Modern, Accent, Classic) -->
                <div id="standardLayout">
                    <div class="resume-header d-flex align-items-center justify-content-between gap-3">
                        <div class="flex-grow-1">
                            <h2 class="h3 fw-bold mb-1 pv-name"><?= esc($name !== '' ? $name : 'Your Name') ?></h2>
                            <div class="fw-semibold resume-accent-text mb-2 small pv-headline"><?= esc($title !== '' ? $title . ($expYears > 0 ? ' | ' . $expYears . ' Years Exp' : '') : 'Your Professional Headline') ?></div>
                            <div class="small text-secondary d-flex flex-wrap gap-3 resume-contact-row">
                                <?php if ($email !== ''): ?><span><i class="bi bi-envelope me-1"></i><?= esc($email) ?></span><?php endif; ?>
                                <span class="pv-phone-wrap<?= $phone === '' ? ' d-none' : '' ?>"><i class="bi bi-telephone me-1"></i><span class="pv-phone"><?= esc($phone) ?></span></span>
                                <span class="pv-city-wrap<?= $cityName === '' ? ' d-none' : '' ?>"><i class="bi bi-geo-alt me-1"></i><span class="pv-city"><?= esc($cityName) ?></span></span>
                                <span class="pv-link-wrap d-none"><i class="bi bi-link-45deg me-1"></i><span class="pv-link"></span></span>
                            </div>
                        </div>
                        <?php if ($photoPath !== ''): ?>
                            <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border flex-shrink-0" style="width:78px;height:78px;object-fit:cover;">
                        <?php endif; ?>
                    </div>

                    <div class="mb-4">
                        <div class="resume-section-title">Professional Summary</div>
                        <p class="small mb-0 text-secondary pv-about"><?= esc($about !== '' ? $about : 'Click "AI Generate & Auto-Fill" to create a strong ATS-friendly summary.') ?></p>
                    </div>

                    <div class="mb-4">
                        <div class="resume-section-title">Work Experience</div>
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-bold small pv-role-company"><?= esc(trim($title . ($company !== '' ? ' at ' . $company : '')) ?: 'Add your current role & company') ?></div>
                                <div class="small text-secondary pv-meta"><?= esc($industry !== '' ? $industry : '') ?><?= ($industry !== '' && $department !== '') ? ' • ' : '' ?><?= esc($department !== '' ? $department : '') ?></div>
                            </div>
                            <div class="small text-secondary text-end">
                                <div class="pv-duration"><?= esc($empFrom !== '' ? $empFrom . ' – Present' : '') ?></div>
                                <div class="pv-exp"><?= esc($expYears !== '' ? $expYears . ' Years Exp' : '') ?></div>
                            </div>
                        </div>
                        <ul class="small text-secondary mt-2 mb-1 ps-3 d-none pv-bullets"></ul>
                        <div class="small text-secondary mt-1<?= $notice === '' ? ' d-none' : '' ?> pv-notice-wrap">Notice Period: <strong class="pv-notice"><?= esc($notice) ?></strong></div>
                    </div>

                    <div class="mb-4 d-none pv-projects-wrap">
                        <div class="resume-section-title">Projects &amp; Certifications</div>
                        <ul class="small text-secondary mb-0 ps-3 pv-projects"></ul>
                    </div>

                    <div class="mb-4">
                        <div class="resume-section-title">Education</div>
                        <div class="small fw-semibold pv-edu"><?= esc($education !== '' ? $education : 'Add your highest qualification') ?></div>
                    </div>

                    <div class="mb-4">
                        <div class="resume-section-title">Key Skills</div>
                        <div class="pv-skills">
                            <?php foreach ((array) ($profile['skills'] ?? []) as $sk): ?>
                                <?php if (trim((string) $sk) !== ''): ?>
                                    <span class="resume-skill-chip"><?= esc(trim((string) $sk)) ?></span>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="mb-3 d-none pv-awards-wrap">
                        <div class="resume-section-title">Awards &amp; Strengths</div>
                        <div class="small text-secondary pv-awards"></div>
                    </div>

                    <div class="row g-2 pt-2 border-top small text-secondary">
                        <div class="col-6<?= $langsStr === '' ? ' d-none' : '' ?> pv-langs-wrap"><strong>Languages:</strong> <span class="pv-langs"><?= esc($langsStr) ?></span></div>
                        <div class="col-6<?= $dob === '' ? ' d-none' : '' ?> pv-dob-wrap"><strong>DOB:</strong> <span class="pv-dob"><?= esc($dob) ?></span></div>
                    </div>
                </div>

                <!-- Executive Two-Column Sidebar Layout -->
                <div id="sidebarLayout" class="resume-sidebar-grid d-none">
                    <div class="resume-sidebar-left">
                        <?php if ($photoPath !== ''): ?>
                            <div class="text-center mb-3">
                                <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border border-2 border-light" style="width:92px;height:92px;object-fit:cover;">
                            </div>
                        <?php endif; ?>
                        <div class="mb-4">
                            <div class="resume-section-title">Contact</div>
                            <div class="small d-grid gap-2" style="word-break:break-word;">
                                <?php if ($email !== ''): ?><div><i class="bi bi-envelope me-1"></i><?= esc($email) ?></div><?php endif; ?>
                                <div class="pv-phone-wrap<?= $phone === '' ? ' d-none' : '' ?>"><i class="bi bi-telephone me-1"></i><span class="pv-phone"><?= esc($phone) ?></span></div>
                                <div class="pv-city-wrap<?= $cityName === '' ? ' d-none' : '' ?>"><i class="bi bi-geo-alt me-1"></i><span class="pv-city"><?= esc($cityName) ?></span></div>
                                <div class="pv-link-wrap d-none"><i class="bi bi-link-45deg me-1"></i><span class="pv-link"></span></div>
                            </div>
                        </div>
                        <div class="mb-4">
                            <div class="resume-section-title">Key Skills</div>
                            <div class="pv-skills">
                                <?php foreach ((array) ($profile['skills'] ?? []) as $sk): ?>
                                    <?php if (trim((string) $sk) !== ''): ?>
                                        <span class="resume-skill-chip"><?= esc(trim((string) $sk)) ?></span>
                                    <?php endif; ?>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mb-4<?= $langsStr === '' ? ' d-none' : '' ?> pv-langs-wrap">
                            <div class="resume-section-title">Languages</div>
                            <div class="small pv-langs"><?= esc($langsStr) ?></div>
                        </div>
                        <div class="mb-3<?= $dob === '' ? ' d-none' : '' ?> pv-dob-wrap">
                            <div class="resume-section-title">Personal</div>
                            <div class="small">DOB: <span class="pv-dob"><?= esc($dob) ?></span></div>
                        </div>
                    </div>
                    <div class="resume-sidebar-right">
                        <h2 class="h3 fw-bold mb-1 pv-name"><?= esc($name !== '' ? $name : 'Your Name') ?></h2>
                        <div class="fw-semibold resume-accent-text mb-4 small pv-headline"><?= esc($title !== '' ? $title . ($expYears > 0 ? ' | ' . $expYears . ' Years Exp' : '') : 'Your Professional Headline') ?></div>

                        <div class="mb-4">
                            <div class="resume-section-title">Professional Summary</div>
                            <p class="small mb-0 text-secondary pv-about"><?= esc($about !== '' ? $about : 'Click "AI Generate & Auto-Fill" to create a strong ATS-friendly summary.') ?></p>
                        </div>
                        <div class="mb-4">
                            <div class="resume-section-title">Work Experience</div>
                            <div class="fw-bold small pv-role-company"><?= esc(trim($title . ($company !== '' ? ' at ' . $company : '')) ?: 'Add your current role & company') ?></div>
                            <div class="small text-secondary mb-1">
                                <span class="pv-meta"><?= esc($industry !== '' ? $industry : '') ?><?= ($industry !== '' && $department !== '') ? ' • ' : '' ?><?= esc($department !== '' ? $department : '') ?></span>
                                <span class="pv-duration"><?= esc($empFrom !== '' ? ' | ' . $empFrom . ' – Present' : '') ?></span>
                                <span class="pv-exp"><?= esc($expYears !== '' ? ' (' . $expYears . ' Yrs)' : '') ?></span>
                            </div>
                            <ul class="small text-secondary mt-2 mb-1 ps-3 d-none pv-bullets"></ul>
                            <div class="small text-secondary mt-1<?= $notice === '' ? ' d-none' : '' ?> pv-notice-wrap">Notice Period: <strong class="pv-notice"><?= esc($notice) ?></strong></div>
                        </div>
                        <div class="mb-4 d-none pv-projects-wrap">
                            <div class="resume-section-title">Projects &amp; Certifications</div>
                            <ul class="small text-secondary mb-0 ps-3 pv-projects"></ul>
                        </div>
                        <div class="mb-4">
                            <div class="resume-section-title">Education</div>
                            <div class="small fw-semibold pv-edu"><?= esc($education !== '' ? $education : 'Add your highest qualification') ?></div>
                        </div>
                        <div class="d-none pv-awards-wrap">
                            <div class="resume-section-title">Awards &amp; Strengths</div>
                            <div class="small text-secondary pv-awards"></div>
                        </div>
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
        let csrfName = '<?= csrf_token() ?>';
        let csrfHash = '<?= csrf_hash() ?>';

        const sheet = document.getElementById('resumeSheet');
        const stdLayout = document.getElementById('standardLayout');
        const sideLayout = document.getElementById('sidebarLayout');

        const setAllText = (sel, text) => document.querySelectorAll(sel).forEach(el => { el.textContent = text; });
        const toggleAll = (sel, hide) => document.querySelectorAll(sel).forEach(el => el.classList.toggle('d-none', hide));

        // Template switch (supports all 10 templates)
        const allTpls = ['tpl-modern', 'tpl-classic', 'tpl-accent', 'tpl-sidebar', 'tpl-bold', 'tpl-timeline', 'tpl-card', 'tpl-serif', 'tpl-sidebar-light', 'tpl-split-dark'];
        const applyTemplate = (tpl) => {
            sheet.classList.remove(...allTpls);
            sheet.classList.add(tpl);
            const isSidebar = tpl === 'tpl-sidebar' || tpl === 'tpl-sidebar-light';
            stdLayout.classList.toggle('d-none', isSidebar);
            sideLayout.classList.toggle('d-none', !isSidebar);
            const sel = document.getElementById('tplSwitch');
            if (sel) sel.value = tpl;
            document.querySelectorAll('.tpl-chip').forEach(ch => ch.classList.toggle('active', ch.dataset.tpl === tpl));
        };
        document.getElementById('tplSwitch')?.addEventListener('change', function () {
            applyTemplate(this.value);
        });
        document.querySelectorAll('.tpl-chip').forEach(ch => {
            ch.addEventListener('click', () => applyTemplate(ch.dataset.tpl));
        });

        // Density switch
        document.getElementById('densitySwitch')?.addEventListener('change', function () {
            document.documentElement.style.setProperty('--rb-font-scale', this.value);
        });

        // Color swatches
        document.querySelectorAll('.color-swatch').forEach(sw => {
            sw.addEventListener('click', () => {
                document.querySelectorAll('.color-swatch').forEach(x => x.classList.remove('active'));
                sw.classList.add('active');
                document.documentElement.style.setProperty('--rb-accent', sw.dataset.color);
                document.documentElement.style.setProperty('--rb-accent-soft', sw.dataset.soft);
            });
        });

        // ATS Score & Checklist
        const computeScore = () => {
            const checks = [
                { label: 'Name', ok: !!document.getElementById('rbName').value.trim(), w: 10 },
                { label: 'Phone', ok: !!document.getElementById('rbPhone').value.trim(), w: 10 },
                { label: 'Headline', ok: !!document.getElementById('rbHeadline').value.trim(), w: 10 },
                { label: 'Summary', ok: document.getElementById('rbAbout').value.trim().length > 20, w: 15 },
                { label: 'Experience', ok: !!(document.getElementById('rbTitle').value.trim() || document.getElementById('rbCompany').value.trim()), w: 15 },
                { label: 'Bullets', ok: !!document.getElementById('rbBullets').value.trim(), w: 15 },
                { label: 'Education', ok: !!document.getElementById('rbEdu').value.trim(), w: 10 },
                { label: 'Skills', ok: !!document.getElementById('rbSkills').value.trim(), w: 10 },
                { label: 'Languages', ok: !!document.getElementById('rbLangs').value.trim(), w: 5 },
            ];
            let score = checks.reduce((sum, c) => sum + (c.ok ? c.w : 0), 0);
            document.getElementById('atsBar').style.width = score + '%';
            document.getElementById('atsScore').textContent = score + '%';

            const cl = document.getElementById('atsChecklist');
            cl.innerHTML = checks.map(c =>
                `<span class="ats-check-item ${c.ok ? 'text-success' : 'text-muted'}"><i class="bi ${c.ok ? 'bi-check-circle-fill' : 'bi-circle'}"></i>${c.label}</span>`
            ).join('');
        };

        const renderBulletsAll = (text, sel, wrapSel = null) => {
            const lines = text.split('\n').map(l => l.replace(/^[•\-*]\s*/, '').trim()).filter(Boolean);
            document.querySelectorAll(sel).forEach(listEl => {
                listEl.innerHTML = '';
                lines.forEach(line => {
                    const li = document.createElement('li');
                    li.textContent = line;
                    listEl.appendChild(li);
                });
                if (!wrapSel) listEl.classList.toggle('d-none', lines.length === 0);
            });
            if (wrapSel) toggleAll(wrapSel, lines.length === 0);
        };

        const renderSkillsAll = (text) => {
            const arr = text.split(',').map(s => s.trim()).filter(Boolean);
            document.querySelectorAll('.pv-skills').forEach(box => {
                box.innerHTML = '';
                arr.forEach(sk => {
                    const span = document.createElement('span');
                    span.className = 'resume-skill-chip';
                    span.textContent = sk;
                    box.appendChild(span);
                });
            });
        };

        const bind = (id, sel, fallback = '') => {
            document.getElementById(id)?.addEventListener('input', function () {
                setAllText(sel, this.value.trim() || fallback);
                computeScore();
            });
        };

        bind('rbName', '.pv-name', 'Your Name');
        bind('rbHeadline', '.pv-headline', 'Your Professional Headline');
        bind('rbAbout', '.pv-about', 'Click "AI Generate & Auto-Fill" to create a strong ATS-friendly summary.');
        bind('rbEdu', '.pv-edu', 'Add your highest qualification');

        document.getElementById('rbPhone')?.addEventListener('input', function () {
            const v = this.value.trim();
            setAllText('.pv-phone', v);
            toggleAll('.pv-phone-wrap', !v);
            computeScore();
        });
        document.getElementById('rbLink')?.addEventListener('input', function () {
            const v = this.value.trim();
            setAllText('.pv-link', v);
            toggleAll('.pv-link-wrap', !v);
        });
        document.getElementById('rbCity')?.addEventListener('change', function () {
            const name = this.options[this.selectedIndex]?.dataset?.name || '';
            setAllText('.pv-city', name);
            toggleAll('.pv-city-wrap', !name);
        });
        document.getElementById('rbLangs')?.addEventListener('input', function () {
            const v = this.value.trim();
            setAllText('.pv-langs', v);
            toggleAll('.pv-langs-wrap', !v);
            computeScore();
        });
        document.getElementById('rbDob')?.addEventListener('input', function () {
            const v = this.value.trim();
            setAllText('.pv-dob', v);
            toggleAll('.pv-dob-wrap', !v);
        });
        document.getElementById('rbAwards')?.addEventListener('input', function () {
            const v = this.value.trim();
            setAllText('.pv-awards', v);
            toggleAll('.pv-awards-wrap', !v);
        });

        const updateExp = () => {
            const t = document.getElementById('rbTitle').value.trim();
            const c = document.getElementById('rbCompany').value.trim();
            const ind = document.getElementById('rbIndustry').value.trim();
            const dept = document.getElementById('rbDept').value.trim();
            const from = document.getElementById('rbFrom').value.trim();
            const exp = document.getElementById('rbExp').value.trim();
            const notice = document.getElementById('rbNotice').value.trim();

            setAllText('.pv-role-company', (t + (c ? ' at ' + c : '')).trim() || 'Add your current role & company');
            setAllText('.pv-meta', [ind, dept].filter(Boolean).join(' • '));
            setAllText('.pv-duration', from ? from + ' – Present' : '');
            setAllText('.pv-exp', exp ? exp + ' Years Exp' : '');
            setAllText('.pv-notice', notice);
            toggleAll('.pv-notice-wrap', !notice);
            computeScore();
        };
        ['rbTitle', 'rbCompany', 'rbIndustry', 'rbDept', 'rbFrom', 'rbExp', 'rbNotice'].forEach(id => {
            document.getElementById(id)?.addEventListener('input', updateExp);
        });

        document.getElementById('rbSkills')?.addEventListener('input', function () {
            renderSkillsAll(this.value);
            computeScore();
        });
        document.getElementById('rbBullets')?.addEventListener('input', function () {
            renderBulletsAll(this.value, '.pv-bullets');
            computeScore();
        });
        document.getElementById('rbProjects')?.addEventListener('input', function () {
            renderBulletsAll(this.value, '.pv-projects', '.pv-projects-wrap');
        });

        // Copy Plain-Text Resume
        document.getElementById('copyResumeBtn')?.addEventListener('click', async function () {
            const txt = [
                document.getElementById('rbName').value.trim(),
                document.getElementById('rbHeadline').value.trim(),
                'Phone: ' + document.getElementById('rbPhone').value.trim() + ' | Email: <?= esc($email) ?>',
                '',
                'SUMMARY',
                document.getElementById('rbAbout').value.trim(),
                '',
                'EXPERIENCE',
                document.getElementById('rbTitle').value.trim() + ' at ' + document.getElementById('rbCompany').value.trim(),
                document.getElementById('rbBullets').value.trim(),
                '',
                'EDUCATION',
                document.getElementById('rbEdu').value.trim(),
                '',
                'SKILLS',
                document.getElementById('rbSkills').value.trim(),
            ].filter(Boolean).join('\n');
            await navigator.clipboard.writeText(txt);
            this.innerHTML = '<i class="bi bi-check2 me-1"></i>Copied!';
            setTimeout(() => { this.innerHTML = '<i class="bi bi-clipboard me-1"></i>Copy Text'; }, 2000);
        });

        // JD Keyword Matcher
        const commonKeywords = ['PHP', 'MySQL', 'JavaScript', 'React', 'Node.js', 'Python', 'Java', 'SQL', 'HTML', 'CSS', 'Git', 'REST API', 'CodeIgniter', 'Laravel', 'Excel', 'CRM', 'Sales', 'Marketing', 'SEO', 'Communication', 'Leadership', 'Agile', 'Docker', 'AWS', 'Testing', 'Flutter', 'Dart', 'Telecalling', 'HR', 'Recruiting', 'Onboarding', 'Tally', 'Accounting'];
        document.getElementById('jdCheckBtn')?.addEventListener('click', () => {
            const jd = document.getElementById('jdInput').value.toLowerCase();
            if (!jd.trim()) return;
            const currentText = (document.getElementById('rbSkills').value + ' ' + document.getElementById('rbAbout').value + ' ' + document.getElementById('rbBullets').value).toLowerCase();
            const foundInJd = commonKeywords.filter(k => jd.includes(k.toLowerCase()));
            const matched = foundInJd.filter(k => currentText.includes(k.toLowerCase()));
            const missing = foundInJd.filter(k => !currentText.includes(k.toLowerCase()));
            const pct = foundInJd.length ? Math.round((matched.length / foundInJd.length) * 100) : 100;

            document.getElementById('jdScore').textContent = pct + '%';
            document.getElementById('jdMatched').innerHTML = matched.map(k => `<span class="badge rounded-pill text-bg-success">${k}</span>`).join('') || '<span class="small text-muted">None yet</span>';
            document.getElementById('jdMissing').innerHTML = missing.map(k => `<button type="button" class="btn btn-outline-danger btn-sm rounded-pill py-0 px-2 js-add-kw" data-kw="${k}">${k} +</button>`).join('') || '<span class="small text-success">All detected keywords matched!</span>';
            document.getElementById('jdResults').classList.remove('d-none');

            document.querySelectorAll('.js-add-kw').forEach(b => {
                b.addEventListener('click', () => {
                    const sk = document.getElementById('rbSkills');
                    const arr = sk.value.split(',').map(s => s.trim()).filter(Boolean);
                    if (!arr.includes(b.dataset.kw)) {
                        arr.push(b.dataset.kw);
                        sk.value = arr.join(', ');
                        renderSkillsAll(sk.value);
                        computeScore();
                    }
                    b.remove();
                });
            });
        });

        // AI Auto-Fill handler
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
                        setAllText('.pv-headline', data.headline);
                    }
                    if (data.summary) {
                        document.getElementById('rbAbout').value = data.summary;
                        setAllText('.pv-about', data.summary);
                    }
                    if (Array.isArray(data.bullets)) {
                        const txt = data.bullets.join('\n');
                        document.getElementById('rbBullets').value = txt;
                        renderBulletsAll(txt, '.pv-bullets');
                    }
                    if (Array.isArray(data.skills)) {
                        const sk = data.skills.join(', ');
                        document.getElementById('rbSkills').value = sk;
                        renderSkillsAll(sk);
                    }
                    if (Array.isArray(data.languages) && !document.getElementById('rbLangs').value.trim()) {
                        const lg = data.languages.join(', ');
                        document.getElementById('rbLangs').value = lg;
                        setAllText('.pv-langs', lg);
                        toggleAll('.pv-langs-wrap', false);
                    }
                    statusMsg.textContent = '✨ Resume auto-filled using ' + (data.source || 'AI') + '! Choose any template/color and Download PDF.';
                    statusMsg.classList.remove('d-none', 'text-danger');
                    statusMsg.classList.add('text-success');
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
