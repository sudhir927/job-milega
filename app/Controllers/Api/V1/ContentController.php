<?php

namespace App\Controllers\Api\V1;

use App\Models\PlanModel;
use App\Models\SettingModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Public content, AI assistant chatbot, Pro plans, interview prep, and static pages for mobile apps.
 */
class ContentController extends ApiController
{
    /**
     * GET /api/v1/interviews?q=...
     */
    public function interviews(): ResponseInterface
    {
        $topic = trim((string) ($this->request->getGet('q') ?? ''));

        $baseQuestions = [
            [
                'round' => 'HR / Intro',
                'topic' => 'general',
                'q'     => 'Tell me about yourself and your relevant experience.',
                'tip'   => 'Keep it to 60–90 seconds: current role/education, 2 key achievements, and why this role fits you.',
            ],
            [
                'round' => 'Technical / Role',
                'topic' => 'general',
                'q'     => 'What tools, software, or processes have you used in your previous work?',
                'tip'   => 'Give specific examples (e.g., Excel, Tally, CRM, PHP, Flutter, or customer handling) with measurable results.',
            ],
            [
                'round' => 'Scenario',
                'topic' => 'general',
                'q'     => 'How do you handle tight deadlines or difficult customers?',
                'tip'   => 'Use the STAR method: Situation, Task, Action you took, and positive Result.',
            ],
            [
                'round' => 'Closing',
                'topic' => 'general',
                'q'     => 'What are your salary expectations and notice period?',
                'tip'   => 'Share a realistic range based on market standards and confirm your earliest joining date.',
            ],
            [
                'round' => 'Sales / Field',
                'topic' => 'sales',
                'q'     => 'How do you build trust with a new customer on the first call or visit?',
                'tip'   => 'Listen first, identify their need, share a clear benefit, and close with a definite follow-up step.',
            ],
            [
                'round' => 'Technical / IT',
                'topic' => 'software',
                'q'     => 'Walk through a bug or project challenge you solved recently.',
                'tip'   => 'Explain how you diagnosed the root cause, the fix you shipped, and how you prevented recurrence.',
            ],
            [
                'round' => 'HR / Culture',
                'topic' => 'hr',
                'q'     => 'How do you screen candidates quickly while maintaining quality?',
                'tip'   => 'Match 3–4 must-have criteria first, run a structured 10-minute call, and track pipeline metrics.',
            ],
            [
                'round' => 'Operations',
                'topic' => 'delivery',
                'q'     => 'How do you manage route delays or high-volume dispatch days?',
                'tip'   => 'Prioritize urgent orders, communicate ETAs early, and follow safety procedures at all times.',
            ],
        ];

        $low = strtolower($topic);
        $filtered = $topic === ''
            ? $baseQuestions
            : array_values(array_filter($baseQuestions, static function (array $item) use ($low): bool {
                return str_contains(strtolower($item['round']), $low)
                    || str_contains(strtolower($item['topic']), $low)
                    || str_contains(strtolower($item['q']), $low)
                    || str_contains(strtolower($item['tip']), $low);
            }));

        if ($filtered === []) {
            $filtered = array_slice($baseQuestions, 0, 4);
        }

        return $this->success([
            'topic'     => $topic,
            'topics'    => ['General', 'Sales', 'Software', 'HR', 'Delivery'],
            'questions' => $filtered,
        ], 'Interview questions fetched.');
    }

