<?php

namespace App\Controllers\Api\V1;

use App\Services\JobSearchService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Combined mobile/web home feed endpoint (banners, categories, featured jobs, latest jobs).
 */
class HomeController extends ApiController
{
    public function index(): ResponseInterface
    {
        $cityId   = $this->request->getGet('city_id');
        $cityId   = $cityId !== null && $cityId !== '' ? (int) $cityId : null;
        $user     = $this->authUser();
        $seekerId = ($user !== null && $user->isJobSeeker()) ? (int) $user->id : null;

        $feed = (new JobSearchService())->getHomeFeed($cityId, $seekerId);

        return $this->success($feed, 'Home feed fetched.');
    }
}
