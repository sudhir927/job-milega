<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

// --------------------------------------------------------------------
// Web (Public Site) Route Group
// --------------------------------------------------------------------
$routes->group('', ['namespace' => 'App\Controllers\Web'], static function (RouteCollection $routes): void {
    $routes->get('/', 'HomeController::index');
    $routes->get('sitemap.xml', 'SitemapController::index');
    $routes->get('companies', 'CompanyController::index');
    $routes->get('companies/(:num)', 'CompanyController::show/$1');
    $routes->get('seeker/photo/(:segment)', 'SeekerController::servePhoto/$1');
    $routes->get('company/logo/(:segment)', 'EmployerController::serveLogo/$1');

    // Static pages
    $routes->get('pricing', 'PageController::pricing');
    $routes->get('interviews', 'PageController::interviews');
    $routes->get('pro', 'PageController::pro');
    $routes->post('chatbot/ask', 'PageController::chatbotAsk');
    $routes->get('about', 'PageController::about');
    $routes->get('contact', 'PageController::contact');
    $routes->get('privacy', 'PageController::privacy');
    $routes->get('terms', 'PageController::terms');

    // Public Email OTP login
    $routes->get('login', 'AuthController::loginForm');
    $routes->post('login/send-otp', 'AuthController::sendOtp');
    $routes->post('login/verify-otp', 'AuthController::verifyOtp');
    $routes->post('login/reset', 'AuthController::resetOtp');
    $routes->post('logout', 'AuthController::logout');

    // Jobs list, detail, and authenticated seeker actions
    $routes->get('jobs', 'JobController::index');
    $routes->post('jobs/(:num)/apply', 'JobController::apply/$1', ['filter' => 'webAuth:job_seeker']);
    $routes->post('jobs/(:num)/save', 'JobController::toggleSave/$1', ['filter' => 'webAuth:job_seeker']);
    $routes->get('jobs/(:segment)', 'JobController::detail/$1');

    // Seeker web dashboard
    $routes->group('seeker', ['filter' => 'webAuth:job_seeker'], static function (RouteCollection $routes): void {
        $routes->get('dashboard', 'SeekerController::dashboard');
        $routes->get('profile-wizard', 'SeekerController::profileWizard');
        $routes->get('resume-builder', 'SeekerController::resumeBuilder');
        $routes->get('resume-wizard', 'SeekerController::resumeWizard');
        $routes->post('resume-builder/ai-generate', 'SeekerController::aiGenerateResume');
        $routes->post('profile', 'SeekerController::updateProfile');
        $routes->post('resume', 'SeekerController::uploadResume');
        $routes->post('photo', 'SeekerController::uploadPhoto');
        $routes->post('pro/activate', 'SeekerController::activatePro');
        $routes->get('resume', 'SeekerController::downloadResume');
    });

    // Employer web dashboard & post job
    $routes->group('employer', ['filter' => 'webAuth:employer'], static function (RouteCollection $routes): void {
        $routes->get('dashboard', 'EmployerController::dashboard');
        $routes->post('company', 'EmployerController::saveCompany');
        $routes->post('jobs', 'EmployerController::createJob');
        $routes->post('jobs/(:num)/status', 'EmployerController::changeJobStatus/$1');
        $routes->get('jobs/(:num)/applicants', 'EmployerController::applicants/$1');
        $routes->post('applications/(:num)', 'EmployerController::updateApplication/$1');
        $routes->get('candidates', 'EmployerController::searchCandidates');
        $routes->post('candidates/(:num)/unlock', 'EmployerController::unlockCandidate/$1');
        $routes->get('candidates/(:num)/resume', 'EmployerController::downloadCandidateResume/$1');
        $routes->post('payments/create-order', 'EmployerController::createPaymentOrder');
        $routes->post('payments/verify', 'EmployerController::verifyPayment');
    });

    // SEO city & category landing pages
    $routes->get('jobs-in-(:segment)', 'JobController::cityJobs/$1');
    $routes->get('(:segment)-jobs', 'JobController::categoryJobs/$1');
});

