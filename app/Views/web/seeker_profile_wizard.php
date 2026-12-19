<?= $this->extend('web/layout') ?>

<?= $this->section('content') ?>
<div class="container py-5">
    <div class="row g-4 justify-content-center">
        <!-- Left Vertical Stepper -->
        <div class="col-lg-3">
            <div class="portal-card bg-white p-4">
                <div class="d-grid gap-3" id="wizardStepper">
                    <div class="d-flex align-items-center gap-2 fw-semibold text-primary" data-step-ind="1">
                        <span class="badge rounded-circle bg-primary">1</span> Basic details
                    </div>
                    <div class="d-flex align-items-center gap-2 text-secondary" data-step-ind="2">
                        <span class="badge rounded-circle bg-secondary">2</span> Employment
                    </div>
                    <div class="d-flex align-items-center gap-2 text-secondary" data-step-ind="3">
                        <span class="badge rounded-circle bg-secondary">3</span> Education &amp; Skills
                    </div>
                    <div class="d-flex align-items-center gap-2 text-secondary" data-step-ind="4">
                        <span class="badge rounded-circle bg-secondary">4</span> Last step
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Step Form -->
        <div class="col-lg-7">
            <div class="portal-card bg-white p-4 p-md-5">
                <form method="post" action="/seeker/profile" id="seekerWizardForm">
                    <?= csrf_field() ?>

                    <!-- Step 1: Basic Details -->
                    <div class="wizard-step" data-step="1">
                        <h1 class="h4 fw-bold mb-1">Basic details</h1>
                        <p class="small text-secondary mb-4">Tell recruiters who you are and where you are located.</p>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Full Name*</label>
                            <input type="text" name="name" class="form-control rounded-3" value="<?= esc($profile['name'] ?? '') ?>" required>
                        </div>
                        <div class="row g-3 mb-3">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Mobile Number*</label>
                                <input type="text" name="phone" class="form-control rounded-3" value="<?= esc($profile['phone'] ?? '') ?>" placeholder="9876543210">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Gender</label>
                                <select name="gender" class="form-select rounded-3">
                                    <option value="">Select</option>
                                    <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $val => $lbl): ?>
                                        <option value="<?= esc($val) ?>" <?= ($profile['gender'] ?? '') === $val ? 'selected' : '' ?>><?= esc($lbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Current City*</label>
                            <select name="city_id" class="form-select rounded-3">
                                <option value="">Select City</option>
                                <?php foreach ($cities as $c): ?>
                                    <option value="<?= (int) $c['id'] ?>" <?= (int) ($profile['city_id'] ?? 0) === (int) $c['id'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold js-next">Save and continue</button>
                    </div>

                    <!-- Step 2: Employment -->
                    <?php
                        $empRow = model(\App\Models\SeekerProfileModel::class)
                            ->where('user_id', (int) session()->get('web_user_id'))
                            ->first();
                        $savedEmp      = $empRow->is_employed ?? 'yes';
                        $savedCurrency = $empRow->salary_currency ?? 'INR';
                        $savedNotice   = $empRow->notice_period ?? '15 Days or less';
                    ?>
                    <div class="wizard-step d-none" data-step="2">
                        <h2 class="h4 fw-bold mb-1">Employment details</h2>
                        <p class="small text-secondary mb-4">These details help recruiters identify your professional experience.</p>

                        <!-- Currently employed -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold d-block">Are you currently employed?<span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <input type="radio" class="btn-check" name="is_employed" id="empYes" value="yes" <?= $savedEmp !== 'no' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary rounded-pill px-4 py-1 small" for="empYes">Yes</label>
                                <input type="radio" class="btn-check" name="is_employed" id="empNo" value="no" <?= $savedEmp === 'no' ? 'checked' : '' ?>>
                                <label class="btn btn-outline-secondary rounded-pill px-4 py-1 small" for="empNo">No</label>
                            </div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label small fw-semibold">Total Work Experience (Years)<span class="text-danger">*</span></label>
                                <input type="number" min="0" max="50" step="0.5" name="experience_years" class="form-control rounded-pill px-3" value="<?= esc((string) ($profile['experience_years'] ?? '0')) ?>">
                            </div>
                        </div>

                        <!-- Company name & Current job title -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Company name<span class="text-danger">*</span></label>
                            <input type="text" name="current_company" class="form-control rounded-pill px-3" value="<?= esc($empRow->current_company ?? '') ?>" placeholder="Eg. Amazon">
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Current job title<span class="text-danger">*</span></label>
                            <input type="text" name="current_title" class="form-control rounded-pill px-3" value="<?= esc($empRow->current_title ?? '') ?>" placeholder="Eg. Software Engineer">
                        </div>

                        <!-- Duration -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Duration<span class="text-danger">*</span></label>
                            <div class="d-flex align-items-center gap-2">
                                <input type="month" name="employment_from" class="form-control rounded-pill px-3" value="<?= esc($empRow->employment_from ?? '') ?>" placeholder="MM/YYYY">
                                <span class="small fw-semibold text-dark px-1">To</span>
                                <input type="text" class="form-control rounded-pill px-3 bg-light text-dark" value="Present" readonly>
                            </div>
                        </div>

                        <!-- Annual salary -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Annual salary<span class="text-danger">*</span></label>
                            <div class="d-flex gap-2">
                                <select name="salary_currency" class="form-select rounded-pill text-center" style="max-width:85px;">
                                    <option value="INR" <?= $savedCurrency === 'INR' ? 'selected' : '' ?>>₹</option>
                                    <option value="USD" <?= $savedCurrency === 'USD' ? 'selected' : '' ?>>$</option>
                                </select>
                                <input type="number" min="0" name="expected_salary" class="form-control rounded-pill px-3" value="<?= esc((string) ($profile['expected_salary'] ?? '')) ?>" placeholder="Eg. 5,64,000">
                            </div>
                        </div>

                        <!-- Notice period -->
                        <div class="mb-4">
                            <label class="form-label small fw-semibold d-block">Notice period<span class="text-danger">*</span></label>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach (['15 Days or less', '1 Month', '2 Months', '3 Months', 'More than 3 Months'] as $i => $np): ?>
                                    <input type="radio" class="btn-check" name="notice_period" id="np<?= $i ?>" value="<?= esc($np) ?>" <?= $savedNotice === $np ? 'checked' : '' ?>>
                                    <label class="btn btn-outline-secondary rounded-pill px-3 py-1 small" for="np<?= $i ?>"><?= esc($np) ?></label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Industry & Department -->
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Industry<span class="text-danger">*</span></label>
                            <input type="text" name="industry" class="form-control rounded-pill px-3" value="<?= esc($empRow->industry ?? '') ?>" placeholder="Eg. IT Services & Consulting">
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Department</label>
                            <input type="text" name="department" id="departmentInput" class="form-control rounded-pill px-3 mb-2" value="<?= esc($empRow->department ?? '') ?>" placeholder="Select your department / area of expertise">
                            <div class="small text-muted mb-1">Suggestions:</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach (['Engineering - Software & QA', 'IT & Information Security', 'Sales & Business Development', 'Marketing', 'Customer Success'] as $dept): ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill js-pick-dept" data-val="<?= esc($dept) ?>"><?= esc($dept) ?></button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">Back</button>
                            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold js-next">Save and continue</button>
                        </div>
                    </div>

                    <!-- Step 3: Education & Skills -->
                    <div class="wizard-step d-none" data-step="3">
                        <h2 class="h4 fw-bold mb-1">Education &amp; Skills</h2>
                        <p class="small text-secondary mb-4">Highlight your highest qualification and key skills.</p>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Highest Education</label>
                            <input type="text" name="education" class="form-control rounded-3" value="<?= esc($profile['education'] ?? '') ?>" placeholder="e.g. B.Tech, Graduate, 12th">
                        </div>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">Key Skills (comma separated)</label>
                            <input type="text" name="skills" id="skillsInput" class="form-control rounded-pill px-3 mb-2" value="<?= esc(implode(', ', (array) ($profile['skills'] ?? []))) ?>" placeholder="e.g. Sales, Excel, PHP, Telecalling">
                            <div class="small text-muted mb-1">Suggestions:</div>
                            <div class="d-flex flex-wrap gap-2">
                                <?php foreach (['PHP', 'Python', 'React', 'Sales', 'Excel', 'Marketing', 'Telecalling', 'Java', 'Node.js', 'SQL'] as $sk): ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill js-add-skill" data-skill="<?= esc($sk) ?>"><?= esc($sk) ?> +</button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">Back</button>
                            <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold js-next">Save and continue</button>
                        </div>
                    </div>

                    <!-- Step 4: Last Step -->
                    <div class="wizard-step d-none" data-step="4">
                        <h2 class="h4 fw-bold mb-1">Last step — Profile Summary</h2>
                        <p class="small text-secondary mb-4">Add a short summary about yourself for recruiters.</p>
                        <div class="mb-4">
                            <label class="form-label small fw-semibold">About You</label>
                            <textarea name="about" rows="4" class="form-control rounded-3" placeholder="Briefly describe your experience and career goals..."><?= esc($profile['about'] ?? '') ?></textarea>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary rounded-pill px-4 js-prev">Back</button>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Complete &amp; Save Profile</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        let current = 1;
        const steps = document.querySelectorAll('.wizard-step');
        const inds = document.querySelectorAll('[data-step-ind]');

        function showStep(n) {
            current = n;
            steps.forEach(s => s.classList.toggle('d-none', Number(s.dataset.step) !== n));
            inds.forEach(i => {
                const idx = Number(i.dataset.stepInd);
                const badge = i.querySelector('.badge');
                if (idx <= n) {
                    i.classList.remove('text-secondary');
                    i.classList.add('text-primary', 'fw-semibold');
                    badge.classList.remove('bg-secondary');
                    badge.classList.add('bg-primary');
                } else {
                    i.classList.add('text-secondary');
                    i.classList.remove('text-primary', 'fw-semibold');
                    badge.classList.add('bg-secondary');
                    badge.classList.remove('bg-primary');
                }
            });
        }

        document.querySelectorAll('.js-next').forEach(b => b.addEventListener('click', () => showStep(Math.min(4, current + 1))));
        document.querySelectorAll('.js-prev').forEach(b => b.addEventListener('click', () => showStep(Math.max(1, current - 1))));

        const deptInput = document.getElementById('departmentInput');
        document.querySelectorAll('.js-pick-dept').forEach(btn => {
            btn.addEventListener('click', () => { if (deptInput) deptInput.value = btn.dataset.val; });
        });

        const skillsInput = document.getElementById('skillsInput');
        document.querySelectorAll('.js-add-skill').forEach(btn => {
            btn.addEventListener('click', () => {
                if (!skillsInput) return;
                const existing = skillsInput.value.split(',').map(s => s.trim()).filter(Boolean);
                if (!existing.includes(btn.dataset.skill)) {
                    existing.push(btn.dataset.skill);
                    skillsInput.value = existing.join(', ');
                }
            });
        });
    })();
</script>
<?= $this->endSection() ?>
