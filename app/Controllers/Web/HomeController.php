<?php

namespace App\Controllers\Web;

use App\Services\JobSearchService;

/**
 * Mobile-first public homepage reusing JobSearchService.
 */
class HomeController extends WebBaseController
{
    public function index(): string
    {
        $feed = (new JobSearchService())->getHomeFeed(null, $this->webSeekerId());

        return view('web/home', [
            'metaTitle'       => 'JobSathi - Find Jobs and Build Your Career',
            'metaDescription' => 'Discover jobs across industries, explore verified employers, and manage your applications on JobSathi.',
            'canonicalUrl'    => base_url('/'),
            'cities'          => $this->activeCities(),
            'categories'      => $this->activeCategories(),
            'feed'            => $feed,
        ]);
    }
}
