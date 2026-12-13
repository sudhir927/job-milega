<?php

namespace App\Controllers\Api\V1;

use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\SkillModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Master data endpoints with search & pagination (cities, categories, skills).
 */
class MasterController extends ApiController
{
    /**
     * GET /api/v1/master/cities
     */
    public function cities(): ResponseInterface
    {
        $q       = trim((string) $this->request->getGet('q'));
        $state   = trim((string) $this->request->getGet('state'));
        [$page, $perPage] = $this->paginationParams();

        $model = model(CityModel::class);
        $model->select('id, name, state')->where('is_active', 1);

        if ($q !== '') {
            $model->groupStart()
                ->like('name', $q)
                ->orLike('state', $q)
                ->groupEnd();
        }

        if ($state !== '') {
            $model->where('state', $state);
        }

        $model->orderBy('name', 'ASC');

        $items = $model->paginate($perPage, 'default', $page);
        $pager = $model->pager;

        return $this->success([
            'items'      => $items,
            'pagination' => $this->pagerMeta($pager, $page, $perPage),
        ], 'Cities fetched successfully.');
    }

    /**
     * GET /api/v1/master/categories
     */
    public function categories(): ResponseInterface
    {
        $q = trim((string) $this->request->getGet('q'));
        [$page, $perPage] = $this->paginationParams();

        $model = model(CategoryModel::class);
        $model->select('id, name, icon, sort_order')->where('is_active', 1);

        if ($q !== '') {
            $model->like('name', $q);
        }

        $model->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC');

        $items = $model->paginate($perPage, 'default', $page);
        $pager = $model->pager;

        return $this->success([
            'items'      => $items,
            'pagination' => $this->pagerMeta($pager, $page, $perPage),
        ], 'Categories fetched successfully.');
    }

    /**
     * GET /api/v1/master/skills
     */
    public function skills(): ResponseInterface
    {
        $q          = trim((string) $this->request->getGet('q'));
        $categoryId = (int) $this->request->getGet('category_id');
        [$page, $perPage] = $this->paginationParams();

        $model = model(SkillModel::class);
        $model->select('id, name, category_id')->where('is_active', 1);

        if ($q !== '') {
            $model->like('name', $q);
        }

        if ($categoryId > 0) {
            $model->where('category_id', $categoryId);
        }

        $model->orderBy('name', 'ASC');

        $items = $model->paginate($perPage, 'default', $page);
        $pager = $model->pager;

        return $this->success([
            'items'      => $items,
            'pagination' => $this->pagerMeta($pager, $page, $perPage),
        ], 'Skills fetched successfully.');
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function paginationParams(): array
    {
        $page    = max(1, (int) ($this->request->getGet('page') ?? 1));
        $perPage = (int) ($this->request->getGet('per_page') ?? 20);
        $perPage = max(1, min(100, $perPage));

        return [$page, $perPage];
    }

    /**
     * @return array<string, int>
     */
    private function pagerMeta(object $pager, int $page, int $perPage): array
    {
        return [
            'page'        => $page,
            'per_page'    => $perPage,
            'total'       => (int) $pager->getTotal(),
            'total_pages' => (int) $pager->getPageCount(),
        ];
    }
}