// --------------------------------------------------------------------
// Admin Panel Route Group
// --------------------------------------------------------------------
$routes->group('admin', ['namespace' => 'App\Controllers\Admin'], static function (RouteCollection $routes): void {
    $routes->get('login', 'AuthController::loginForm');
    $routes->post('login', 'AuthController::attemptLogin');
    $routes->post('logout', 'AuthController::logout');

    $routes->group('', ['filter' => 'adminAuth'], static function (RouteCollection $routes): void {
        $routes->get('/', 'DashboardController::index');

        // Users (seekers & employers)
        $routes->get('seekers', 'UserController::seekers');
        $routes->get('employers', 'UserController::employers');
        $routes->get('users/datatable', 'UserController::datatable');
        $routes->post('users/(:num)/status', 'UserController::toggleStatus/$1');

        // Jobs moderation & management
        $routes->get('jobs', 'JobController::index');
        $routes->get('jobs/datatable', 'JobController::datatable');
        $routes->post('jobs/(:num)/approve', 'JobController::approve/$1');
        $routes->post('jobs/(:num)/reject', 'JobController::reject/$1');
        $routes->post('jobs/(:num)/update', 'JobController::update/$1');
        $routes->post('jobs/(:num)/feature', 'JobController::toggleFeature/$1');
        $routes->post('jobs/(:num)/delete', 'JobController::delete/$1');

        // Companies
        $routes->get('companies', 'CompanyController::index');
        $routes->get('companies/datatable', 'CompanyController::datatable');
        $routes->post('companies/(:num)/verify', 'CompanyController::toggleVerify/$1');

        // Categories, Cities, Skills CRUD
        $routes->get('categories', 'MasterCrudController::categories');
        $routes->post('categories/save', 'MasterCrudController::saveCategory');
        $routes->post('categories/(:num)/delete', 'MasterCrudController::deleteCategory/$1');

        $routes->get('cities', 'MasterCrudController::cities');
        $routes->post('cities/save', 'MasterCrudController::saveCity');
        $routes->post('cities/(:num)/delete', 'MasterCrudController::deleteCity/$1');

        $routes->get('skills', 'MasterCrudController::skills');
        $routes->post('skills/save', 'MasterCrudController::saveSkill');
        $routes->post('skills/(:num)/delete', 'MasterCrudController::deleteSkill/$1');

        // Plans & Payments
        $routes->get('plans', 'BillingController::plans');
        $routes->post('plans/save', 'BillingController::savePlan');
        $routes->post('plans/(:num)/delete', 'BillingController::deletePlan/$1');
        $routes->get('payments', 'BillingController::payments');
        $routes->get('payments/datatable', 'BillingController::paymentsDatatable');
        $routes->get('payments/export', 'BillingController::exportPaymentsCsv');

        // Banners & Reports
        $routes->get('banners', 'ContentController::banners');
        $routes->post('banners/save', 'ContentController::saveBanner');
        $routes->post('banners/(:num)/delete', 'ContentController::deleteBanner/$1');
        $routes->get('reports', 'ContentController::reports');
        $routes->post('reports/(:num)/resolve', 'ContentController::resolveReport/$1');

        // Settings, Broadcast & Activity Logs
        $routes->get('settings', 'SettingsController::index');
        $routes->post('settings', 'SettingsController::save');
        $routes->get('broadcast', 'SettingsController::broadcastForm');
        $routes->post('broadcast', 'SettingsController::sendBroadcast');
        $routes->get('logs', 'SettingsController::logs');
        $routes->get('logs/datatable', 'SettingsController::logsDatatable');
    });
});