    /**
     * GET /api/v1/pro
     */
    public function pro(): ResponseInterface
    {
        $rows = model(PlanModel::class)
            ->where('for_role', 'job_seeker')
            ->where('is_active', 1)
            ->orderBy('price', 'ASC')
            ->findAll();

        $badgeMap = [
            'Pro Starter' => ['badge' => 'Priority Tag', 'desc' => 'Show PRO badge on your profile & rank above free users.'],
            'Pro Plus'    => ['badge' => 'Most Popular', 'desc' => 'Top placement in recruiter searches + Priority shortlist tag.'],
            'Pro Max'     => ['badge' => 'Top Spotlight', 'desc' => 'Maximum visibility to top companies + Featured candidate tag.'],
        ];

        $plans = [];
        foreach ($rows as $row) {
            $name = (string) ($row['name'] ?? '');
            $meta = $badgeMap[$name] ?? ['badge' => 'Pro Benefit', 'desc' => 'Boost your profile visibility and get shortlisted faster.'];
            $plans[] = [
                'id'            => (int) $row['id'],
                'name'          => $name,
                'price'         => (float) $row['price'],
                'duration_days' => (int) ($row['duration_days'] ?? 30),
                'badge'         => $meta['badge'],
                'description'   => $meta['desc'],
            ];
        }

        if ($plans === []) {
            $plans = [
                [
                    'id'            => 0,
                    'name'          => 'Pro Starter',
                    'price'         => 500,
                    'duration_days' => 30,
                    'badge'         => 'Priority Tag',
                    'description'   => 'Show PRO badge on your profile & rank above free users.',
                ],
                [
                    'id'            => 0,
                    'name'          => 'Pro Plus',
                    'price'         => 1000,
                    'duration_days' => 60,
                    'badge'         => 'Most Popular',
                    'description'   => 'Top placement in recruiter searches + Priority shortlist tag.',
                ],
                [
                    'id'            => 0,
                    'name'          => 'Pro Max',
                    'price'         => 2000,
                    'duration_days' => 90,
                    'badge'         => 'Top Spotlight',
                    'description'   => 'Maximum visibility to top companies + Featured candidate tag.',
                ],
            ];
        }

        $benefits = [
            [
                'key'         => 'resume_boost',
                'title'       => 'Resume & Profile Boost',
                'description' => 'Upload your resume, highlight your top skills, and rank higher in recruiter searches.',
                'route'       => '/seeker/resume-builder',
            ],
            [
                'key'         => 'auto_apply',
                'title'       => 'Quick Auto Apply',
                'description' => 'Apply to matching roles in one tap directly from job cards and save favorites.',
                'route'       => '/seeker',
            ],
            [
                'key'         => 'interview_prep',
                'title'       => 'Interview Prep',
                'description' => 'Practice top company and role-specific interview questions before your call.',
                'route'       => '/interviews',
            ],
        ];

        return $this->success([
            'plans'    => $plans,
            'benefits' => $benefits,
        ], 'Pro plans fetched.');
    }

