<?php

namespace App\Controllers\Admin;

use App\Models\PlanModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Admin Plans CRUD and Payments history + CSV export.
 */
class BillingController extends AdminBaseController
{
    public function plans(): string
    {
        return view('admin/plans', [
            'pageTitle' => 'Plans',
            'plans'     => model(PlanModel::class)->orderBy('price', 'ASC')->findAll(),
        ]);
    }

    public function savePlan(): RedirectResponse
    {
        $id   = (int) ($this->request->getPost('id') ?? 0);
        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Plan name is required.');
        }

        $payload = [
            'name'                 => $name,
            'for_role'             => in_array($this->request->getPost('for_role'), ['employer', 'job_seeker'], true)
                ? (string) $this->request->getPost('for_role')
                : 'employer',
            'price'                => number_format((float) $this->request->getPost('price'), 2, '.', ''),
            'duration_days'        => max(1, (int) $this->request->getPost('duration_days')),
            'job_posts_limit'      => max(0, (int) $this->request->getPost('job_posts_limit')),
            'contact_unlock_limit' => max(0, (int) $this->request->getPost('contact_unlock_limit')),
            'featured_limit'       => max(0, (int) $this->request->getPost('featured_limit')),
            'is_active'            => $this->request->getPost('is_active') ? 1 : 0,
        ];

        $model = model(PlanModel::class);
        if ($id > 0) {
            $model->update($id, $payload);
            $this->adminService->logAction($this->adminId(), 'plan_updated', ['id' => $id, 'name' => $name]);
        } else {
            $newId = (int) $model->insert($payload, true);
            $this->adminService->logAction($this->adminId(), 'plan_created', ['id' => $newId, 'name' => $name]);
        }

        return redirect()->to('/admin/plans')->with('success', 'Plan saved.');
    }

    public function deletePlan(int $id): RedirectResponse
    {
        model(PlanModel::class)->update($id, ['is_active' => 0]);
        $this->adminService->logAction($this->adminId(), 'plan_deactivated', ['id' => $id]);

        return redirect()->to('/admin/plans')->with('success', 'Plan deactivated.');
    }

    public function payments(): string
    {
        return view('admin/payments', ['pageTitle' => 'Payments']);
    }

    public function paymentsDatatable(): ResponseInterface
    {
        $dt     = $this->dataTableParams();
        $status = trim((string) ($this->request->getGet('status') ?? ''));

        return $this->json($this->adminService->dataTablePayments(
            $dt['draw'],
            $dt['start'],
            $dt['length'],
            $dt['search'],
            $status
        ));
    }

    public function exportPaymentsCsv(): ResponseInterface
    {
        $csv = $this->adminService->exportPaymentsCsv();
        $this->adminService->logAction($this->adminId(), 'payments_csv_exported');

        return $this->response
            ->setStatusCode(200)
            ->setContentType('text/csv', 'utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="jobsathi-payments-' . date('Ymd-His') . '.csv"')
            ->setBody($csv);
    }
}