// --------------------------------------------------------------------
// REST API v1 Route Group
// --------------------------------------------------------------------
$routes->group('api/v1', ['namespace' => 'App\Controllers\Api\V1', 'filter' => 'cors'], static function (RouteCollection $routes): void {
    $routes->get('health', 'HealthController::index');

    // Auth (Email OTP + JWT)
    $routes->group('auth', static function (RouteCollection $routes): void {
        $routes->post('send-otp', 'AuthController::sendOtp');
        $routes->post('verify-otp', 'AuthController::verifyOtp');
        $routes->post('refresh', 'AuthController::refresh');
        $routes->post('logout', 'AuthController::logout');
    });

    // Authenticated user endpoints
    $routes->get('me', 'AuthController::me', ['filter' => 'jwt']);

    // Device Tokens & Notifications (JWT)
    $routes->post('device-token', 'NotificationController::registerToken', ['filter' => 'jwt']);
    $routes->delete('device-token', 'NotificationController::unregisterToken', ['filter' => 'jwt']);
    $routes->group('notifications', ['filter' => 'jwt'], static function (RouteCollection $routes): void {
        $routes->get('/', 'NotificationController::index');
        $routes->post('read-all', 'NotificationController::markAllRead');
        $routes->patch('(:num)/read', 'NotificationController::markRead/$1');
    });

    // Plans, Subscriptions & Razorpay Payments
    $routes->get('plans', 'PlanController::index');
    $routes->get('subscription/current', 'PlanController::currentSubscription', ['filter' => 'jwt']);
    $routes->post('payments/webhook', 'PaymentController::webhook');
    $routes->group('payments', ['filter' => 'jwt'], static function (RouteCollection $routes): void {
        $routes->get('/', 'PaymentController::history');
        $routes->post('create-order', 'PaymentController::createOrder');
        $routes->post('verify', 'PaymentController::verify');
        $routes->get('(:num)/invoice', 'PaymentController::invoice/$1');
    });

    // Master Data (cities, categories, skills)
    $routes->group('master', static function (RouteCollection $routes): void {
        $routes->get('cities', 'MasterController::cities');
        $routes->get('categories', 'MasterController::categories');
        $routes->get('skills', 'MasterController::skills');
    });

    // Public / Optional-Auth Job Discovery & Home Feed
    $routes->get('home', 'HomeController::index', ['filter' => 'optionalJwt']);
    $routes->get('jobs', 'JobController::index', ['filter' => 'optionalJwt']);
    $routes->get('jobs/(:num)', 'JobController::show/$1', ['filter' => 'optionalJwt']);
    $routes->get('jobs/(:num)/similar', 'JobController::similar/$1', ['filter' => 'optionalJwt']);
    $routes->get('companies', 'CompanyController::index');
    $routes->get('companies/(:num)', 'CompanyController::show/$1');
    $routes->get('seeker/photo/(:segment)', 'SeekerController::servePhoto/$1');
    $routes->get('company/logo/(:segment)', 'EmployerController::serveLogo/$1');

    // Public Content, Interviews, Pro, AI Chatbot & Info Pages
    $routes->get('interviews', 'ContentController::interviews');
    $routes->get('pro', 'ContentController::pro');
    $routes->post('chatbot/ask', 'ContentController::chatbotAsk');
    $routes->get('pages/(:segment)', 'ContentController::page/$1');

    // Job Actions (Apply, Save, Report)
    $routes->post('jobs/(:num)/apply', 'JobController::apply/$1', ['filter' => ['jwt', 'role:job_seeker']]);
    $routes->post('jobs/(:num)/save', 'JobController::save/$1', ['filter' => ['jwt', 'role:job_seeker']]);
    $routes->delete('jobs/(:num)/save', 'JobController::unsave/$1', ['filter' => ['jwt', 'role:job_seeker']]);
    $routes->post('jobs/(:num)/report', 'JobController::report/$1', ['filter' => 'jwt']);

    // Job Seeker APIs (JWT + role=job_seeker)
    $routes->group('seeker', ['filter' => ['jwt', 'role:job_seeker']], static function (RouteCollection $routes): void {
        $routes->get('profile', 'SeekerController::profile');
        $routes->put('profile', 'SeekerController::updateProfile');
        $routes->post('photo', 'SeekerController::uploadPhoto');
        $routes->get('photo', 'SeekerController::downloadPhoto');
        $routes->post('resume', 'SeekerController::uploadResume');
        $routes->get('resume', 'SeekerController::downloadResume');
        $routes->post('resume-builder/ai-generate', 'SeekerController::aiGenerateResume');
        $routes->post('pro/activate', 'SeekerController::activatePro');
        $routes->get('saved-jobs', 'SeekerController::savedJobs');
        $routes->get('applications', 'SeekerController::applications');
    });

    // Employer APIs (JWT + role=employer)
    $routes->group('employer', ['filter' => ['jwt', 'role:employer']], static function (RouteCollection $routes): void {
        $routes->post('company', 'EmployerController::upsertCompany');
        $routes->put('company', 'EmployerController::upsertCompany');
        $routes->post('jobs', 'EmployerController::createJob');
        $routes->get('jobs', 'EmployerController::listJobs');
        $routes->put('jobs/(:num)', 'EmployerController::updateJob/$1');
        $routes->patch('jobs/(:num)/status', 'EmployerController::updateJobStatus/$1');
        $routes->get('jobs/(:num)/applicants', 'EmployerController::applicants/$1');
        $routes->patch('applications/(:num)', 'EmployerController::updateApplication/$1');
        $routes->post('unlock-contact', 'EmployerController::unlockContact');
        $routes->get('dashboard', 'EmployerController::dashboard');
        $routes->get('candidates/search', 'EmployerController::searchCandidates');
        $routes->get('candidates/(:num)/resume', 'EmployerController::downloadCandidateResume/$1');
    });

    // CORS preflight catch-all for API v1
    $routes->options('(:any)', static function () {
        return service('response')->setStatusCode(204);
    });
});
