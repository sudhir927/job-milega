<?php

namespace App\Controllers\Admin;

use App\Libraries\ApiException;
use App\Models\BannerModel;
use App\Models\JobModel;
use App\Models\ReportModel;
use App\Services\FileUploadService;
use CodeIgniter\HTTP\RedirectResponse;
use Config\Database;

/**
 * Admin Banners CRUD (image upload) and Reported Jobs moderation.
 */
class ContentController extends AdminBaseController
{
    public function banners(): string
    {
        return view('admin/banners', [
            'pageTitle' => 'Banners',
            'banners'   => model(BannerModel::class)->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->findAll(),
        ]);
    }

    public function saveBanner(): RedirectResponse
    {
        $id          = (int) ($this->request->getPost('id') ?? 0);
        $bannerModel = model(BannerModel::class);
        $existing    = $id > 0 ? $bannerModel->find($id) : null;
        $file        = $this->request->getFile('image');
        $fileService = new FileUploadService();

        $imagePath = is_array($existing) ? (string) $existing['image'] : '';
        if ($file !== null && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            try {
                $newPath = $fileService->uploadPublicBannerImage($file);
                if ($imagePath !== '' && $imagePath !== $newPath) {
                    $fileService->deletePublicFile($imagePath);
                }
                $imagePath = $newPath;
            } catch (ApiException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
        }

        if ($imagePath === '') {
            return redirect()->back()->with('error', 'Banner image is required.');
        }

        $payload = [
            'title'      => trim((string) $this->request->getPost('title')) ?: null,
            'image'      => $imagePath,
            'link'       => trim((string) $this->request->getPost('link')) ?: null,
            'sort_order' => (int) ($this->request->getPost('sort_order') ?? 0),
            'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($id > 0 && is_array($existing)) {
            $bannerModel->update($id, $payload);
            $this->adminService->logAction($this->adminId(), 'banner_updated', ['id' => $id]);
        } else {
            $newId = (int) $bannerModel->insert($payload, true);
            $this->adminService->logAction($this->adminId(), 'banner_created', ['id' => $newId]);
        }

        return redirect()->to('/admin/banners')->with('success', 'Banner saved.');
    }

    public function deleteBanner(int $id): RedirectResponse
    {
        $model  = model(BannerModel::class);
        $banner = $model->find($id);
        if (is_array($banner)) {
            (new FileUploadService())->deletePublicFile((string) $banner['image']);
            $model->delete($id);
            $this->adminService->logAction($this->adminId(), 'banner_deleted', ['id' => $id]);
        }

        return redirect()->to('/admin/banners')->with('success', 'Banner deleted.');
    }

    public function reports(): string
    {
        $db      = Database::connect();
        $reports = $db->table('reports r')
            ->select('r.id, r.reason, r.status, r.created_at, r.job_id, j.title AS job_title, j.status AS job_status, u.email AS reporter_email')
            ->join('jobs j', 'j.id = r.job_id')
            ->join('users u', 'u.id = r.reporter_id')
            ->orderBy('r.status', 'ASC')
            ->orderBy('r.id', 'DESC')
            ->get()
            ->getResultArray();

        return view('admin/reports', [
            'pageTitle' => 'Reported Jobs',
            'reports'   => $reports,
        ]);
    }

    public function resolveReport(int $reportId): RedirectResponse
    {
        $reportModel = model(ReportModel::class);
        $report      = $reportModel->find($reportId);
        if (! is_array($report)) {
            return redirect()->back()->with('error', 'Report not found.');
        }

        $closeJob = (bool) $this->request->getPost('close_job');
        if ($closeJob) {
            model(JobModel::class)->update((int) $report['job_id'], [
                'status'        => 'rejected',
                'reject_reason' => 'Closed after user report: ' . $report['reason'],
            ]);
        }

        $reportModel->update($reportId, ['status' => 'resolved']);
        $this->adminService->logAction($this->adminId(), 'report_resolved', [
            'report_id'  => $reportId,
            'job_id'     => (int) $report['job_id'],
            'job_closed' => $closeJob,
        ]);

        return redirect()->to('/admin/reports')->with('success', 'Report marked as resolved.');
    }
}
