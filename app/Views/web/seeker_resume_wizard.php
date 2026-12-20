<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<style>
    .rb-shell {
        display: grid;
        grid-template-columns: 256px 1fr 310px;
        min-height: calc(100vh - 68px);
        background: linear-gradient(180deg, #F1F5F9 0%, #F8FAFC 100%);
    }
    .rb-sidebar {
        background: linear-gradient(180deg, #0A1836 0%, #0D2D5E 55%, #154080 100%);
        color: #CBD5E1;
        padding: 28px 20px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        box-shadow: 4px 0 24px rgba(10, 24, 54, 0.14);
    }
    .rb-step-item {
        display: flex;
        align-items: center;
        gap: 12px;
        padding: 10px 12px;
        color: rgba(226, 232, 240, 0.8);
        font-size: 0.9rem;
        font-weight: 500;
        cursor: pointer;
        border-radius: 12px;
        border: 1px solid transparent;
        transition: all .2s cubic-bezier(.22,1,.36,1);
    }
    .rb-step-item:hover {
        color: #fff;
        background: rgba(255,255,255,0.08);
        transform: translateX(2px);
    }
    .rb-step-item.active {
        color: #fff;
        font-weight: 700;
        background: rgba(255,255,255,0.14);
        border-color: rgba(255,255,255,0.22);
        box-shadow: 0 6px 18px rgba(0,0,0,0.18);
    }
    .rb-step-num {
        width: 26px;
        height: 26px;
        border-radius: 50%;
        border: 1.5px solid rgba(255,255,255,0.35);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 0.78rem;
        font-weight: 700;
        flex-shrink: 0;
        transition: all .2s ease;
    }
    .rb-step-item.active .rb-step-num {
        background: #fff;
        color: #0D2D5E;
        border-color: #fff;
        box-shadow: 0 0 0 4px rgba(255,255,255,0.18);
    }
    .rb-step-item.done .rb-step-num {
        background: #10B981;
        border-color: #10B981;
        color: #fff;
    }
    .rb-comp-card {
        background: rgba(255,255,255,0.08);
        border: 1px solid rgba(255,255,255,0.14);
        border-radius: 12px;
        padding: 12px 14px;
    }
    .rb-main {
        background: transparent;
        padding: 32px 38px;
    }
    .rb-step {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 18px;
        padding: 32px 36px;
        box-shadow: 0 12px 36px rgba(15, 23, 42, 0.06);
        animation: rbStepIn .28s cubic-bezier(.22,1,.36,1);
    }
    @keyframes rbStepIn {
        from { opacity: 0; transform: translateY(10px); }
        to { opacity: 1; transform: translateY(0); }
    }
    .rb-main .form-control,
    .rb-main .form-select {
        border: 1.5px solid #E2E8F0;
        border-radius: 10px;
        padding: 0.58rem 0.9rem;
        font-size: 0.92rem;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .rb-main .form-control:focus,
    .rb-main .form-select:focus {
        border-color: #275DF5;
        box-shadow: 0 0 0 4px rgba(39, 93, 245, 0.12);
    }
    .rb-main .form-label {
        color: #334155;
        letter-spacing: 0.01em;
    }
    .extra-exp-card, .extra-edu-card {
        background: #F8FAFC !important;
        border: 1.5px solid #E2E8F0 !important;
        border-radius: 14px !important;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .extra-exp-card:hover, .extra-edu-card:hover {
        border-color: #BFDBFE !important;
        box-shadow: 0 6px 16px rgba(39, 93, 245, 0.06);
    }
    .rb-preview-col {
        background: transparent;
        padding: 28px 22px 28px 4px;
    }
    .rb-preview-sticky {
        position: sticky;
        top: 84px;
    }
    .rb-mini-paper {
        background: #fff;
        border: 1px solid #CBD5E1;
        border-radius: 12px;
        box-shadow: 0 18px 42px rgba(13,45,94,0.12);
        padding: 16px;
        font-size: 0.63rem;
        line-height: 1.45;
        color: #1E293B;
        min-height: 360px;
        transition: transform .2s ease;
    }
    .rb-mini-paper:hover {
        transform: translateY(-2px);
    }
    .rb-mini-header {
        background: linear-gradient(135deg, #0D2D5E 0%, #275DF5 100%);
        color: #fff;
        margin: -16px -16px 12px -16px;
        padding: 14px 16px;
        border-radius: 11px 11px 0 0;
    }
    .rb-mini-sec {
        font-size: 0.58rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: #275DF5;
        border-bottom: 1.5px solid #E2E8F0;
        padding-bottom: 3px;
        margin-bottom: 5px;
        margin-top: 9px;
    }
    .rb-photo-box {
        width: 118px;
        height: 134px;
        border-radius: 14px;
        background: linear-gradient(135deg, #EEF2FF 0%, #E2E8F0 100%);
        border: 2px dashed #CBD5E1;
        overflow: hidden;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #64748B;
        transition: border-color .15s ease;
    }
    .rb-photo-box:hover { border-color: #275DF5; }
    .rb-photo-box img { width: 100%; height: 100%; object-fit: cover; }
    .rb-final-paper {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 14px;
        padding: 36px 40px;
        box-shadow: 0 18px 48px rgba(13,45,94,0.1);
    }
    .rb-stat-pill {
        background: linear-gradient(135deg, #ECFDF5 0%, #F0FDF4 100%);
        border: 1px solid #A7F3D0;
        color: #065F46;
        border-radius: 999px;
        padding: 6px 14px;
        font-size: 0.78rem;
        font-weight: 700;
    }
    .tpl-mini-opt {
        border: 2px solid #E2E8F0;
        border-radius: 10px;
        padding: 8px;
        text-align: center;
        font-size: 0.72rem;
        font-weight: 600;
        cursor: pointer;
        background: #fff;
    }
    .tpl-mini-opt.selected { border-color: #275DF5; background: #EEF2FF; color: #275DF5; }
    @media (max-width: 1100px) {
        .rb-shell { grid-template-columns: 215px 1fr; }
        .rb-preview-col { display: none; }
    }
    @media (max-width: 767.98px) {
        .rb-shell { grid-template-columns: 1fr; }
        .rb-sidebar { padding: 16px; }
        .rb-main { padding: 16px; }
        .rb-step { padding: 22px 18px; }
    }
    @media print {
        nav, footer, .rb-sidebar, .rb-preview-col, .no-print, .alert { display: none !important; }
        .rb-shell { display: block !important; background: #fff !important; }
        .rb-main { padding: 0 !important; }
        .rb-step { border: none !important; box-shadow: none !important; padding: 0 !important; animation: none !important; }
        .rb-final-paper { border: none !important; box-shadow: none !important; padding: 0 !important; }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
    $fullName   = trim((string) ($profile['name'] ?? ''));
    $nameParts  = preg_split('/\s+/', $fullName, 2);
    $firstName  = $nameParts[0] ?? '';
    $surName    = $nameParts[1] ?? '';
    $email      = (string) ($profile['email'] ?? '');
    $phone      = (string) ($profile['phone'] ?? '');
    $cityName   = (string) ($profile['city_name'] ?? '');
    $title      = (string) ($empRow->current_title ?? '');
    $company    = (string) ($empRow->current_company ?? '');
    $empFrom    = (string) ($empRow->employment_from ?? '');
    $expYears   = (string) ($profile['experience_years'] ?? '0');
    $notice     = (string) ($empRow->notice_period ?? '');
    $industry   = (string) ($empRow->industry ?? '');
    $department = (string) ($empRow->department ?? '');
    $education  = (string) ($profile['education'] ?? '');
    $skillsStr  = implode(', ', (array) ($profile['skills'] ?? []));
    $langsStr   = implode(', ', (array) ($profile['languages'] ?? []));
    $about      = (string) ($profile['about'] ?? '');
    $salary     = (string) ($profile['expected_salary'] ?? '');
    $photoPath  = (string) ($empRow->photo ?? '');
    $savedExpHistory = json_decode((string) ($empRow->experience_history_json ?? '[]'), true);
    if (! is_array($savedExpHistory)) { $savedExpHistory = []; }
    $savedEduHistory = json_decode((string) ($empRow->education_history_json ?? '[]'), true);
    if (! is_array($savedEduHistory)) { $savedEduHistory = []; }
    $savedCerts = json_decode((string) ($empRow->certificates_json ?? '[]'), true);
    if (! is_array($savedCerts)) { $savedCerts = []; }
?>
<div class="rb-shell">
    <!-- Left Dark Navy Sidebar -->
    <aside class="rb-sidebar no-print">
        <div>
            <div class="d-flex align-items-center gap-2 mb-4 pb-2 border-bottom border-secondary border-opacity-25">
                <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width:28px;height:28px;background:var(--jm-accent);">
                    <i class="bi bi-file-earmark-person-fill small"></i>
                </span>
                <span class="fw-bold text-white">Resume Builder</span>
            </div>

            <div class="d-grid gap-2" id="rbStepNav">
                <div class="rb-step-item active" data-go="1"><span class="rb-step-num">1</span><span>Heading</span></div>
                <div class="rb-step-item" data-go="2"><span class="rb-step-num">2</span><span>Work history</span></div>
                <div class="rb-step-item" data-go="3"><span class="rb-step-num">3</span><span>Education</span></div>
                <div class="rb-step-item" data-go="4"><span class="rb-step-num">4</span><span>Skills</span></div>
                <div class="rb-step-item" data-go="5"><span class="rb-step-num">5</span><span>Summary</span></div>
                <div class="rb-step-item" data-go="6"><span class="rb-step-num">6</span><span>Finalize</span></div>
            </div>
        </div>

        <div class="mt-4">
            <div class="rb-comp-card mb-3">
                <div class="small text-white fw-semibold mb-1">Resume Completeness</div>
                <div class="d-flex align-items-center gap-2">
                    <div class="progress flex-grow-1" style="height:6px;background:rgba(255,255,255,0.2);">
                        <div id="rbCompBar" class="progress-bar bg-success" style="width:0%"></div>
                    </div>
                    <span id="rbCompPct" class="small text-white fw-bold">0%</span>
                </div>
            </div>
            <div class="d-grid gap-1 small">
                <a href="/terms" class="text-info text-decoration-none">Terms &amp; Conditions</a>
                <a href="/privacy" class="text-info text-decoration-none">Privacy Policy</a>
                <a href="/contact" class="text-info text-decoration-none">Contact Us</a>
            </div>
        </div>
    </aside>

    <!-- Middle Main Form Area -->
    <main class="rb-main">
        <div class="no-print mb-3 d-flex justify-content-between align-items-center">
            <a href="/seeker/dashboard" class="small text-decoration-none fw-semibold">&larr; Go Back</a>
            <a href="/seeker/resume-builder" class="small text-decoration-none"><i class="bi bi-stars me-1"></i>Full Studio</a>
        </div>

        <form method="post" action="/seeker/profile" id="rbWizardForm">
            <?= csrf_field() ?>
            <input type="hidden" name="name" id="rbFullName" value="<?= esc($fullName) ?>">
            <input type="hidden" name="expected_salary" value="<?= esc($salary) ?>">
            <input type="hidden" name="gender" value="<?= esc((string) ($profile['gender'] ?? '')) ?>">
            <input type="hidden" name="experience_history_json" id="expHistoryJson" value="<?= esc(json_encode($savedExpHistory)) ?>">
            <input type="hidden" name="education_history_json" id="eduHistoryJson" value="<?= esc(json_encode($savedEduHistory)) ?>">
            <input type="hidden" name="certificates_json" id="certsJson" value="<?= esc(json_encode($savedCerts)) ?>">

            <!-- STEP 1: HEADING (Exact ResumeBuilder.com layout) -->
            <div class="rb-step no-print" data-step="1">
                <h1 class="h3 fw-bold mb-1" style="color:#0D2D5E;">What's the best way for employers to contact you?</h1>
                <p class="text-secondary small mb-4">We suggest including an email and phone number.</p>
                <div class="small fw-semibold mb-3"><span class="text-danger">*</span> indicates a required field</div>

                <div class="row g-4 align-items-start">
                    <div class="col-auto text-center">
                        <div class="rb-photo-box mb-2" id="rbPhotoPreview">
                            <?php if ($photoPath !== ''): ?>
                                <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="Profile">
                            <?php else: ?>
                                <i class="bi bi-person-fill" style="font-size:4rem;"></i>
                            <?php endif; ?>
                        </div>
                        <a href="/seeker/dashboard" class="small fw-semibold text-decoration-underline">Upload Photo</a>
                    </div>
                    <div class="col">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">First Name</label>
                                <input type="text" id="rbFirst" class="form-control" value="<?= esc($firstName) ?>" placeholder="Saanvi">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Surname</label>
                                <input type="text" id="rbLast" class="form-control" value="<?= esc($surName) ?>" placeholder="Patel">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-bold">City</label>
                                <select name="city_id" id="rbCity" class="form-select">
                                    <option value="">Select City</option>
                                    <?php foreach ($cities as $c): ?>
                                        <option value="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" <?= (int) ($profile['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold">Country</label>
                                <input type="text" id="rbCountry" class="form-control" value="India">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold">Pin Code</label>
                                <input type="text" id="rbPin" class="form-control" placeholder="110034" maxlength="6">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Phone</label>
                                <input type="text" name="phone" id="rbPhone" class="form-control" value="<?= esc($phone) ?>" placeholder="+91 98765 43210">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold">Email <span class="text-danger">*</span></label>
                                <input type="email" id="rbEmail" class="form-control" value="<?= esc($email) ?>" placeholder="you@sample.in" readonly>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="d-flex justify-content-end mt-5">
                    <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-next">Next: Work history &rarr;</button>
                </div>
            </div>

            <!-- STEP 2: WORK HISTORY -->
            <div class="rb-step d-none no-print" data-step="2">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h3 fw-bold mb-1" style="color:#0D2D5E;">Tell us about your work history</h2>
                        <p class="small text-secondary mb-0">Start with your most recent job title and company.</p>
                    </div>
                    <button type="button" id="rbAiBtn" class="btn btn-accent btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-stars me-1"></i>AI Generate Bullets
                    </button>
                </div>
                <div id="rbAiMsg" class="small text-success fw-semibold mb-3 d-none"></div>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Job Title</label>
                        <input type="text" name="current_title" id="rbTitle" class="form-control" value="<?= esc($title) ?>" placeholder="e.g. Software Engineer">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Company Name</label>
                        <input type="text" name="current_company" id="rbCompany" class="form-control" value="<?= esc($company) ?>" placeholder="e.g. TCS">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Start Date</label>
                        <input type="month" name="employment_from" id="rbFrom" class="form-control" value="<?= esc($empFrom) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Experience (Years)</label>
                        <input type="number" step="0.5" min="0" name="experience_years" id="rbExp" class="form-control" value="<?= esc($expYears) ?>">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-bold">Notice Period</label>
                        <input type="text" name="notice_period" id="rbNotice" class="form-control" value="<?= esc($notice) ?>" placeholder="1 Month">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Industry</label>
                        <input type="text" name="industry" id="rbIndustry" class="form-control" value="<?= esc($industry) ?>" placeholder="IT Services">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Department</label>
                        <input type="text" name="department" id="rbDept" class="form-control" value="<?= esc($department) ?>" placeholder="Engineering">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold">Key Responsibilities / Achievements (1 per line)</label>
                        <textarea id="rbBullets" rows="4" class="form-control" placeholder="Click AI Generate Bullets or type your key achievements..."></textarea>
                    </div>
                </div>

                <!-- Previous Companies (+ Add More) -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold small" style="color:#0D2D5E;"><i class="bi bi-building me-1"></i>Previous Companies / Other Roles</div>
                        <button type="button" id="addMoreExpBtn" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i>Add More Company
                        </button>
                    </div>
                    <div id="extraExpList" class="d-grid gap-3"></div>
                </div>

                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">&larr; Back</button>
                    <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-next">Next: Education &rarr;</button>
                </div>
            </div>

            <!-- STEP 3: EDUCATION -->
            <div class="rb-step d-none no-print" data-step="3">
                <h2 class="h3 fw-bold mb-1" style="color:#0D2D5E;">Tell us about your education</h2>
                <p class="small text-secondary mb-4">Include your highest degree, diploma, or school qualification.</p>
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label small fw-bold">Highest Education / Degree</label>
                        <input type="text" name="education" id="rbEdu" class="form-control" value="<?= esc($education) ?>" placeholder="e.g. B.Tech in Computer Science">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold">Languages Known</label>
                        <input type="text" id="rbLangs" class="form-control" value="<?= esc($langsStr) ?>" placeholder="English, Hindi">
                    </div>
                </div>

                <!-- All Education Entries (+ Add More: 10th to Post Graduate) -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold small" style="color:#0D2D5E;"><i class="bi bi-mortarboard me-1"></i>All Education (High School to Degree)</div>
                        <button type="button" id="addMoreEduBtn" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i>Add More Education
                        </button>
                    </div>
                    <div id="extraEduList" class="d-grid gap-3"></div>
                </div>

                <!-- Certificates (+ Add More) -->
                <div class="mt-4 pt-3 border-top">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-bold small" style="color:#0D2D5E;"><i class="bi bi-patch-check me-1"></i>Certificates &amp; Courses</div>
                        <button type="button" id="addMoreCertBtn" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="bi bi-plus-circle me-1"></i>Add More Certificate
                        </button>
                    </div>
                    <div id="extraCertList" class="d-grid gap-3"></div>
                </div>

                <div class="d-flex justify-content-between mt-5">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">&larr; Back</button>
                    <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-next">Next: Skills &rarr;</button>
                </div>
            </div>

            <!-- STEP 4: SKILLS -->
            <div class="rb-step d-none no-print" data-step="4">
                <h2 class="h3 fw-bold mb-1" style="color:#0D2D5E;">What skills would you like to highlight?</h2>
                <p class="small text-secondary mb-4">Add comma-separated skills or click suggestions below.</p>
                <input type="text" name="skills" id="rbSkills" class="form-control mb-3" value="<?= esc($skillsStr) ?>" placeholder="PHP, MySQL, React, Sales, Excel">
                <div class="small text-muted mb-2">Suggestions:</div>
                <div class="d-flex flex-wrap gap-2 mb-4">
                    <?php foreach (['PHP', 'MySQL', 'React', 'Python', 'Java', 'Sales', 'Excel', 'Marketing', 'CRM', 'Communication', 'Leadership', 'Telecalling'] as $sk): ?>
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill js-add-sk" data-sk="<?= esc($sk) ?>"><?= esc($sk) ?> +</button>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex justify-content-between mt-5">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">&larr; Back</button>
                    <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-next">Next: Summary &rarr;</button>
                </div>
            </div>

            <!-- STEP 5: SUMMARY -->
            <div class="rb-step d-none no-print" data-step="5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h3 fw-bold mb-1" style="color:#0D2D5E;">Briefly tell us about your background</h2>
                        <p class="small text-secondary mb-0">Write 2–3 sentences or let AI write an ATS-friendly summary for you.</p>
                    </div>
                    <button type="button" id="rbAiSummaryBtn" class="btn btn-accent btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-stars me-1"></i>AI Write Summary
                    </button>
                </div>
                <textarea name="about" id="rbAbout" rows="5" class="form-control mb-4" placeholder="Motivated professional with strong skills in..."><?= esc($about) ?></textarea>
                <div class="d-flex justify-content-between mt-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">&larr; Back</button>
                    <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-next">Next: Finalize &rarr;</button>
                </div>
            </div>

            <!-- STEP 6: FINALIZE -->
            <div class="rb-step d-none" data-step="6">
                <div class="no-print mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h2 class="h4 fw-bold mb-0" style="color:#0D2D5E;">Your resume is ready!</h2>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 js-prev">&larr; Edit</button>
                        <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"><i class="bi bi-check2-circle me-1"></i>Save to Profile</button>
                        <button type="button" onclick="window.print()" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold"><i class="bi bi-file-earmark-pdf me-1"></i>Download PDF</button>
                    </div>
                </div>

                <div class="rb-final-paper">
                    <div class="border-bottom border-3 border-primary pb-3 mb-4 d-flex justify-content-between align-items-center gap-3">
                        <div>
                            <h2 class="h3 fw-bold mb-1 pv-full-name"><?= esc($fullName ?: 'Your Name') ?></h2>
                            <div class="small fw-semibold text-primary pv-title"><?= esc($title) ?></div>
                            <div class="small text-secondary pv-contact-line"></div>
                        </div>
                        <?php if ($photoPath !== ''): ?>
                            <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border" style="width:72px;height:72px;object-fit:cover;">
                        <?php endif; ?>
                    </div>
                    <div class="mb-3">
                        <div class="rb-mini-sec" style="font-size:.78rem;">Summary</div>
                        <p class="small text-secondary mb-0 pv-about"><?= esc($about) ?></p>
                    </div>
                    <div class="mb-3">
                        <div class="rb-mini-sec" style="font-size:.78rem;">Work History</div>
                        <div class="small fw-bold pv-role-co"></div>
                        <div class="small text-secondary pv-exp-meta"></div>
                        <ul class="small text-secondary ps-3 mt-1 mb-0 pv-bullets"></ul>
                        <div class="pv-extra-exp mt-2 d-grid gap-2"></div>
                    </div>
                    <div class="mb-3">
                        <div class="rb-mini-sec" style="font-size:.78rem;">Education</div>
                        <div class="small fw-semibold pv-edu"><?= esc($education) ?></div>
                        <div class="pv-extra-edu mt-1 d-grid gap-1"></div>
                    </div>
                    <div class="mb-3 d-none pv-certs-wrap">
                        <div class="rb-mini-sec" style="font-size:.78rem;">Certificates</div>
                        <div class="pv-certs d-grid gap-1"></div>
                    </div>
                    <div class="mb-2">
                        <div class="rb-mini-sec" style="font-size:.78rem;">Skills</div>
                        <div class="small text-secondary pv-skills"><?= esc($skillsStr) ?></div>
                    </div>
                    <div class="small text-secondary pv-langs"></div>
                </div>
            </div>
        </form>
    </main>

    <!-- Right Live Mini Preview Column -->
    <aside class="rb-preview-col no-print">
        <div class="rb-preview-sticky">
            <div class="text-center small fw-bold mb-2 text-dark">Live Resume Preview</div>
            <div class="rb-stat-pill text-center mb-3">
                <i class="bi bi-graph-up-arrow me-1"></i>30% Higher callback rate
            </div>
        <div class="rb-mini-paper">
            <div class="rb-mini-header">
                <div class="fw-bold fs-6 pv-full-name"><?= esc($fullName ?: 'Your Name') ?></div>
                <div class="opacity-75 pv-title"><?= esc($title ?: 'Job Title') ?></div>
                <div class="opacity-75 pv-contact-line" style="font-size:.56rem;"></div>
            </div>
            <div class="rb-mini-sec">Summary</div>
            <div class="text-secondary pv-about"><?= esc($about ?: 'Your professional summary will appear here...') ?></div>
            <div class="rb-mini-sec">Skills</div>
            <div class="text-secondary pv-skills"><?= esc($skillsStr ?: 'Add skills in Step 4') ?></div>
            <div class="rb-mini-sec">Work History</div>
            <div class="fw-bold pv-role-co"></div>
            <div class="text-secondary pv-exp-meta"></div>
            <ul class="ps-3 mb-0 pv-bullets"></ul>
            <div class="pv-extra-exp mt-1"></div>
            <div class="rb-mini-sec">Education</div>
            <div class="text-secondary pv-edu"><?= esc($education ?: 'Add education in Step 3') ?></div>
            <div class="pv-extra-edu mt-1"></div>
            <div class="d-none pv-certs-wrap">
                <div class="rb-mini-sec">Certificates</div>
                <div class="pv-certs"></div>
            </div>
        </div>
        <div class="text-center mt-3">
            <a href="/seeker/resume-builder" class="btn btn-outline-primary btn-sm rounded-pill w-100 fw-semibold">Switch Templates (10)</a>
        </div>
        </div>
    </aside>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        let step = 1;
        let csrfName = '<?= csrf_token() ?>';
        let csrfHash = '<?= csrf_hash() ?>';

        const extraExpList = document.getElementById('extraExpList');
        const extraEduList = document.getElementById('extraEduList');
        const extraCertList = document.getElementById('extraCertList');
        const escHtml = (s) => String(s || '').replace(/[&<>"']/g, m => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[m]));

        const addExpCard = (item = {}) => {
            const card = document.createElement('div');
            card.className = 'border rounded-3 p-3 bg-light extra-exp-card';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-primary">Previous Company / Role</span>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2 js-remove-card">Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm js-exp-title" placeholder="Job Title" value="${escHtml(item.title)}"></div>
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm js-exp-company" placeholder="Company Name" value="${escHtml(item.company)}"></div>
                    <div class="col-6"><input type="month" class="form-control form-control-sm js-exp-from" value="${escHtml(item.from)}"></div>
                    <div class="col-6"><input type="month" class="form-control form-control-sm js-exp-to" value="${escHtml(item.to)}"></div>
                    <div class="col-12"><textarea rows="2" class="form-control form-control-sm js-exp-role" placeholder="Role / Responsibilities">${escHtml(item.role)}</textarea></div>
                </div>`;
            card.querySelector('.js-remove-card').addEventListener('click', () => { card.remove(); sync(); });
            card.querySelectorAll('input, textarea').forEach(inp => inp.addEventListener('input', sync));
            extraExpList.appendChild(card);
        };

        const addEduCard = (item = {}) => {
            const lvl = item.level || '10th / High School';
            const opts = ['10th / High School', '12th / Intermediate', 'Diploma / ITI', 'Graduate / Bachelor\'s', 'Post Graduate / Master\'s', 'Certification / Other'];
            const card = document.createElement('div');
            card.className = 'border rounded-3 p-3 bg-light extra-edu-card';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-primary">Education Entry</span>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2 js-remove-card">Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <select class="form-select form-select-sm js-edu-level">
                            ${opts.map(o => `<option value="${escHtml(o)}" ${o === lvl ? 'selected' : ''}>${escHtml(o)}</option>`).join('')}
                        </select>
                    </div>
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm js-edu-school" placeholder="School / College / University" value="${escHtml(item.school)}"></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm js-edu-year" placeholder="Passing Year (e.g. 2020)" value="${escHtml(item.year)}"></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm js-edu-score" placeholder="% / CGPA (e.g. 82%)" value="${escHtml(item.score)}"></div>
                </div>`;
            card.querySelector('.js-remove-card').addEventListener('click', () => { card.remove(); sync(); });
            card.querySelectorAll('input, select').forEach(inp => {
                inp.addEventListener('input', sync);
                inp.addEventListener('change', sync);
            });
            extraEduList.appendChild(card);
        };

        const addCertCard = (item = {}) => {
            const card = document.createElement('div');
            card.className = 'border rounded-3 p-3 bg-light extra-cert-card';
            card.innerHTML = `
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="small fw-bold text-primary"><i class="bi bi-patch-check me-1"></i>Certificate</span>
                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill py-0 px-2 js-remove-card">Remove</button>
                </div>
                <div class="row g-2">
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm js-cert-name" placeholder="Certificate Name (e.g. AWS Cloud)" value="${escHtml(item.name)}"></div>
                    <div class="col-md-6"><input type="text" class="form-control form-control-sm js-cert-issuer" placeholder="Issuer (e.g. Coursera, Google)" value="${escHtml(item.issuer)}"></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm js-cert-year" placeholder="Year (e.g. 2024)" value="${escHtml(item.year)}"></div>
                    <div class="col-6"><input type="text" class="form-control form-control-sm js-cert-url" placeholder="Credential ID / Link (optional)" value="${escHtml(item.url)}"></div>
                </div>`;
            card.querySelector('.js-remove-card').addEventListener('click', () => { card.remove(); sync(); });
            card.querySelectorAll('input').forEach(inp => inp.addEventListener('input', sync));
            extraCertList.appendChild(card);
        };

        document.getElementById('addMoreExpBtn')?.addEventListener('click', () => addExpCard());
        document.getElementById('addMoreEduBtn')?.addEventListener('click', () => addEduCard());
        document.getElementById('addMoreCertBtn')?.addEventListener('click', () => addCertCard());

        const setAll = (sel, val) => document.querySelectorAll(sel).forEach(el => { el.textContent = val; });

        const sync = () => {
            const first = document.getElementById('rbFirst').value.trim();
            const last = document.getElementById('rbLast').value.trim();
            const full = (first + ' ' + last).trim();
            document.getElementById('rbFullName').value = full;

            const citySel = document.getElementById('rbCity');
            const city = citySel?.options[citySel.selectedIndex]?.dataset?.name || '';
            const country = document.getElementById('rbCountry').value.trim();
            const pin = document.getElementById('rbPin').value.trim();
            const phone = document.getElementById('rbPhone').value.trim();
            const email = document.getElementById('rbEmail').value.trim();
            const title = document.getElementById('rbTitle').value.trim();
            const co = document.getElementById('rbCompany').value.trim();
            const from = document.getElementById('rbFrom').value.trim();
            const exp = document.getElementById('rbExp').value.trim();
            const notice = document.getElementById('rbNotice').value.trim();
            const edu = document.getElementById('rbEdu').value.trim();
            const skills = document.getElementById('rbSkills').value.trim();
            const langs = document.getElementById('rbLangs').value.trim();
            const about = document.getElementById('rbAbout').value.trim();
            const bullets = document.getElementById('rbBullets').value.trim();

            setAll('.pv-full-name', full || 'Your Name');
            setAll('.pv-title', title || 'Job Title');
            setAll('.pv-contact-line', [[city, country, pin].filter(Boolean).join(', '), phone, email].filter(Boolean).join(' • '));
            setAll('.pv-about', about || 'Your professional summary will appear here...');
            setAll('.pv-role-co', (title + (co ? ' — ' + co : '')).trim());
            setAll('.pv-exp-meta', [from ? from + ' – Present' : '', exp ? exp + ' yrs' : '', notice ? 'Notice: ' + notice : ''].filter(Boolean).join(' • '));
            setAll('.pv-edu', edu || 'Add education in Step 3');
            setAll('.pv-skills', skills || 'Add skills in Step 4');
            setAll('.pv-langs', langs ? 'Languages: ' + langs : '');

            document.querySelectorAll('.pv-bullets').forEach(ul => {
                ul.innerHTML = '';
                bullets.split('\n').map(l => l.replace(/^[•\-*]\s*/, '').trim()).filter(Boolean).forEach(line => {
                    const li = document.createElement('li');
                    li.textContent = line;
                    ul.appendChild(li);
                });
            });

            // Serialize & render extra Experience entries
            const expItems = Array.from(document.querySelectorAll('.extra-exp-card')).map(c => ({
                title: c.querySelector('.js-exp-title').value.trim(),
                company: c.querySelector('.js-exp-company').value.trim(),
                from: c.querySelector('.js-exp-from').value.trim(),
                to: c.querySelector('.js-exp-to').value.trim(),
                role: c.querySelector('.js-exp-role').value.trim(),
            })).filter(x => x.title || x.company || x.role);
            document.getElementById('expHistoryJson').value = JSON.stringify(expItems);
            document.querySelectorAll('.pv-extra-exp').forEach(box => {
                box.innerHTML = expItems.map(x => `
                    <div class="pt-1 border-top">
                        <div class="fw-bold small">${escHtml(x.title)}${x.company ? ' — ' + escHtml(x.company) : ''}</div>
                        <div class="text-muted" style="font-size:.75rem;">${escHtml([x.from, x.to].filter(Boolean).join(' – '))}</div>
                        ${x.role ? `<div class="text-secondary small">${escHtml(x.role)}</div>` : ''}
                    </div>`).join('');
            });

            // Serialize & render extra Education entries
            const eduItems = Array.from(document.querySelectorAll('.extra-edu-card')).map(c => ({
                level: c.querySelector('.js-edu-level').value.trim(),
                school: c.querySelector('.js-edu-school').value.trim(),
                year: c.querySelector('.js-edu-year').value.trim(),
                score: c.querySelector('.js-edu-score').value.trim(),
            })).filter(x => x.level || x.school || x.year || x.score);
            document.getElementById('eduHistoryJson').value = JSON.stringify(eduItems);
            document.querySelectorAll('.pv-extra-edu').forEach(box => {
                box.innerHTML = eduItems.map(x => `
                    <div class="small text-secondary">
                        <strong class="text-dark">${escHtml(x.level)}</strong>${x.school ? ' — ' + escHtml(x.school) : ''}${x.year ? ' (' + escHtml(x.year) + ')' : ''}${x.score ? ' • ' + escHtml(x.score) : ''}
                    </div>`).join('');
            });

            // Serialize & render Certificates
            const certItems = Array.from(document.querySelectorAll('.extra-cert-card')).map(c => ({
                name: c.querySelector('.js-cert-name').value.trim(),
                issuer: c.querySelector('.js-cert-issuer').value.trim(),
                year: c.querySelector('.js-cert-year').value.trim(),
                url: c.querySelector('.js-cert-url').value.trim(),
            })).filter(x => x.name || x.issuer || x.year || x.url);
            document.getElementById('certsJson').value = JSON.stringify(certItems);
            document.querySelectorAll('.pv-certs-wrap').forEach(w => w.classList.toggle('d-none', certItems.length === 0));
            document.querySelectorAll('.pv-certs').forEach(box => {
                box.innerHTML = certItems.map(x => `
                    <div class="small text-secondary">
                        <strong class="text-dark">${escHtml(x.name)}</strong>${x.issuer ? ' — ' + escHtml(x.issuer) : ''}${x.year ? ' (' + escHtml(x.year) + ')' : ''}${x.url ? ' • <span class="text-primary">' + escHtml(x.url) + '</span>' : ''}
                    </div>`).join('');
            });

            // Completeness %
            let pct = 0;
            if (full) pct += 15;
            if (phone) pct += 15;
            if (email) pct += 10;
            if (city) pct += 10;
            if (title || co) pct += 15;
            if (edu) pct += 10;
            if (skills) pct += 15;
            if (about) pct += 10;
            document.getElementById('rbCompBar').style.width = pct + '%';
            document.getElementById('rbCompPct').textContent = pct + '%';
        };

        const goTo = (n) => {
            step = Math.max(1, Math.min(6, n));
            document.querySelectorAll('.rb-step').forEach(el => el.classList.toggle('d-none', Number(el.dataset.step) !== step));
            document.querySelectorAll('.rb-step-item').forEach(item => {
                const idx = Number(item.dataset.go);
                item.classList.toggle('active', idx === step);
                item.classList.toggle('done', idx < step);
            });
            // Load saved extra experience & education on open
        sync();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        document.querySelectorAll('.rb-step-item').forEach(el => el.addEventListener('click', () => goTo(Number(el.dataset.go))));
        document.querySelectorAll('.js-next').forEach(b => b.addEventListener('click', () => goTo(step + 1)));
        document.querySelectorAll('.js-prev').forEach(b => b.addEventListener('click', () => goTo(step - 1)));

        document.querySelectorAll('#rbWizardForm input, #rbWizardForm select, #rbWizardForm textarea').forEach(el => {
            el.addEventListener('input', sync);
            el.addEventListener('change', sync);
        });

        document.querySelectorAll('.js-add-sk').forEach(btn => {
            btn.addEventListener('click', () => {
                const el = document.getElementById('rbSkills');
                const arr = el.value.split(',').map(s => s.trim()).filter(Boolean);
                if (!arr.includes(btn.dataset.sk)) {
                    arr.push(btn.dataset.sk);
                    el.value = arr.join(', ');
                    // Load saved extra experience & education on open
        sync();
                }
            });
        });

        const callAi = async (btn) => {
            const orig = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>AI Working...';
            try {
                const citySel = document.getElementById('rbCity');
                const body = new URLSearchParams({
                    name: document.getElementById('rbFullName').value,
                    current_title: document.getElementById('rbTitle').value,
                    current_company: document.getElementById('rbCompany').value,
                    industry: document.getElementById('rbIndustry').value,
                    department: document.getElementById('rbDept').value,
                    education: document.getElementById('rbEdu').value,
                    experience_years: document.getElementById('rbExp').value,
                    notice_period: document.getElementById('rbNotice').value,
                    city_name: citySel?.options[citySel.selectedIndex]?.dataset?.name || '',
                    skills: document.getElementById('rbSkills').value,
                    [csrfName]: csrfHash,
                });
                const res = await fetch('/seeker/resume-builder/ai-generate', { method: 'POST', body });
                const data = await res.json();
                if (data.csrf_hash) csrfHash = data.csrf_hash;
                if (data.status) {
                    if (data.summary) document.getElementById('rbAbout').value = data.summary;
                    if (Array.isArray(data.bullets)) document.getElementById('rbBullets').value = data.bullets.join('\n');
                    if (Array.isArray(data.skills)) document.getElementById('rbSkills').value = data.skills.join(', ');
                    const msg = document.getElementById('rbAiMsg');
                    if (msg) {
                        msg.textContent = '✨ Generated by ' + (data.source || 'AI') + '!';
                        msg.classList.remove('d-none');
                    }
                    // Load saved extra experience & education on open
        sync();
                }
            } finally {
                btn.disabled = false;
                btn.innerHTML = orig;
            }
        };

        document.getElementById('rbAiBtn')?.addEventListener('click', function () { callAi(this); });
        document.getElementById('rbAiSummaryBtn')?.addEventListener('click', function () { callAi(this); });

        const initialExp = <?= json_encode($savedExpHistory) ?>;
        const initialEdu = <?= json_encode($savedEduHistory) ?>;
        const initialCerts = <?= json_encode($savedCerts) ?>;
        if (Array.isArray(initialExp)) initialExp.forEach(item => addExpCard(item));
        if (Array.isArray(initialEdu)) initialEdu.forEach(item => addEduCard(item));
        if (Array.isArray(initialCerts)) initialCerts.forEach(item => addCertCard(item));
        sync();
    })();
</script>
<?= $this->endSection() ?>
