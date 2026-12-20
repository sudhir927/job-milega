<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($metaTitle ?? 'Job Milega - Find Your Dream Job') ?></title>
    <meta name="description" content="<?= esc($metaDescription ?? 'Discover jobs across India and build your career on Job Milega.') ?>">
    <?php if (! empty($canonicalUrl)): ?>
        <link rel="canonical" href="<?= esc($canonicalUrl) ?>">
    <?php endif; ?>
    <meta property="og:title" content="<?= esc($metaTitle ?? 'Job Milega') ?>">
    <meta property="og:description" content="<?= esc($metaDescription ?? 'Find jobs near you on Job Milega.') ?>">
    <meta property="og:type" content="website">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Sora:wght@600;700;800&display=swap" rel="stylesheet">
    <?= $this->renderSection('head') ?>
    <style>
        :root {
            --jm-primary: #3B5BFF;
            --jm-primary-dark: #2744D6;
            --jm-indigo: #7C3AED;
            --jm-accent: #FF6B4A;
            --jm-accent-dark: #E85434;
            --jm-bg: #F6F8FC;
            --jm-surface: #FFFFFF;
            --jm-soft-blue: #EEF2FF;
            --jm-border: #E5E9F2;
            --jm-text: #0F172A;
            --jm-muted: #475569;
        }
        html { scroll-behavior: smooth; }
        body {
            background-color: var(--jm-bg);
            color: var(--jm-text);
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            -webkit-font-smoothing: antialiased;
        }
        h1, h2, h3, h4, .navbar-brand, .display-5 {
            font-family: 'Sora', 'Inter', sans-serif;
            letter-spacing: -0.025em;
        }
        .jm-gradient-text {
            background: linear-gradient(135deg, #3B5BFF 0%, #7C3AED 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .btn-primary {
            background-color: var(--jm-primary);
            border-color: var(--jm-primary);
        }
        .btn-primary:hover, .btn-primary:focus {
            background-color: var(--jm-primary-dark);
            border-color: var(--jm-primary-dark);
        }
        .btn-outline-primary {
            color: var(--jm-primary);
            border-color: var(--jm-primary);
        }
        .btn-outline-primary:hover {
            background-color: var(--jm-primary);
            border-color: var(--jm-primary);
        }
        .btn-accent {
            background-color: var(--jm-accent);
            border-color: var(--jm-accent);
            color: #fff;
        }
        .btn-accent:hover {
            background-color: var(--jm-accent-dark);
            border-color: var(--jm-accent-dark);
            color: #fff;
        }
        .text-primary { color: var(--jm-primary) !important; }
        .bg-soft-blue { background-color: var(--jm-soft-blue); }
        .navbar-jm {
            background: rgba(255, 255, 255, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--jm-border);
        }
        .navbar-jm .nav-link {
            color: var(--jm-text);
            font-weight: 600;
            font-size: 0.95rem;
            padding: 0.5rem 0.9rem;
        }
        .navbar-jm .nav-link:hover { color: var(--jm-primary); }
        .mega-dropdown { position: relative; }
        .mega-menu {
            min-width: 540px;
            border: 1px solid var(--jm-border);
            border-radius: 1rem;
            box-shadow: 0 16px 40px rgba(18, 18, 36, 0.12);
            padding: 1.25rem;
        }
        @media (min-width: 992px) {
            .mega-dropdown:hover > .dropdown-menu { display: block; margin-top: 0; }
        }
        .mega-menu a {
            display: block;
            padding: 0.25rem 0;
            color: var(--jm-muted);
            text-decoration: none;
            font-size: 0.875rem;
        }
        .mega-menu a:hover { color: var(--jm-primary); }
        .job-card {
            background: var(--jm-surface);
            border: 1px solid var(--jm-border);
            border-radius: 1rem;
            transition: transform .22s cubic-bezier(.22,1,.36,1), box-shadow .22s ease, border-color .22s ease;
        }
        .job-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 14px 32px rgba(39, 93, 245, 0.12);
            border-color: var(--jm-primary);
        }
        .job-card .card-hover-info {
            opacity: 0;
            transform: translateY(4px);
            transition: opacity .2s ease, transform .2s ease;
        }
        .job-card:hover .card-hover-info {
            opacity: 1;
            transform: translateY(0);
        }
        .reveal-on-scroll {
            opacity: 0;
            transform: translateY(18px);
            transition: opacity .5s ease, transform .5s cubic-bezier(.22,1,.36,1);
        }
        .reveal-on-scroll.is-visible {
            opacity: 1;
            transform: translateY(0);
        }
        .floating-emojis {
            position: fixed;
            inset: 0;
            pointer-events: none;
            z-index: 0;
            overflow: hidden;
        }
        .floating-emojis span {
            position: absolute;
            bottom: -60px;
            font-size: 1.8rem;
            opacity: 0.14;
            animation: jmFloatUp linear infinite;
            user-select: none;
        }
        @keyframes jmFloatUp {
            0%   { transform: translateY(0) rotate(0deg); opacity: 0; }
            12%  { opacity: 0.16; }
            88%  { opacity: 0.14; }
            100% { transform: translateY(-115vh) rotate(360deg); opacity: 0; }
        }
        main, nav, footer { position: relative; z-index: 1; }
        @media print { .floating-emojis, .jm-chatbot-wrap { display: none !important; } }
        html, body { overflow-x: hidden; max-width: 100%; }
        @media (max-width: 991.98px) {
            .mega-menu {
                min-width: 100% !important;
                width: 100% !important;
                border-radius: 0.75rem;
                box-shadow: none;
                padding: 0.85rem;
            }
            .mega-menu .border-start {
                border-left: 0 !important;
                border-top: 1px solid var(--jm-border);
                padding-top: 0.65rem;
                margin-top: 0.5rem;
            }
            .navbar-jm .d-flex.align-items-center.gap-2 {
                margin-top: 0.75rem;
                padding-top: 0.75rem;
                border-top: 1px solid var(--jm-border);
                flex-wrap: wrap;
            }
        }
        @media (max-width: 767.98px) {
            .portal-search {
                border-radius: 1rem !important;
                padding: 0.75rem !important;
            }
            .portal-search .border-start-md {
                border-left: 0 !important;
                border-top: 1px solid var(--jm-border);
                padding-top: 0.35rem;
            }
            .display-5 { font-size: 1.9rem !important; line-height: 1.2 !important; }
            .lead { font-size: 0.98rem !important; }
            .portal-card { padding: 1rem !important; }
            .chip-pill { padding: 0.38rem 0.8rem; font-size: 0.82rem; }
            .container { padding-left: 14px; padding-right: 14px; }
        }
        @media (max-width: 575.98px) {
            .jm-chatbot-wrap { right: 14px; bottom: 14px; }
            .jm-chat-fab { width: 52px; height: 52px; font-size: 1.35rem; }
            .jm-chat-box {
                width: calc(100vw - 28px);
                height: 70vh;
                max-height: 440px;
            }
            .resume-sheet { padding: 18px 16px !important; }
            .resume-header { flex-direction: column; align-items: flex-start !important; }
        }
        .jm-chatbot-wrap {
            position: fixed;
            right: 22px;
            bottom: 22px;
            z-index: 1050;
        }
        .jm-chat-fab {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            background: linear-gradient(135deg, #275DF5 0%, #1A47C4 100%);
            color: #fff;
            border: none;
            box-shadow: 0 10px 28px rgba(39, 93, 245, 0.42);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            cursor: pointer;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .jm-chat-fab:hover {
            transform: scale(1.07);
            box-shadow: 0 14px 34px rgba(39, 93, 245, 0.5);
        }
        .jm-chat-box {
            width: 345px;
            max-width: calc(100vw - 32px);
            height: 460px;
            background: #fff;
            border: 1px solid #E2E8F0;
            border-radius: 18px;
            box-shadow: 0 20px 50px rgba(15, 23, 42, 0.22);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            margin-bottom: 12px;
            animation: jmChatPop .2s ease;
        }
        @keyframes jmChatPop {
            from { opacity: 0; transform: translateY(12px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .jm-chat-head {
            background: linear-gradient(135deg, #0D2D5E 0%, #275DF5 100%);
            color: #fff;
            padding: 14px 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .jm-chat-body {
            flex: 1;
            overflow-y: auto;
            padding: 14px;
            background: #F8FAFC;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .jm-msg {
            max-width: 85%;
            padding: 9px 13px;
            border-radius: 14px;
            font-size: 0.84rem;
            line-height: 1.45;
        }
        .jm-msg-bot {
            background: #fff;
            border: 1px solid #E2E8F0;
            color: #1E293B;
            align-self: flex-start;
            border-bottom-left-radius: 4px;
        }
        .jm-msg-user {
            background: #275DF5;
            color: #fff;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        .jm-chat-foot {
            border-top: 1px solid #E2E8F0;
            padding: 10px;
            background: #fff;
            display: flex;
            gap: 6px;
        }
        .portal-hero {
            background:
                radial-gradient(circle at 15% 20%, rgba(59, 91, 255, 0.12) 0%, transparent 45%),
                radial-gradient(circle at 85% 15%, rgba(124, 58, 237, 0.10) 0%, transparent 42%),
                radial-gradient(circle at 50% 100%, rgba(255, 107, 74, 0.08) 0%, transparent 50%),
                #FAFBFF;
            border-bottom: 1px solid var(--jm-border);
        }
        .portal-search {
            background: rgba(255, 255, 255, 0.96);
            border: 1.5px solid #DCE3F5;
            box-shadow: 0 20px 44px rgba(59, 91, 255, 0.10);
        }
        .portal-card {
            background: var(--jm-surface);
            border: 1px solid var(--jm-border);
            border-radius: 1rem;
        }
        .chip-pill {
            background: #fff;
            border: 1px solid var(--jm-border);
            color: var(--jm-text);
            border-radius: 999px;
            padding: 0.45rem 1rem;
            font-size: 0.875rem;
            font-weight: 500;
            text-decoration: none;
            transition: all .15s ease;
        }
        .chip-pill:hover {
            border-color: var(--jm-primary);
            color: var(--jm-primary);
            background: var(--jm-soft-blue);
        }
    </style>
</head>
<body class="d-flex flex-column min-vh-100">
<div class="floating-emojis" aria-hidden="true">
    <span style="left:4%;font-size:1.7rem;animation-duration:18s;animation-delay:0s;">💼</span>
    <span style="left:14%;font-size:1.5rem;animation-duration:23s;animation-delay:-5s;">🚀</span>
    <span style="left:26%;font-size:1.9rem;animation-duration:20s;animation-delay:-11s;">📄</span>
    <span style="left:38%;font-size:1.6rem;animation-duration:26s;animation-delay:-3s;">🎯</span>
    <span style="left:50%;font-size:1.8rem;animation-duration:21s;animation-delay:-8s;">✨</span>
    <span style="left:62%;font-size:1.6rem;animation-duration:24s;animation-delay:-14s;">🎓</span>
    <span style="left:74%;font-size:1.9rem;animation-duration:19s;animation-delay:-6s;">💻</span>
    <span style="left:86%;font-size:1.6rem;animation-duration:25s;animation-delay:-2s;">🏆</span>
    <span style="left:94%;font-size:1.5rem;animation-duration:22s;animation-delay:-10s;">📈</span>
</div>
<nav class="navbar navbar-expand-lg navbar-jm sticky-top">
    <div class="container py-1">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="/">
            <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white" style="width:34px;height:34px;background:var(--jm-primary);">
                <i class="bi bi-briefcase-fill fs-6"></i>
            </span>
            <span style="color:var(--jm-text);letter-spacing:-0.3px;">Job <span style="color:var(--jm-primary);">Milega</span></span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#webNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="webNav">
            <?php $webRole = session()->get('web_user_role'); ?>
            <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                <li class="nav-item dropdown mega-dropdown">
                    <a class="nav-link dropdown-toggle" href="/jobs" data-bs-toggle="dropdown">Jobs</a>
                    <div class="dropdown-menu mega-menu">
                        <div class="row g-3">
                            <div class="col-4">
                                <div class="fw-bold small mb-2">Popular categories</div>
                                <a href="/jobs?q=IT">IT jobs</a>
                                <a href="/jobs?q=Sales">Sales jobs</a>
                                <a href="/jobs?q=Marketing">Marketing jobs</a>
                                <a href="/jobs?q=HR">HR jobs</a>
                            </div>
                            <div class="col-4 border-start">
                                <div class="fw-bold small mb-2">Jobs in demand</div>
                                <a href="/jobs?q=Fresher">Fresher jobs</a>
                                <a href="/jobs?q=Remote">Remote jobs</a>
                                <a href="/jobs?q=Work+from+home">Work from home</a>
                                <a href="/jobs?q=Part+time">Part-time jobs</a>
                            </div>
                            <div class="col-4 border-start">
                                <div class="fw-bold small mb-2">Jobs by location</div>
                                <a href="/jobs-in-delhi">Jobs in Delhi</a>
                                <a href="/jobs-in-mumbai">Jobs in Mumbai</a>
                                <a href="/jobs-in-bangalore">Jobs in Bangalore</a>
                                <a href="/jobs-in-hyderabad">Jobs in Hyderabad</a>
                            </div>
                        </div>
                    </div>
                </li>
                <li class="nav-item dropdown mega-dropdown">
                    <a class="nav-link dropdown-toggle" href="/companies" data-bs-toggle="dropdown">Companies</a>
                    <div class="dropdown-menu mega-menu" style="min-width:380px;">
                        <div class="row g-3">
                            <div class="col-6">
                                <div class="fw-bold small mb-2">Explore categories</div>
                                <a href="/companies?q=IT">IT companies</a>
                                <a href="/companies?q=Startup">Startup</a>
                                <a href="/companies?q=MNC">MNC</a>
                            </div>
                            <div class="col-6 border-start">
                                <div class="fw-bold small mb-2">Collections</div>
                                <a href="/companies">Top companies</a>
                                <a href="/companies">Featured companies</a>
                                <a href="/jobs">Browse all jobs</a>
                            </div>
                        </div>
                    </div>
                </li>
                <?php if ($webRole !== 'job_seeker'): ?>
                    <li class="nav-item"><a class="nav-link" href="/pricing">For Employers</a></li>
                <?php endif; ?>
            </ul>
            <div class="d-flex align-items-center gap-2">
                <?php if (session()->get('web_user_id')): ?>
                    <a href="<?= $webRole === 'employer' ? '/employer/dashboard' : '/seeker/dashboard' ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-person-circle me-1"></i>Dashboard
                    </a>
                    <form method="post" action="/logout" class="m-0">
                        <?= csrf_field() ?>
                        <button class="btn btn-light btn-sm rounded-pill px-3 border">Logout</button>
                    </form>
                <?php else: ?>
                    <a href="/login" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">Login</a>
                    <a href="/login?role=employer" class="btn btn-accent btn-sm rounded-pill px-3 fw-semibold">Post a Job</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</nav>

<main class="flex-grow-1">
    <div class="container pt-3">
        <?php if (session()->getFlashdata('success')): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= esc(session()->getFlashdata('success')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if (session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= esc(session()->getFlashdata('error')) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
    </div>
    <?= $this->renderSection('content') ?>
</main>

<footer class="bg-white border-top py-5 mt-5">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-12 col-md-3">
                <a class="navbar-brand fw-bold d-flex align-items-center gap-2 mb-3 text-decoration-none" href="/">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white" style="width:34px;height:34px;background:var(--jm-primary);">
                        <i class="bi bi-briefcase-fill fs-6"></i>
                    </span>
                    <span style="color:var(--jm-text);letter-spacing:-0.3px;">Job <span style="color:var(--jm-primary);">Milega</span></span>
                </a>
                <div class="small fw-semibold mb-2">Connect with us</div>
                <div class="d-flex gap-3 text-secondary fs-5">
                    <a href="#" class="text-secondary"><i class="bi bi-facebook"></i></a>
                    <a href="#" class="text-secondary"><i class="bi bi-instagram"></i></a>
                    <a href="#" class="text-secondary"><i class="bi bi-twitter-x"></i></a>
                    <a href="#" class="text-secondary"><i class="bi bi-linkedin"></i></a>
                </div>
            </div>
            <div class="col-4 col-md-2 small d-grid gap-2">
                <a href="/about" class="text-secondary text-decoration-none">About us</a>
                <a href="/jobs" class="text-secondary text-decoration-none">Browse jobs</a>
                <a href="/login?role=employer" class="text-secondary text-decoration-none">Employer home</a>
                <a href="/companies" class="text-secondary text-decoration-none">Companies</a>
            </div>
            <div class="col-4 col-md-2 small d-grid gap-2">
                <a href="/contact" class="text-secondary text-decoration-none">Help center</a>
                <a href="/interviews" class="text-secondary text-decoration-none">Interview prep</a>
                <a href="/pricing" class="text-secondary text-decoration-none">Hiring plans</a>
                <a href="/sitemap.xml" class="text-secondary text-decoration-none">Sitemap</a>
            </div>
            <div class="col-4 col-md-2 small d-grid gap-2">
                <a href="/privacy" class="text-secondary text-decoration-none">Privacy policy</a>
                <a href="/terms" class="text-secondary text-decoration-none">Terms &amp; conditions</a>
                <a href="/contact" class="text-secondary text-decoration-none">Report issue</a>
            </div>
            <div class="col-12 col-md-3">
                <div class="portal-card p-3 bg-light">
                    <div class="fw-bold small mb-1">Apply on the go</div>
                    <div class="text-secondary mb-2" style="font-size:.78rem;">Get real-time job updates on our App</div>
                    <div class="d-flex gap-2">
                        <a href="#" class="btn btn-dark btn-sm rounded-3 px-2 py-1 d-flex align-items-center gap-1" style="font-size:.75rem;">
                            <i class="bi bi-google-play"></i> Google Play
                        </a>
                        <a href="#" class="btn btn-dark btn-sm rounded-3 px-2 py-1 d-flex align-items-center gap-1" style="font-size:.75rem;">
                            <i class="bi bi-apple"></i> App Store
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <hr class="my-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center small text-secondary">
            <div>All trademarks are the property of their respective owners.</div>
            <div>All rights reserved &copy; <?= date('Y') ?> Job Milega.</div>
        </div>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<!-- Job Milega Automatic AI Chatbot Widget -->
<div class="jm-chatbot-wrap no-print" id="jmChatbot">
    <div class="jm-chat-box d-none" id="jmChatBox">
        <div class="jm-chat-head">
            <div class="d-flex align-items-center gap-2">
                <span class="rounded-circle bg-white text-primary d-inline-flex align-items-center justify-content-center" style="width:32px;height:32px;">
                    <i class="bi bi-robot"></i>
                </span>
                <div>
                    <div class="fw-bold small lh-1">Job Milega AI</div>
                    <div style="font-size:.7rem;opacity:.85;"><span class="d-inline-block rounded-circle bg-success me-1" style="width:7px;height:7px;"></span>Online Assistant</div>
                </div>
            </div>
            <button type="button" class="btn-close btn-close-white btn-sm" id="jmChatClose" aria-label="Close"></button>
        </div>
        <div class="jm-chat-body" id="jmChatBody">
            <div class="jm-msg jm-msg-bot">
                Hi! 👋 I'm <strong>Job Milega AI</strong>. Ask me about jobs, companies, AI resume building, Pro plans, or interviews!
                <div class="d-flex flex-wrap gap-1 mt-2">
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 js-chat-q" data-q="Find IT jobs">Find Jobs</button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 js-chat-q" data-q="How to build my resume?">AI Resume</button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 js-chat-q" data-q="Show Pro plans">Pro Plans</button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 js-chat-q" data-q="Interview prep">Interviews</button>
                    <button type="button" class="btn btn-outline-primary btn-sm rounded-pill py-0 px-2 js-chat-q" data-q="Post a job as employer">Hire Talent</button>
                </div>
            </div>
        </div>
        <form class="jm-chat-foot" id="jmChatForm">
            <input type="text" class="form-control form-control-sm rounded-pill px-3" id="jmChatInput" placeholder="Ask anything..." autocomplete="off">
            <button type="submit" class="btn btn-primary btn-sm rounded-circle flex-shrink-0" style="width:34px;height:34px;">
                <i class="bi bi-send-fill"></i>
            </button>
        </form>
    </div>
    <button type="button" class="jm-chat-fab ms-auto" id="jmChatFab" title="Chat with Job Milega AI">
        <i class="bi bi-chat-dots-fill"></i>
    </button>
</div>
<script>
    (function () {
        const fab = document.getElementById('jmChatFab');
        const box = document.getElementById('jmChatBox');
        const closeBtn = document.getElementById('jmChatClose');
        const form = document.getElementById('jmChatForm');
        const input = document.getElementById('jmChatInput');
        const body = document.getElementById('jmChatBody');
        let csrfName = '<?= csrf_token() ?>';
        let csrfHash = '<?= csrf_hash() ?>';

        if (!fab || !box || !form) return;

        const toggle = (open) => {
            box.classList.toggle('d-none', !open);
            if (open) setTimeout(() => input.focus(), 100);
        };
        fab.addEventListener('click', () => toggle(box.classList.contains('d-none')));
        closeBtn.addEventListener('click', () => toggle(false));

        const appendMsg = (text, who, links = []) => {
            const div = document.createElement('div');
            div.className = 'jm-msg ' + (who === 'user' ? 'jm-msg-user' : 'jm-msg-bot');
            div.textContent = text;
            if (who === 'bot' && Array.isArray(links) && links.length) {
                const wrap = document.createElement('div');
                wrap.className = 'd-flex flex-wrap gap-1 mt-2';
                links.forEach(l => {
                    const a = document.createElement('a');
                    a.href = l.url;
                    a.className = 'btn btn-outline-primary btn-sm rounded-pill py-0 px-2';
                    a.style.fontSize = '.75rem';
                    a.textContent = l.label;
                    wrap.appendChild(a);
                });
                div.appendChild(wrap);
            }
            body.appendChild(div);
            body.scrollTop = body.scrollHeight;
            return div;
        };

        const sendMessage = async (msg) => {
            if (!msg.trim()) return;
            appendMsg(msg, 'user');
            input.value = '';
            const typing = appendMsg('Typing...', 'bot');
            try {
                const params = new URLSearchParams({ message: msg, [csrfName]: csrfHash });
                const res = await fetch('/chatbot/ask', { method: 'POST', body: params });
                const data = await res.json();
                if (data.csrf_hash) csrfHash = data.csrf_hash;
                typing.remove();
                appendMsg(data.reply || 'Sorry, I could not understand that.', 'bot', data.links || []);
            } catch (e) {
                typing.remove();
                appendMsg('Network error. Please try again.', 'bot');
            }
        };

        form.addEventListener('submit', (e) => {
            e.preventDefault();
            sendMessage(input.value);
        });
        document.querySelectorAll('.js-chat-q').forEach(btn => {
            btn.addEventListener('click', () => sendMessage(btn.dataset.q));
        });
    })();
</script>
<script>
    (function () {
        const targets = document.querySelectorAll('.job-card, .portal-card');
        if (!('IntersectionObserver' in window) || targets.length === 0) return;

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        targets.forEach((el) => {
            el.classList.add('reveal-on-scroll');
            observer.observe(el);
        });
    })();
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
