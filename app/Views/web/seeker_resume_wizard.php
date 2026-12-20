<?= $this->extend('web/layout') ?>

<?= $this->section('head') ?>
<style>
    :root { --rw-accent: #275DF5; --rw-soft: #EEF2FF; }
    .step-pill {
        display: flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 999px;
        border: 1px solid #E2E8F0;
        background: #fff;
        color: #64748B;
        font-size: 0.82rem;
        font-weight: 600;
        cursor: pointer;
        transition: all .15s ease;
    }
    .step-pill.active { background: #275DF5; border-color: #275DF5; color: #fff; }
    .step-pill.done { background: #ECFDF5; border-color: #A7F3D0; color: #059669; }
    .choice-card {
        border: 2px solid #E2E8F0;
        border-radius: 14px;
        background: #fff;
        padding: 20px;
        text-align: center;
        cursor: pointer;
        transition: all .18s ease;
    }
    .choice-card:hover { border-color: #93C5FD; transform: translateY(-2px); box-shadow: 0 8px 20px rgba(39,93,245,0.08); }
    .choice-card.selected { border-color: #275DF5; background: #EEF2FF; }
    .tpl-preview-card {
        border: 2px solid #E2E8F0;
        border-radius: 12px;
        padding: 12px;
        background: #fff;
        cursor: pointer;
        transition: all .15s ease;
    }
    .tpl-preview-card:hover { border-color: #93C5FD; }
    .tpl-preview-card.selected { border-color: #275DF5; background: #EEF2FF; }
    .tpl-mini {
        height: 76px;
        border-radius: 6px;
        border: 1px solid #E2E8F0;
        background: #fff;
        overflow: hidden;
        margin-bottom: 8px;
        position: relative;
    }
    .rw-paper {
        background: #fff;
        border: 1px solid #E2E8F0;
        border-radius: 12px;
        padding: 34px 38px;
        box-shadow: 0 12px 32px rgba(18,18,36,0.08);
    }
    .rw-sec-title {
        font-size: 0.78rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        color: var(--rw-accent);
        border-bottom: 1.5px solid #E2E8F0;
        padding-bottom: 4px;
        margin-bottom: 8px;
    }
    .rw-skill {
        display: inline-block;
        background: var(--rw-soft);
        color: var(--rw-accent);
        border-radius: 999px;
        padding: 2px 10px;
        font-size: 0.76rem;
        font-weight: 600;
        margin: 0 5px 5px 0;
    }
    @media print {
        nav, footer, .no-print, .alert { display: none !important; }
        body { background: #fff !important; }
        .container { max-width: 100% !important; padding: 0 !important; margin: 0 !important; }
        .rw-paper { border: none !important; box-shadow: none !important; padding: 0 !important; }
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
    $expYears   = (float) ($profile['experience_years'] ?? 0);
    $notice     = (string) ($empRow->notice_period ?? '');
    $industry   = (string) ($empRow->industry ?? '');
    $department = (string) ($empRow->department ?? '');
    $education  = (string) ($profile['education'] ?? '');
    $skillsStr  = implode(', ', (array) ($profile['skills'] ?? []));
    $langsStr   = implode(', ', (array) ($profile['languages'] ?? []));
    $about      = (string) ($profile['about'] ?? '');
    $salary     = (string) ($profile['expected_salary'] ?? '');
    $photoPath  = (string) ($empRow->photo ?? '');
?>
<div class="container py-4">
    <!-- Top Bar -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
        <div>
            <a href="/seeker/dashboard" class="small text-decoration-none">&larr; Back to Dashboard</a>
            <h1 class="h4 fw-bold mt-1 mb-0">Step-by-Step AI Resume Builder</h1>
        </div>
        <a href="/seeker/resume-builder" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
            <i class="bi bi-layout-sidebar-inset me-1"></i>Open Full Live Studio
        </a>
    </div>

    <!-- Step Progress Bar -->
    <div class="d-flex flex-wrap gap-2 mb-4 no-print" id="rwStepBar">
        <button type="button" class="step-pill active" data-go="1">1. Experience Level</button>
        <button type="button" class="step-pill" data-go="2">2. Template</button>
        <button type="button" class="step-pill" data-go="3">3. Personal Info</button>
        <button type="button" class="step-pill" data-go="4">4. Work &amp; AI</button>
        <button type="button" class="step-pill" data-go="5">5. Edu &amp; Skills</button>
        <button type="button" class="step-pill" data-go="6">6. Preview &amp; PDF</button>
    </div>

    <div class="progress mb-4 no-print" style="height:6px;">
        <div id="rwProgress" class="progress-bar bg-primary" style="width:16%"></div>
    </div>

    <form method="post" action="/seeker/profile" id="rwForm">
        <?= csrf_field() ?>

        <!-- STEP 1: Experience Level (ResumeBuilder.com style) -->
        <div class="rw-step portal-card bg-white p-4 p-md-5 no-print" data-step="1">
            <div class="text-center mb-4">
                <h2 class="h3 fw-bold mb-2">How much work experience do you have?</h2>
                <p class="text-secondary mb-0">We'll tailor your resume structure, headline, and AI suggestions accordingly.</p>
            </div>
            <div class="row g-3 justify-content-center mb-4" style="max-width:860px;margin:0 auto;">
                <?php
                    $levels = [
                        ['val' => '0', 'label' => 'No Experience', 'sub' => 'Student / Fresher', 'icon' => 'bi-mortarboard'],
                        ['val' => '2', 'label' => '1 – 3 Years', 'sub' => 'Early Career', 'icon' => 'bi-rocket-takeoff'],
                        ['val' => '4', 'label' => '3 – 5 Years', 'sub' => 'Mid-Level', 'icon' => 'bi-briefcase'],
                        ['val' => '7', 'label' => '5 – 10 Years', 'sub' => 'Senior Professional', 'icon' => 'bi-award'],
                        ['val' => '12', 'label' => '10+ Years', 'sub' => 'Lead / Executive', 'icon' => 'bi-trophy'],
                    ];
                ?>
                <?php foreach ($levels as $lv): ?>
                    <div class="col-6 col-md-4">
                        <div class="choice-card <?= ($expYears == (float)$lv['val'] || ($lv['val'] === '0' && $expYears <= 0)) ? 'selected' : '' ?>" data-exp="<?= esc($lv['val']) ?>">
                            <i class="bi <?= esc($lv['icon']) ?> fs-2 text-primary mb-2 d-block"></i>
                            <div class="fw-bold"><?= esc($lv['label']) ?></div>
                            <div class="small text-secondary"><?= esc($lv['sub']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="experience_years" id="rwExp" value="<?= esc((string) $expYears) ?>">
            <div class="text-center">
                <button type="button" class="btn btn-primary rounded-pill px-5 py-2 fw-semibold js-rw-next">Continue &rarr;</button>
            </div>
        </div>

        <!-- STEP 2: Choose Template (10 options) -->
        <div class="rw-step portal-card bg-white p-4 p-md-5 d-none no-print" data-step="2">
            <div class="text-center mb-4">
                <h2 class="h3 fw-bold mb-2">Choose your resume template</h2>
                <p class="text-secondary mb-0">Pick from 10 ATS-friendly designs. You can switch templates anytime.</p>
            </div>
            <div class="row g-3 mb-4">
                <?php
                    $tpls = [
                        ['id' => 'tpl-modern', 'name' => 'Modern Blue', 'bg' => 'border-bottom:4px solid #275DF5;'],
                        ['id' => 'tpl-sidebar', 'name' => 'Executive Sidebar', 'bg' => 'background:linear-gradient(90deg,#121224 34%,#fff 34%);'],
                        ['id' => 'tpl-accent', 'name' => 'Header Banner', 'bg' => 'background:linear-gradient(180deg,#EEF2FF 36%,#fff 36%);border-top:4px solid #275DF5;'],
                        ['id' => 'tpl-classic', 'name' => 'Classic Minimal', 'bg' => 'border-bottom:2px solid #1E293B;'],
                        ['id' => 'tpl-bold', 'name' => 'Bold Color Header', 'bg' => 'background:linear-gradient(180deg,#275DF5 36%,#fff 36%);'],
                        ['id' => 'tpl-timeline', 'name' => 'Career Timeline', 'bg' => 'border-left:4px solid #275DF5;'],
                        ['id' => 'tpl-card', 'name' => 'Card Blocks', 'bg' => 'background:#F8FAFC;border:2px dashed #CBD5E1;'],
                        ['id' => 'tpl-serif', 'name' => 'Academic Serif', 'bg' => 'border-bottom:3px double #1E293B;'],
                        ['id' => 'tpl-sidebar-light', 'name' => 'Soft Sidebar', 'bg' => 'background:linear-gradient(90deg,#EEF2FF 34%,#fff 34%);'],
                        ['id' => 'tpl-split-dark', 'name' => 'Dark Executive', 'bg' => 'background:linear-gradient(180deg,#121224 36%,#fff 36%);'],
                    ];
                ?>
                <?php foreach ($tpls as $idx => $t): ?>
                    <div class="col-6 col-md-4 col-lg-2">
                        <div class="tpl-preview-card <?= $idx === 0 ? 'selected' : '' ?>" data-tpl="<?= esc($t['id']) ?>">
                            <div class="tpl-mini" style="<?= esc($t['bg']) ?>"></div>
                            <div class="small fw-semibold text-center"><?= ($idx + 1) . '. ' . esc($t['name']) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-rw-prev">&larr; Back</button>
                <button type="button" class="btn btn-primary rounded-pill px-5 fw-semibold js-rw-next">Continue &rarr;</button>
            </div>
        </div>

        <!-- STEP 3: Personal Info & Contact -->
        <div class="rw-step portal-card bg-white p-4 p-md-5 d-none no-print" data-step="3">
            <h2 class="h4 fw-bold mb-1">Let's start with your contact details</h2>
            <p class="small text-secondary mb-4">Recruiters will use this information to reach you for interviews.</p>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Full Name*</label>
                    <input type="text" name="name" id="rwName" class="form-control" value="<?= esc($name) ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Phone Number*</label>
                    <input type="text" name="phone" id="rwPhone" class="form-control" value="<?= esc($phone) ?>" placeholder="9876543210">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">City</label>
                    <select name="city_id" id="rwCity" class="form-select">
                        <option value="">Select City</option>
                        <?php foreach ($cities as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" data-name="<?= esc($c['name']) ?>" <?= (int) ($profile['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Target Job Title / Headline</label>
                    <input type="text" name="current_title" id="rwTitle" class="form-control" value="<?= esc($title) ?>" placeholder="e.g. Software Engineer">
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-rw-prev">&larr; Back</button>
                <button type="button" class="btn btn-primary rounded-pill px-5 fw-semibold js-rw-next">Continue &rarr;</button>
            </div>
        </div>

        <!-- STEP 4: Work Experience & AI Generate -->
        <div class="rw-step portal-card bg-white p-4 p-md-5 d-none no-print" data-step="4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h4 fw-bold mb-1">Work Experience &amp; AI Summary</h2>
                    <p class="small text-secondary mb-0">Fill basics or click AI Generate to write professional summary &amp; achievements automatically.</p>
                </div>
                <button type="button" id="rwAiBtn" class="btn btn-accent rounded-pill px-4 fw-semibold">
                    <i class="bi bi-stars me-1"></i>AI Auto-Fill Summary &amp; Bullets
                </button>
            </div>
            <div id="rwAiMsg" class="small text-success fw-semibold mb-3 d-none"></div>
            <div class="row g-3 mb-3">
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Company Name</label>
                    <input type="text" name="current_company" id="rwCompany" class="form-control" value="<?= esc($company) ?>" placeholder="e.g. TCS">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Start Month</label>
                    <input type="month" name="employment_from" id="rwFrom" class="form-control" value="<?= esc($empFrom) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label small fw-semibold">Notice Period</label>
                    <input type="text" name="notice_period" id="rwNotice" class="form-control" value="<?= esc($notice) ?>" placeholder="e.g. 1 Month">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Industry</label>
                    <input type="text" name="industry" id="rwIndustry" class="form-control" value="<?= esc($industry) ?>" placeholder="e.g. IT Services">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Department</label>
                    <input type="text" name="department" id="rwDept" class="form-control" value="<?= esc($department) ?>" placeholder="e.g. Engineering">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Professional Summary</label>
                    <textarea name="about" id="rwAbout" rows="3" class="form-control" placeholder="Click AI Auto-Fill or write your summary..."><?= esc($about) ?></textarea>
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Key Achievements (1 bullet per line)</label>
                    <textarea id="rwBullets" rows="4" class="form-control" placeholder="Click AI Auto-Fill to generate bullet points..."></textarea>
                </div>
            </div>
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-rw-prev">&larr; Back</button>
                <button type="button" class="btn btn-primary rounded-pill px-5 fw-semibold js-rw-next">Continue &rarr;</button>
            </div>
        </div>

        <!-- STEP 5: Education & Skills -->
        <div class="rw-step portal-card bg-white p-4 p-md-5 d-none no-print" data-step="5">
            <h2 class="h4 fw-bold mb-1">Education &amp; Key Skills</h2>
            <p class="small text-secondary mb-4">Add your highest qualification and relevant skills for ATS matching.</p>
            <div class="row g-3 mb-4">
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Highest Education</label>
                    <input type="text" name="education" id="rwEdu" class="form-control" value="<?= esc($education) ?>" placeholder="e.g. B.Tech Computer Science">
                </div>
                <div class="col-md-6">
                    <label class="form-label small fw-semibold">Languages</label>
                    <input type="text" id="rwLangs" class="form-control" value="<?= esc($langsStr) ?>" placeholder="English, Hindi">
                </div>
                <div class="col-12">
                    <label class="form-label small fw-semibold">Skills (comma separated)</label>
                    <input type="text" name="skills" id="rwSkills" class="form-control" value="<?= esc($skillsStr) ?>" placeholder="PHP, MySQL, React, Sales, Excel">
                </div>
            </div>
            <input type="hidden" name="expected_salary" value="<?= esc($salary) ?>">
            <input type="hidden" name="gender" value="<?= esc((string) ($profile['gender'] ?? '')) ?>">
            <div class="d-flex justify-content-between">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-rw-prev">&larr; Back</button>
                <button type="button" class="btn btn-primary rounded-pill px-5 fw-semibold js-rw-next">Preview Resume &rarr;</button>
            </div>
        </div>

        <!-- STEP 6: Final Preview & Download PDF -->
        <div class="rw-step d-none" data-step="6">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3 no-print">
                <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-rw-prev">&larr; Back to Edit</button>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-outline-primary rounded-pill px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i>Save to Profile
                    </button>
                    <button type="button" onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="bi bi-file-earmark-pdf me-1"></i>Download / Print PDF
                    </button>
                </div>
            </div>

            <div class="rw-paper mx-auto" style="max-width:820px;">
                <div class="border-bottom border-primary border-3 pb-3 mb-4 d-flex justify-content-between align-items-center gap-3">
                    <div>
                        <h2 class="h3 fw-bold mb-1" id="pName"><?= esc($name ?: 'Your Name') ?></h2>
                        <div class="fw-semibold text-primary small mb-1" id="pTitle"><?= esc($title ?: 'Job Title') ?></div>
                        <div class="small text-secondary" id="pContact"><?= esc(implode(' • ', array_filter([$email, $phone, $cityName]))) ?></div>
                    </div>
                    <?php if ($photoPath !== ''): ?>
                        <img src="/<?= esc(ltrim($photoPath, '/')) ?>" alt="" class="rounded-circle border" style="width:74px;height:74px;object-fit:cover;">
                    <?php endif; ?>
                </div>
                <div class="mb-4">
                    <div class="rw-sec-title">Professional Summary</div>
                    <p class="small text-secondary mb-0" id="pAbout"><?= esc($about) ?></p>
                </div>
                <div class="mb-4">
                    <div class="rw-sec-title">Work Experience</div>
                    <div class="fw-bold small" id="pRoleCo"></div>
                    <div class="small text-secondary mb-1" id="pMeta"></div>
                    <ul class="small text-secondary ps-3 mb-0" id="pBullets"></ul>
                </div>
                <div class="mb-4">
                    <div class="rw-sec-title">Education</div>
                    <div class="small fw-semibold" id="pEdu"><?= esc($education) ?></div>
                </div>
                <div class="mb-3">
                    <div class="rw-sec-title">Key Skills</div>
                    <div id="pSkills"></div>
                </div>
                <div class="small text-secondary" id="pLangs"></div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        let step = 1;
        let csrfName = '<?= csrf_token() ?>';
        let csrfHash = '<?= csrf_hash() ?>';

        const renderPreview = () => {
            const name = document.getElementById('rwName').value.trim();
            const phone = document.getElementById('rwPhone').value.trim();
            const citySel = document.getElementById('rwCity');
            const city = citySel?.options[citySel.selectedIndex]?.dataset?.name || '';
            const title = document.getElementById('rwTitle').value.trim();
            const co = document.getElementById('rwCompany').value.trim();
            const from = document.getElementById('rwFrom').value.trim();
            const notice = document.getElementById('rwNotice').value.trim();
            const exp = document.getElementById('rwExp').value.trim();
            const ind = document.getElementById('rwIndustry').value.trim();
            const dept = document.getElementById('rwDept').value.trim();
            const about = document.getElementById('rwAbout').value.trim();
            const bullets = document.getElementById('rwBullets').value.trim();
            const edu = document.getElementById('rwEdu').value.trim();
            const skills = document.getElementById('rwSkills').value.trim();
            const langs = document.getElementById('rwLangs').value.trim();

            document.getElementById('pName').textContent = name || 'Your Name';
            document.getElementById('pTitle').textContent = title || 'Job Title';
            document.getElementById('pContact').textContent = ['<?= esc($email) ?>', phone, city].filter(Boolean).join(' • ');
            document.getElementById('pAbout').textContent = about || 'Add a summary in Step 4.';
            document.getElementById('pRoleCo').textContent = (title + (co ? ' at ' + co : '')).trim();
            document.getElementById('pMeta').textContent = [ind, dept, from ? from + ' – Present' : '', exp ? exp + ' Yrs' : '', notice ? 'Notice: ' + notice : ''].filter(Boolean).join(' • ');
            document.getElementById('pEdu').textContent = edu || 'Add your education in Step 5.';
            document.getElementById('pLangs').textContent = langs ? 'Languages: ' + langs : '';

            const bEl = document.getElementById('pBullets');
            bEl.innerHTML = '';
            bullets.split('\n').map(x => x.replace(/^[•\-*]\s*/, '').trim()).filter(Boolean).forEach(line => {
                const li = document.createElement('li');
                li.textContent = line;
                bEl.appendChild(li);
            });

            const sEl = document.getElementById('pSkills');
            sEl.innerHTML = '';
            skills.split(',').map(x => x.trim()).filter(Boolean).forEach(sk => {
                const sp = document.createElement('span');
                sp.className = 'rw-skill';
                sp.textContent = sk;
                sEl.appendChild(sp);
            });
        };

        const goTo = (n) => {
            step = Math.max(1, Math.min(6, n));
            document.querySelectorAll('.rw-step').forEach(el => el.classList.toggle('d-none', Number(el.dataset.step) !== step));
            document.querySelectorAll('.step-pill').forEach(p => {
                const idx = Number(p.dataset.go);
                p.classList.toggle('active', idx === step);
                p.classList.toggle('done', idx < step);
            });
            document.getElementById('rwProgress').style.width = Math.round((step / 6) * 100) + '%';
            if (step === 6) renderPreview();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        };

        document.querySelectorAll('.step-pill').forEach(p => p.addEventListener('click', () => goTo(Number(p.dataset.go))));
        document.querySelectorAll('.js-rw-next').forEach(b => b.addEventListener('click', () => goTo(step + 1)));
        document.querySelectorAll('.js-rw-prev').forEach(b => b.addEventListener('click', () => goTo(step - 1)));

        // Experience cards
        document.querySelectorAll('.choice-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.choice-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
                document.getElementById('rwExp').value = card.dataset.exp;
            });
        });

        // Template cards
        document.querySelectorAll('.tpl-preview-card').forEach(card => {
            card.addEventListener('click', () => {
                document.querySelectorAll('.tpl-preview-card').forEach(c => c.classList.remove('selected'));
                card.classList.add('selected');
            });
        });

        // AI Auto-Fill inside Step 4
        document.getElementById('rwAiBtn')?.addEventListener('click', async function () {
            const btn = this;
            const msg = document.getElementById('rwAiMsg');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Generating...';
            try {
                const citySel = document.getElementById('rwCity');
                const body = new URLSearchParams({
                    name: document.getElementById('rwName').value,
                    current_title: document.getElementById('rwTitle').value,
                    current_company: document.getElementById('rwCompany').value,
                    industry: document.getElementById('rwIndustry').value,
                    department: document.getElementById('rwDept').value,
                    education: document.getElementById('rwEdu').value,
                    experience_years: document.getElementById('rwExp').value,
                    notice_period: document.getElementById('rwNotice').value,
                    city_name: citySel?.options[citySel.selectedIndex]?.dataset?.name || '',
                    skills: document.getElementById('rwSkills').value,
                    [csrfName]: csrfHash,
                });
                const res = await fetch('/seeker/resume-builder/ai-generate', { method: 'POST', body });
                const data = await res.json();
                if (data.csrf_hash) csrfHash = data.csrf_hash;
                if (data.status) {
                    if (data.summary) document.getElementById('rwAbout').value = data.summary;
                    if (Array.isArray(data.bullets)) document.getElementById('rwBullets').value = data.bullets.join('\n');
                    if (Array.isArray(data.skills)) document.getElementById('rwSkills').value = data.skills.join(', ');
                    msg.textContent = '✨ Auto-filled with ' + (data.source || 'AI') + '!';
                    msg.classList.remove('d-none');
                }
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="bi bi-stars me-1"></i>AI Auto-Fill Summary & Bullets';
            }
        });
    })();
</script>
<?= $this->endSection() ?>
