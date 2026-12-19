<?php

namespace App\Controllers\Web;

use App\Models\SettingModel;
use App\Services\PaymentService;
use App\Services\SubscriptionService;

/**
 * Static and informational public website pages (Pricing, About, Contact, Privacy, Terms).
 */
class PageController extends WebBaseController
{
    public function pro(): string
    {
        return view('web/pages/pro', [
            'metaTitle' => 'Job Milega Pro - Accelerate Your Job Search',
        ]);
    }

    public function interviews(): string
    {
        $topic = trim((string) ($this->request->getGet('q') ?? ''));

        return view('web/pages/interviews', [
            'metaTitle' => ($topic !== '' ? $topic . ' ' : '') . 'Interview Questions - Job Milega',
            'topic'     => $topic,
        ]);
    }

    public function pricing(): string
    {
        $plans = (new PaymentService())->listPlans('employer');
        $currentPlan = null;
        if ($this->webUserRole() === 'employer' && $this->webUserId() !== null) {
            $currentPlan = (new SubscriptionService())->getOrProvisionActiveSubscription($this->webUserId());
        }

        return view('web/pages/pricing', [
            'metaTitle'       => 'Employer Hiring Plans & Pricing - JobSathi',
            'metaDescription' => 'Start hiring for free or upgrade to Basic, Pro, or Premium plans with candidate contact unlocks.',
            'canonicalUrl'    => base_url('pricing'),
            'plans'           => $plans,
            'currentPlan'     => $currentPlan,
            'isEmployer'       => $this->webUserRole() === 'employer',
        ]);
    }

    public function about(): string
    {
        return view('web/pages/about', [
            'metaTitle'       => 'About JobSathi - Blue-Collar & Entry-Level Jobs India',
            'metaDescription' => 'JobSathi connects local Indian businesses with verified Drivers, Delivery, Sales, Warehouse, and Office staff.',
            'canonicalUrl'    => base_url('about'),
        ]);
    }

    public function contact(): string
    {
        $supportPhone = model(SettingModel::class)->getValue('support_phone', '+919999999999');

        return view('web/pages/contact', [
            'metaTitle'       => 'Contact Us - JobSathi',
            'metaDescription' => 'Get in touch with JobSathi support team.',
            'canonicalUrl'    => base_url('contact'),
            'supportPhone'    => $supportPhone,
        ]);
    }

    public function privacy(): string
    {
        return view('web/pages/privacy', [
            'metaTitle'       => 'Privacy Policy - JobSathi',
            'metaDescription' => 'How JobSathi protects your personal and resume data.',
            'canonicalUrl'    => base_url('privacy'),
        ]);
    }

    public function terms(): string
    {
        return view('web/pages/terms', [
            'metaTitle'       => 'Terms of Service - JobSathi',
            'metaDescription' => 'Terms and conditions for Job Seekers and Employers on JobSathi.',
            'canonicalUrl'    => base_url('terms'),
        ]);
    }
}
