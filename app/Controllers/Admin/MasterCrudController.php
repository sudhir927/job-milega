<?php

namespace App\Controllers\Admin;

use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\SkillModel;
use CodeIgniter\HTTP\RedirectResponse;

/**
 * CRUD management for Categories, Cities, and Skills.
 */
class MasterCrudController extends AdminBaseController
{
    public function categories(): string
    {
        return view('admin/master_crud', [
            'pageTitle' => 'Categories',
            'tab'       => 'categories',
            'items'     => model(CategoryModel::class)->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function saveCategory(): RedirectResponse
    {
        $id   = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Category name is required.');
        }

        $payload = [
            'name'       => $name,
            'icon'       => trim((string) $this->request->getPost('icon')) ?: null,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $model = model(CategoryModel::class);
        if ($id > 0) {
            $model->update($id, $payload);
            $this->adminService->logAction($this->adminId(), 'category_updated', ['id' => $id, 'name' => $name]);
        } else {
            $newId = (int) $model->insert($payload, true);
            $this->adminService->logAction($this->adminId(), 'category_created', ['id' => $newId, 'name' => $name]);
        }

        return redirect()->to('/admin/categories')->with('success', 'Category saved.');
    }

    public function deleteCategory(int $id): RedirectResponse
    {
        model(CategoryModel::class)->update($id, ['is_active' => 0]);
        $this->adminService->logAction($this->adminId(), 'category_deactivated', ['id' => $id]);

        return redirect()->to('/admin/categories')->with('success', 'Category deactivated.');
    }

    public function cities(): string
    {
        return view('admin/master_crud', [
            'pageTitle' => 'Cities',
            'tab'       => 'cities',
            'items'     => model(CityModel::class)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function saveCity(): RedirectResponse
    {
        $id   = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'City name is required.');
        }

        $payload = [
            'name'      => $name,
            'state'     => trim((string) $this->request->getPost('state')) ?: null,
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $model = model(CityModel::class);
        if ($id > 0) {
            $model->update($id, $payload);
            $this->adminService->logAction($this->adminId(), 'city_updated', ['id' => $id, 'name' => $name]);
        } else {
            $newId = (int) $model->insert($payload, true);
            $this->adminService->logAction($this->adminId(), 'city_created', ['id' => $newId, 'name' => $name]);
        }

        return redirect()->to('/admin/cities')->with('success', 'City saved.');
    }

    public function deleteCity(int $id): RedirectResponse
    {
        model(CityModel::class)->update($id, ['is_active' => 0]);
        $this->adminService->logAction($this->adminId(), 'city_deactivated', ['id' => $id]);

        return redirect()->to('/admin/cities')->with('success', 'City deactivated.');
    }

    public function skills(): string
    {
        return view('admin/master_crud', [
            'pageTitle'  => 'Skills',
            'tab'        => 'skills',
            'items'      => model(SkillModel::class)->orderBy('name', 'ASC')->findAll(),
            'categories' => model(CategoryModel::class)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function saveSkill(): RedirectResponse
    {
        $id   = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Skill name is required.');
        }

        $catId   = (int) ($this->request->getPost('category_id') ?? 0);
        $payload = [
            'name'        => $name,
            'category_id' => $catId > 0 ? $catId : null,
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $model = model(SkillModel::class);
        if ($id > 0) {
            $model->update($id, $payload);
            $this->adminService->logAction($this->adminId(), 'skill_updated', ['id' => $id, 'name' => $name]);
        } else {
            $newId = (int) $model->insert($payload, true);
            $this->adminService->logAction($this->adminId(), 'skill_created', ['id' => $newId, 'name' => $name]);
        }

        return redirect()->to('/admin/skills')->with('success', 'Skill saved.');
    }

    public function deleteSkill(int $id): RedirectResponse
    {
        model(SkillModel::class)->delete($id);
        $this->adminService->logAction($this->adminId(), 'skill_deleted', ['id' => $id]);

        return redirect()->to('/admin/skills')->with('success', 'Skill deleted.');
    }
}