    /**
     * POST /api/v1/chatbot/ask
     */
    public function chatbotAsk(): ResponseInterface
    {
        $data = $this->requestData();
        $msg  = trim((string) ($data['message'] ?? ''));
        $low  = strtolower($msg);

        $reply = '';
        $links = [];

        if ($msg === '') {
            return $this->success([
                'reply' => 'Hi! I am the Job Milega AI Assistant. Ask me about jobs, companies, AI resume building, Pro plans, or interview prep!',
                'links' => [
                    ['label' => 'Find Jobs', 'route' => '/seeker', 'url' => '/jobs'],
                    ['label' => 'AI Resume Studio', 'route' => '/seeker/resume-builder', 'url' => '/seeker/resume-builder'],
                    ['label' => 'Interview Prep', 'route' => '/interviews', 'url' => '/interviews'],
                    ['label' => 'Pro Plans', 'route' => '/pro', 'url' => '/pro'],
                ],
            ], 'OK');
        }

        if (str_contains($low, 'resume') || str_contains($low, 'cv') || str_contains($low, 'bio')) {
            $reply = 'You can create or edit your ATS-friendly resume using our AI Resume Builder (10 templates, live preview & PDF download) or our step-by-step wizard!';
            $links = [
                ['label' => 'Step-by-Step Resume Wizard', 'route' => '/seeker/resume-wizard', 'url' => '/seeker/resume-wizard'],
                ['label' => 'Full AI Resume Studio (10 Templates)', 'route' => '/seeker/resume-builder', 'url' => '/seeker/resume-builder'],
            ];
        } elseif (str_contains($low, 'plan') || str_contains($low, 'pro') || str_contains($low, 'price') || str_contains($low, 'pricing') || str_contains($low, 'buy') || str_contains($low, 'pay')) {
            $reply = 'We offer Job Seeker Pro Plans starting at ₹500 (Pro Starter), ₹1,000 (Pro Plus), and ₹2,000 (Pro Max) for top recruiter visibility & PRO badge. Employers can check hiring plans with Razorpay checkout.';
            $links = [
                ['label' => 'Job Seeker Pro Plans', 'route' => '/pro', 'url' => '/pro'],
                ['label' => 'Employer Hiring Plans', 'route' => '/employer/plans', 'url' => '/pricing'],
            ];
        } elseif (str_contains($low, 'interview') || str_contains($low, 'question') || str_contains($low, 'prep')) {
            $reply = 'Prepare for your next interview with curated HR, Technical, and Scenario questions + tips for top companies and roles!';
            $links = [
                ['label' => 'Explore Interview Questions', 'route' => '/interviews', 'url' => '/interviews'],
            ];
        } elseif (str_contains($low, 'hire') || str_contains($low, 'post') || str_contains($low, 'employer') || str_contains($low, 'recruiter') || str_contains($low, 'unlock')) {
            $reply = 'Employers can register on our Recruiter Portal, post jobs, search verified candidates, and unlock candidate contacts with direct Call & Resume access.';
            $links = [
                ['label' => 'Employer Hiring Plans', 'route' => '/employer/plans', 'url' => '/pricing'],
                ['label' => 'Recruiter Login', 'route' => '/role', 'url' => '/login?role=employer'],
            ];
        } elseif (str_contains($low, 'compan') || str_contains($low, 'mnc') || str_contains($low, 'startup')) {
            $rows = db_connect()->table('companies')
                ->select('id, name, industry')
                ->where('is_verified', 1)
                ->limit(4)
                ->get()
                ->getResultArray();
            if ($rows !== []) {
                $names = array_map(static fn ($r) => $r['name'] . ' (' . ($r['industry'] ?: 'Company') . ')', $rows);
                $reply = 'Top verified companies hiring on Job Milega: ' . implode(', ', $names) . '.';
                foreach ($rows as $r) {
                    $links[] = [
                        'label' => $r['name'],
                        'route' => '/companies/' . $r['id'],
                        'url'   => '/companies/' . $r['id'],
                    ];
                }
            } else {
                $reply = 'Explore verified companies and their open roles in our company directory.';
            }
            $links[] = ['label' => 'Browse All Companies', 'route' => '/companies', 'url' => '/companies'];
        } elseif (
            str_contains($low, 'job') || str_contains($low, 'work') || str_contains($low, 'remote')
            || str_contains($low, 'fresher') || str_contains($low, 'sales') || str_contains($low, 'it')
            || str_contains($low, 'hr') || str_contains($low, 'marketing') || str_contains($low, 'php')
            || str_contains($low, 'telecaller') || str_contains($low, 'driver') || str_contains($low, 'delivery')
        ) {
            $kw = '';
            foreach (['remote', 'fresher', 'sales', 'marketing', 'hr', 'php', 'telecaller', 'part-time', 'software', 'data entry', 'driver', 'delivery', 'it'] as $word) {
                if (str_contains($low, $word)) {
                    $kw = $word;
                    break;
                }
            }
            $builder = db_connect()->table('jobs j')
                ->select('j.id, j.title, j.slug, c.name AS city_name')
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
                    $links[] = [
                        'label' => $j['title'] . ' • ' . ($j['city_name'] ?: 'India'),
                        'route' => '/jobs/' . $j['id'],
                        'url'   => '/jobs/' . $j['slug'],
                    ];
                }
            } else {
                $reply = 'You can browse all active job openings and filter by city, category, and salary.';
            }
            $links[] = ['label' => 'Explore All Jobs', 'route' => '/seeker', 'url' => '/jobs'];
        } else {
            $geminiKey = env('GEMINI_API_KEY');
            if (is_string($geminiKey) && trim($geminiKey) !== '') {
                try {
                    $client = \Config\Services::curlrequest(['timeout' => 10]);
                    $res    = $client->post(
                        'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent?key=' . urlencode($geminiKey),
                        [
                            'headers' => ['Content-Type' => 'application/json'],
                            'json'    => [
                                'contents' => [[
                                    'parts' => [[
                                        'text' => 'You are the helpful assistant for Job Milega, an Indian job portal. Answer briefly in 1-2 sentences. User asked: ' . $msg,
                                    ]],
                                ]],
                            ],
                        ]
                    );
                    if ($res->getStatusCode() >= 200 && $res->getStatusCode() < 300) {
                        $json  = json_decode((string) $res->getBody(), true);
                        $reply = trim((string) ($json['candidates'][0]['content']['parts'][0]['text'] ?? ''));
                    }
                } catch (\Throwable $e) {
                    log_message('warning', 'API chatbot Gemini fallback: {msg}', ['msg' => $e->getMessage()]);
                }
            }

            if ($reply === '') {
                $reply = 'I can help you find jobs, build an AI resume, explore companies, check Pro plans, or prepare for interviews. Try one of the quick options below!';
                $links = [
                    ['label' => 'Browse Companies', 'route' => '/companies', 'url' => '/companies'],
                    ['label' => 'AI Resume Studio', 'route' => '/seeker/resume-builder', 'url' => '/seeker/resume-builder'],
                    ['label' => 'Interview Prep', 'route' => '/interviews', 'url' => '/interviews'],
                    ['label' => 'Pro Plans', 'route' => '/pro', 'url' => '/pro'],
                ];
            }
        }

        return $this->success([
            'reply' => $reply,
            'links' => $links,
        ], 'OK');
    }

    /**
     * GET /api/v1/pages/{slug}
     */
    public function page(string $slug): ResponseInterface
    {
        $slug = strtolower(trim($slug));
        $supportPhone = (string) model(SettingModel::class)->getValue('support_phone', '+919999999999');

        $pages = [
            'about' => [
                'slug'     => 'about',
                'title'    => 'About Job Milega',
                'subtitle' => 'India’s local hiring platform for fast, trusted jobs',
                'sections' => [
                    [
                        'heading' => 'Who We Are',
                        'body'    => 'Job Milega (JobSathi) connects local businesses with verified Drivers, Delivery Executives, Sales Staff, Security Guards, Office Assistants, Warehouse Workers, Electricians, Technicians, and entry-level professionals.',
                    ],
                    [
                        'heading' => 'Our Mission',
                        'body'    => 'Help job seekers discover genuine local jobs with transparent salary details, and help businesses hire reliable talent quickly with zero middlemen.',
                    ],
                ],
            ],
            'contact' => [
                'slug'          => 'contact',
                'title'         => 'Contact Support',
                'subtitle'      => 'We are happy to help seekers and employers',
                'support_phone' => $supportPhone,
                'support_email' => 'support@jobsathi.in',
                'hours'         => 'Monday to Saturday, 9:30 AM – 6:30 PM IST',
                'sections'      => [
                    [
                        'heading' => 'Reach Our Team',
                        'body'    => 'Call us on ' . $supportPhone . ' or email support@jobsathi.in during business hours for help with your profile, job postings, or billing.',
                    ],
                ],
            ],
            'privacy' => [
                'slug'     => 'privacy',
                'title'    => 'Privacy Policy',
                'subtitle' => 'How we safeguard your personal & resume data',
                'sections' => [
                    [
                        'heading' => 'Data Protection',
                        'body'    => 'Profile details, resumes, and contact numbers are stored securely on encrypted servers and never sold to third-party marketers.',
                    ],
                    [
                        'heading' => 'Controlled Sharing',
                        'body'    => 'Your contact details are shared with verified employers only when you apply for a job or when an employer unlocks candidate contact using an active plan.',
                    ],
                ],
            ],
            'terms' => [
                'slug'     => 'terms',
                'title'    => 'Terms of Service',
                'subtitle' => 'Fair hiring rules for everyone on Job Milega',
                'sections' => [
                    [
                        'heading' => 'Genuine Openings Only',
                        'body'    => 'Employers must post genuine job openings without charging any registration, uniform, or placement fees from candidates.',
                    ],
                    [
                        'heading' => 'Account Safety',
                        'body'    => 'Fraudulent listings are removed immediately and accounts violating these rules may be permanently suspended.',
                    ],
                ],
            ],
        ];

        if (! isset($pages[$slug])) {
            return $this->error('Page not found.', 404);
        }

        return $this->success($pages[$slug], 'Page fetched.');
    }
}
