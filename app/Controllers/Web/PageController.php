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
    public function chatbotAsk()
    {
        $msg = trim((string) ($this->request->getPost('message') ?? ''));
        $low = strtolower($msg);

        $reply = '';
        $links = [];

        if ($msg === '') {
            return $this->response->setJSON([
                'status' => true,
                'reply'  => 'Hi! I am the Job Milega AI Assistant. Ask me about jobs, companies, AI resume building, Pro plans, or interview prep!',
                'links'  => [],
            ]);
        }

        // Check intent: Resume builder
        if (str_contains($low, 'resume') || str_contains($low, 'cv') || str_contains($low, 'bio')) {
            $reply = 'You can create or edit your ATS-friendly resume using our AI Resume Builder (10 templates, live preview & PDF download) or our step-by-step wizard!';
            $links = [
                ['label' => 'Step-by-Step Resume Wizard', 'url' => '/seeker/resume-wizard'],
                ['label' => 'Full AI Resume Studio (10 Templates)', 'url' => '/seeker/resume-builder'],
            ];
        }
        // Check intent: Pro plans / pricing / payment
        elseif (str_contains($low, 'plan') || str_contains($low, 'pro') || str_contains($low, 'price') || str_contains($low, 'pricing') || str_contains($low, 'buy') || str_contains($low, 'pay')) {
            $reply = 'We offer Job Seeker Pro Plans starting at ₹500 (Pro Starter), ₹1,000 (Pro Plus), and ₹2,000 (Pro Max) for top recruiter visibility & blue PRO badge. Employers can check hiring plans with Razorpay checkout.';
            $links = [
                ['label' => 'Job Seeker Pro Plans', 'url' => '/pro'],
                ['label' => 'Employer Hiring Plans', 'url' => '/pricing'],
            ];
        }
        // Check intent: Interview prep
        elseif (str_contains($low, 'interview') || str_contains($low, 'question') || str_contains($low, 'prep')) {
            $reply = 'Prepare for your next interview with curated HR, Technical, and Scenario questions + tips for top companies and roles!';
            $links = [
                ['label' => 'Explore Interview Questions', 'url' => '/interviews'],
            ];
        }
        // Check intent: Employer / hire / post job
        elseif (str_contains($low, 'hire') || str_contains($low, 'post') || str_contains($low, 'employer') || str_contains($low, 'recruiter') || str_contains($low, 'unlock')) {
            $reply = 'Employers can register on our Recruiter Portal, post jobs, search verified candidates, and unlock candidate contacts (5 free unlocks included!) with direct WhatsApp & Resume access.';
            $links = [
                ['label' => 'Recruiter Login / Register', 'url' => '/login?role=employer'],
                ['label' => 'Employer Dashboard', 'url' => '/employer/dashboard'],
            ];
        }
        // Check intent: Companies
        elseif (str_contains($low, 'compan') || str_contains($low, 'mnc') || str_contains($low, 'startup')) {
            $rows = db_connect()->table('companies')
                ->select('id, name, industry')
                ->where('is_verified', 1)
                ->limit(4)
                ->get()
                ->getResultArray();
            if ($rows !== []) {
                $names = array_map(fn ($r) => $r['name'] . ' (' . ($r['industry'] ?: 'Company') . ')', $rows);
                $reply = 'Top verified companies hiring on Job Milega: ' . implode(', ', $names) . '.';
            } else {
                $reply = 'Explore verified companies and their open roles in our company directory.';
            }
            $links = [['label' => 'Browse All Companies', 'url' => '/companies']];
        }
        // Check intent: Jobs search (query real DB!)
        elseif (str_contains($low, 'job') || str_contains($low, 'work') || str_contains($low, 'remote') || str_contains($low, 'fresher') || str_contains($low, 'sales') || str_contains($low, 'it') || str_contains($low, 'hr') || str_contains($low, 'marketing') || str_contains($low, 'php') || str_contains($low, 'telecaller')) {
            $kw = '';
            foreach (['remote', 'fresher', 'sales', 'marketing', 'hr', 'php', 'telecaller', 'part-time', 'software', 'data entry', 'it'] as $word) {
                if (str_contains($low, $word)) {
                    $kw = $word;
                    break;
                }
            }
            $builder = db_connect()->table('jobs j')
                ->select('j.title, j.slug, c.name AS city_name')
                ->join('cities c', 'c.id = j.city_id', 'left')
                ->where('j.status', 'active');
            if ($kw !== '') {
                $builder->groupStart()
                    ->like('j.title', $kw)
                    ->orLike('j.description', $kw)
                    ->groupEnd();
            }
            $jobs = $builder->orderBy('j.id', 'DESC')->limit(3)->get()->getResultArray();

            if ($jobs !== []) {
                $reply = 'Here are live ' . ($kw !== '' ? strtoupper($kw) . ' ' : '') . 'jobs matching your query:';
                foreach ($jobs as $j) {
                    $links[] = ['label' => $j['title'] . ' • ' . ($j['city_name'] ?: 'India'), 'url' => '/jobs/' . $j['slug']];
                }
                $links[] = ['label' => 'View All Jobs', 'url' => '/jobs' . ($kw !== '' ? '?q=' . urlencode($kw) : '')];
            } else {
                $reply = 'You can browse all active job openings and filter by city, category, and salary.';
                $links = [['label' => 'Browse All Jobs', 'url' => '/jobs']];
            }
        }
        // Check intent: Login / register / OTP
        elseif (str_contains($low, 'login') || str_contains($low, 'sign') || str_contains($low, 'register') || str_contains($low, 'otp')) {
            $reply = 'Log in quickly with passwordless Email OTP (no password needed). Choose Job Seeker or Recruiter login below:';
            $links = [
                ['label' => 'Job Seeker Login', 'url' => '/login'],
                ['label' => 'Recruiter Login', 'url' => '/login?role=employer'],
            ];
        }
        // Optional Gemini AI fallback for general questions
        else {
            $geminiKey = env('GEMINI_API_KEY');
            if (is_string($geminiKey) && trim($geminiKey) !== '') {
                try {
                    $client = \Config\Services::curlrequest(['timeout' => 10]);
                    $res    = $client->post('https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($geminiKey), [
                        'headers' => ['Content-Type' => 'application/json'],
                        'json'    => [
                            'contents' => [['parts' => [['text' => 'You are the helpful assistant for Job Milega, an Indian job portal. Answer briefly in 1-2 sentences. User asked: ' . $msg]]]],
                        ],
                    ]);
                    if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                        $json  = json_decode((string) $res->getBody(), true);
                        $reply = trim((string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'Chatbot Gemini fallback: {msg}', ['msg' => $e->getMessage()]);
                }
            }

            if ($reply === '') {
                $reply = 'I can help you find jobs, build an AI resume, explore companies, check Pro plans, or prepare for interviews. Try one of the quick options below!';
                $links = [
                    ['label' => 'Find Jobs', 'url' => '/jobs'],
                    ['label' => 'AI Resume Builder', 'url' => '/seeker/resume-wizard'],
                    ['label' => 'Interview Prep', 'url' => '/interviews'],
                ];
            }
        }

        return $this->response->setJSON([
            'status'     => true,
            'reply'      => $reply,
            'links'      => $links,
            'csrf_token' => csrf_token(),
            'csrf_hash'  => csrf_hash(),
        ]);
    }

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
