<?php

namespace App\Controllers\Web;

use App\Controllers\BaseController;
use App\Models\CategoryModel;
use App\Models\CityModel;

/**
 * Shared helpers for public website controllers.
 */
abstract class WebBaseController extends BaseController
{
    protected function webUserId(): ?int
    {
        $id = (int) session()->get('web_user_id');

        return $id > 0 ? $id : null;
    }

    protected function webUserRole(): ?string
    {
        $role = session()->get('web_user_role');

        return is_string($role) && $role !== '' ? $role : null;
    }

    protected function webSeekerId(): ?int
    {
        return $this->webUserRole() === 'job_seeker' ? $this->webUserId() : null;
    }

    public static function slugify(string $text): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $text), '-'));

        return $slug !== '' ? $slug : 'item';
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function activeCities(): array
    {
        return model(CityModel::class)
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function activeCategories(): array
    {
        return model(CategoryModel::class)
            ->where('is_active', 1)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('name', 'ASC')
            ->findAll();
    }
}
