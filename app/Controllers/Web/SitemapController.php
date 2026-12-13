<?php

namespace App\Controllers\Web;

use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

/**
 * Auto-generates XML sitemap for public pages, city pages, category pages, and active job slugs.
 */
class SitemapController extends WebBaseController
{
    public function index(): ResponseInterface
    {
        $db  = Database::connect();
        $now = date('Y-m-d H:i:s');

        $urls = [
            ['loc' => base_url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
            ['loc' => base_url('jobs'), 'priority' => '0.9', 'changefreq' => 'hourly'],
            ['loc' => base_url('pricing'), 'priority' => '0.7', 'changefreq' => 'weekly'],
            ['loc' => base_url('about'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => base_url('contact'), 'priority' => '0.5', 'changefreq' => 'monthly'],
            ['loc' => base_url('privacy'), 'priority' => '0.3', 'changefreq' => 'yearly'],
            ['loc' => base_url('terms'), 'priority' => '0.3', 'changefreq' => 'yearly'],
        ];

        foreach ($this->activeCities() as $city) {
            $urls[] = [
                'loc'        => base_url('jobs-in-' . self::slugify((string) $city['name'])),
                'priority'   => '0.8',
                'changefreq' => 'daily',
            ];
        }

        foreach ($this->activeCategories() as $cat) {
            $urls[] = [
                'loc'        => base_url(self::slugify((string) $cat['name']) . '-jobs'),
                'priority'   => '0.8',
                'changefreq' => 'daily',
            ];
        }

        $activeJobs = $db->table('jobs')
            ->select('slug, updated_at, created_at')
            ->where('status', 'active')
            ->groupStart()
                ->where('expires_at', null)
                ->orWhere('expires_at >=', $now)
            ->groupEnd()
            ->orderBy('id', 'DESC')
            ->limit(500)
            ->get()
            ->getResultArray();

        foreach ($activeJobs as $job) {
            $lastmod = $job['updated_at'] ?: $job['created_at'];
            $urls[]  = [
                'loc'        => base_url('jobs/' . $job['slug']),
                'lastmod'    => $lastmod ? date('c', strtotime((string) $lastmod)) : null,
                'priority'   => '0.7',
                'changefreq' => 'daily',
            ];
        }

        $xml = ['<?xml version="1.0" encoding="UTF-8"?>'];
        $xml[] = '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach ($urls as $u) {
            $xml[] = '  <url>';
            $xml[] = '    <loc>' . htmlspecialchars((string) $u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc>';
            if (! empty($u['lastmod'])) {
                $xml[] = '    <lastmod>' . htmlspecialchars((string) $u['lastmod'], ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</lastmod>';
            }
            $xml[] = '    <changefreq>' . $u['changefreq'] . '</changefreq>';
            $xml[] = '    <priority>' . $u['priority'] . '</priority>';
            $xml[] = '  </url>';
        }
        $xml[] = '</urlset>';

        return $this->response
            ->setStatusCode(200)
            ->setContentType('application/xml', 'utf-8')
            ->setBody(implode("\n", $xml));
    }
}
