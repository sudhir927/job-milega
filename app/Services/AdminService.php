<?php

namespace App\Services;

use App\Entities\JobEntity;
use App\Libraries\ApiException;
use App\Models\AdminLogModel;
use App\Models\BannerModel;
use App\Models\CategoryModel;
use App\Models\CityModel;
use App\Models\CompanyModel;
use App\Models\JobModel;
use App\Models\PlanModel;
use App\Models\RefreshTokenModel;
use App\Models\ReportModel;
use App\Models\SettingModel;
use App\Models\SkillModel;
use App\Models\UserModel;
use Config\Database;

/**
 * Business logic, analytics, DataTables server-side queries, moderation, and audit logs for Admin Panel.
 */
class AdminService
{
    private AdminLogModel $logModel;
    private NotificationService $notificationService;

    public function __construct(
        ?AdminLogModel $logModel = null,
        ?NotificationService $notificationService = null
    ) {
        $this->logModel            = $logModel ?? model(AdminLogModel::class);
        $this->notificationService = $notificationService ?? new NotificationService();
    }

    /**
     * @param array<string, mixed> $details
     */
    public function logAction(int $adminId, string $action, array $details = []): void
    {
        $this->logModel->insert([
            'admin_id' => $adminId,
            'action'   => substr($action, 0, 100),
            'details'  => $details !== [] ? json_encode($details, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }

    /**
     * Aggregate dashboard KPIs and Chart.js series (last 6 months).
     *
     * @return array<string, mixed>
     */
    public function getDashboardStats(): array
    {
        $db = Database::connect();

        $userAgg = $db->table('users')
            ->select("SUM(CASE WHEN role = 'job_seeker' THEN 1 ELSE 0 END) AS seekers,
                SUM(CASE WHEN role = 'employer' THEN 1 ELSE 0 END) AS employers")
            ->get()
            ->getRowArray() ?? [];

        $jobAgg = $db->table('jobs')
            ->select("COUNT(*) AS total_jobs,
                SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) AS active_jobs,
                SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) AS pending_jobs")
            ->get()
            ->getRowArray() ?? [];

        $applications = (int) $db->table('job_applications')->countAllResults();
        $openReports  = (int) $db->table('reports')->where('status', 'open')->countAllResults();

        $revAgg = $db->table('payments')
            ->select('COALESCE(SUM(amount), 0) AS total_revenue')
            ->where('status', 'paid')
            ->get()
            ->getRowArray() ?? [];

        // Last 6 months labels + monthly revenue & applications counts (portable across MySQL & SQLite)
        $months           = [];
        $revenueSeries    = [];
        $applicationSeries = [];
        for ($i = 5; $i >= 0; $i--) {
            $ym          = date('Y-m', strtotime("-{$i} months"));
            $monthStart  = $ym . '-01 00:00:00';
            $monthEnd    = date('Y-m-t 23:59:59', strtotime($monthStart));
            $months[]    = date('M Y', strtotime($monthStart));

            $mRev = $db->table('payments')
                ->select('COALESCE(SUM(amount), 0) AS rev')
                ->where('status', 'paid')
                ->where('created_at >=', $monthStart)
                ->where('created_at <=', $monthEnd)
                ->get()
                ->getRowArray();
            $revenueSeries[] = (float) ($mRev['rev'] ?? 0);

            $mApps = $db->table('job_applications')
                ->where('applied_at >=', $monthStart)
                ->where('applied_at <=', $monthEnd)
                ->countAllResults();
            $applicationSeries[] = (int) $mApps;
        }

        return [
            'seekers'            => (int) ($userAgg['seekers'] ?? 0),
            'employers'          => (int) ($userAgg['employers'] ?? 0),
            'total_jobs'         => (int) ($jobAgg['total_jobs'] ?? 0),
            'active_jobs'        => (int) ($jobAgg['active_jobs'] ?? 0),
            'pending_jobs'       => (int) ($jobAgg['pending_jobs'] ?? 0),
            'applications'       => $applications,
            'open_reports'       => $openReports,
            'total_revenue'      => (float) ($revAgg['total_revenue'] ?? 0),
            'chart_labels'       => $months,
            'chart_revenue'      => $revenueSeries,
            'chart_applications' => $applicationSeries,
        ];
    }

    /**
     * Server-side DataTables response for seekers or employers.
     *
     * @return array<string, mixed>
     */
    public function dataTableUsers(string $role, int $draw, int $start, int $length, string $search = '', string $status = ''): array
    {
        $db          = Database::connect();
        $baseBuilder = $db->table('users u')->where('u.role', $role);
        $total       = $baseBuilder->countAllResults(false);

        if ($status !== '') {
            $baseBuilder->where('u.status', $status);
        }
        if ($search !== '') {
            $baseBuilder->groupStart()
                ->like('u.name', $search)
                ->orLike('u.email', $search)
                ->orLike('u.phone', $search)
                ->groupEnd();
        }

        $filtered = $baseBuilder->countAllResults(false);
        $rows     = $baseBuilder
            ->select('u.id, u.name, u.email, u.phone, u.role, u.status, u.last_login_at, u.created_at')
            ->orderBy('u.id', 'DESC')
            ->limit($length, $start)
            ->get()
            ->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    public function setUserStatus(int $adminId, int $userId, string $status): void
    {
        if (! in_array($status, ['active', 'blocked'], true)) {
            throw new ApiException('Invalid status.', 422);
        }

        $user = model(UserModel::class)->find($userId);
        if ($user === null || $user->isAdmin()) {
            throw new ApiException('User not found or cannot modify admin account.', 404);
        }

        model(UserModel::class)->update($userId, ['status' => $status]);
        if ($status === 'blocked') {
            model(RefreshTokenModel::class)->revokeAllForUser($userId);
        }

        $this->logAction($adminId, 'user_' . $status, ['user_id' => $userId, 'email' => $user->email]);
    }

    /**
     * Server-side DataTables response for jobs moderation and management.
     *
     * @return array<string, mixed>
     */
    public function dataTableJobs(int $draw, int $start, int $length, string $search = '', string $status = ''): array
    {
        $db      = Database::connect();
        $builder = $db->table('jobs j')
            ->select('j.id, j.title, j.status, j.is_featured, j.salary_min, j.salary_max, j.reject_reason, j.applies_count, j.created_at, j.category_id, j.city_id, j.description, c.name AS company_name, cat.name AS category_name, city.name AS city_name')
            ->join('companies c', 'c.id = j.company_id')
            ->join('categories cat', 'cat.id = j.category_id')
            ->join('cities city', 'city.id = j.city_id');

        $total = $builder->countAllResults(false);

        if ($status !== '') {
            $builder->where('j.status', $status);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('j.title', $search)
                ->orLike('c.name', $search)
                ->orLike('city.name', $search)
                ->orLike('cat.name', $search)
                ->groupEnd();
        }

        $filtered = $builder->countAllResults(false);
        $rows     = $builder
            ->orderBy('j.id', 'DESC')
            ->limit($length, $start)
            ->get()
            ->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    public function approveJob(int $adminId, int $jobId): void
    {
        $job = model(JobModel::class)->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        model(JobModel::class)->update($jobId, ['status' => 'active', 'reject_reason' => null]);
        $this->notificationService->notifyJobModeration((int) $job->employer_id, $jobId, $job->title, 'approved');
        $this->logAction($adminId, 'job_approved', ['job_id' => $jobId, 'title' => $job->title]);
    }

    public function rejectJob(int $adminId, int $jobId, string $reason): void
    {
        $job = model(JobModel::class)->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        $cleanReason = substr(trim($reason), 0, 255);
        model(JobModel::class)->update($jobId, ['status' => 'rejected', 'reject_reason' => $cleanReason]);
        $this->notificationService->notifyJobModeration((int) $job->employer_id, $jobId, $job->title, 'rejected', $cleanReason);
        $this->logAction($adminId, 'job_rejected', ['job_id' => $jobId, 'reason' => $cleanReason]);
    }

    public function toggleFeatureJob(int $adminId, int $jobId): bool
    {
        $job = model(JobModel::class)->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        $newVal = $job->is_featured ? 0 : 1;
        model(JobModel::class)->update($jobId, ['is_featured' => $newVal]);
        $this->logAction($adminId, 'job_feature_toggle', ['job_id' => $jobId, 'is_featured' => (bool) $newVal]);

        return (bool) $newVal;
    }

    /**
     * @param array<string, mixed> $input
     */
    public function updateJob(int $adminId, int $jobId, array $input): void
    {
        $job = model(JobModel::class)->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        model(JobModel::class)->update($jobId, [
            'title'       => trim((string) $input['title']),
            'category_id' => (int) $input['category_id'],
            'city_id'     => (int) $input['city_id'],
            'salary_min'  => $input['salary_min'] !== '' ? (int) $input['salary_min'] : null,
            'salary_max'  => $input['salary_max'] !== '' ? (int) $input['salary_max'] : null,
            'description' => trim((string) $input['description']),
        ]);

        $this->logAction($adminId, 'job_edited', ['job_id' => $jobId]);
    }

    public function deleteJob(int $adminId, int $jobId): void
    {
        $job = model(JobModel::class)->find($jobId);
        if (! $job instanceof JobEntity) {
            throw new ApiException('Job not found.', 404);
        }

        model(JobModel::class)->delete($jobId);
        $this->logAction($adminId, 'job_deleted', ['job_id' => $jobId, 'title' => $job->title]);
    }

    /**
     * Server-side DataTables response for companies.
     *
     * @return array<string, mixed>
     */
    public function dataTableCompanies(int $draw, int $start, int $length, string $search = ''): array
    {
        $db      = Database::connect();
        $builder = $db->table('companies c')
            ->select('c.id, c.name, c.industry, c.size, c.is_verified, c.created_at, u.email AS owner_email, city.name AS city_name')
            ->join('users u', 'u.id = c.user_id')
            ->join('cities city', 'city.id = c.city_id', 'left');

        $total = $builder->countAllResults(false);
        if ($search !== '') {
            $builder->groupStart()
                ->like('c.name', $search)
                ->orLike('u.email', $search)
                ->orLike('c.industry', $search)
                ->groupEnd();
        }
        $filtered = $builder->countAllResults(false);
        $rows     = $builder->orderBy('c.id', 'DESC')->limit($length, $start)->get()->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    public function toggleCompanyVerify(int $adminId, int $companyId): bool
    {
        $company = model(CompanyModel::class)->find($companyId);
        if ($company === null) {
            throw new ApiException('Company not found.', 404);
        }

        $newVal = $company->is_verified ? 0 : 1;
        model(CompanyModel::class)->update($companyId, ['is_verified' => $newVal]);
        $this->logAction($adminId, 'company_verify_toggle', ['company_id' => $companyId, 'is_verified' => (bool) $newVal]);

        return (bool) $newVal;
    }

    /**
     * Server-side DataTables response for payments.
     *
     * @return array<string, mixed>
     */
    public function dataTablePayments(int $draw, int $start, int $length, string $search = '', string $status = ''): array
    {
        $db      = Database::connect();
        $builder = $db->table('payments pay')
            ->select('pay.id, pay.razorpay_order_id, pay.razorpay_payment_id, pay.amount, pay.status, pay.created_at, u.name AS user_name, u.email AS user_email, p.name AS plan_name')
            ->join('users u', 'u.id = pay.user_id')
            ->join('plans p', 'p.id = pay.plan_id');

        $total = $builder->countAllResults(false);
        if ($status !== '') {
            $builder->where('pay.status', $status);
        }
        if ($search !== '') {
            $builder->groupStart()
                ->like('pay.razorpay_order_id', $search)
                ->orLike('pay.razorpay_payment_id', $search)
                ->orLike('u.email', $search)
                ->orLike('p.name', $search)
                ->groupEnd();
        }
        $filtered = $builder->countAllResults(false);
        $rows     = $builder->orderBy('pay.id', 'DESC')->limit($length, $start)->get()->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    /**
     * Export payments as RFC 4180 CSV with spreadsheet formula-injection neutralization.
     */
    public function exportPaymentsCsv(): string
    {
        $db   = Database::connect();
        $rows = $db->table('payments pay')
            ->select('pay.id, u.email, u.name, p.name AS plan_name, pay.razorpay_order_id, pay.razorpay_payment_id, pay.amount, pay.status, pay.created_at')
            ->join('users u', 'u.id = pay.user_id')
            ->join('plans p', 'p.id = pay.plan_id')
            ->orderBy('pay.id', 'DESC')
            ->get()
            ->getResultArray();

        $fp = fopen('php://temp', 'r+');
        fputcsv($fp, ['ID', 'Email', 'Name', 'Plan', 'Razorpay Order ID', 'Razorpay Payment ID', 'Amount (INR)', 'Status', 'Created At']);

        foreach ($rows as $row) {
            fputcsv($fp, [
                $row['id'],
                $this->csvSafe((string) $row['email']),
                $this->csvSafe((string) ($row['name'] ?? '')),
                $this->csvSafe((string) $row['plan_name']),
                $this->csvSafe((string) $row['razorpay_order_id']),
                $this->csvSafe((string) ($row['razorpay_payment_id'] ?? '')),
                $row['amount'],
                $row['status'],
                $row['created_at'],
            ]);
        }

        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);

        return $csv;
    }

    /**
     * Broadcast push/in-app notification to all users, seekers, employers, or city-wise.
     */
    public function sendBroadcast(int $adminId, string $audience, string $title, string $body, ?int $cityId = null): int
    {
        $db      = Database::connect();
        $builder = $db->table('users u')
            ->select('u.id')
            ->where('u.status', 'active')
            ->where('u.role !=', 'admin');

        if ($audience === 'seekers') {
            $builder->where('u.role', 'job_seeker');
        } elseif ($audience === 'employers') {
            $builder->where('u.role', 'employer');
        } elseif ($audience === 'city' && $cityId !== null && $cityId > 0) {
            $builder->join('seeker_profiles sp', 'sp.user_id = u.id', 'left')
                ->join('companies c', 'c.user_id = u.id', 'left')
                ->groupStart()
                    ->where('sp.city_id', $cityId)
                    ->orWhere('c.city_id', $cityId)
                ->groupEnd();
        }

        $users = $builder->get()->getResultArray();
        $count = 0;

        foreach ($users as $u) {
            $this->notificationService->send((int) $u['id'], $title, $body, 'broadcast', [
                'audience' => $audience,
                'city_id'  => $cityId,
            ]);
            $count++;
        }

        $this->logAction($adminId, 'push_broadcast', [
            'audience'   => $audience,
            'city_id'    => $cityId,
            'title'      => $title,
            'recipients' => $count,
        ]);

        return $count;
    }

    /**
     * Server-side DataTables response for admin activity logs.
     *
     * @return array<string, mixed>
     */
    public function dataTableLogs(int $draw, int $start, int $length, string $search = ''): array
    {
        $db      = Database::connect();
        $builder = $db->table('admin_logs al')
            ->select('al.id, al.action, al.details, al.created_at, u.name AS admin_name, u.email AS admin_email')
            ->join('users u', 'u.id = al.admin_id');

        $total = $builder->countAllResults(false);
        if ($search !== '') {
            $builder->groupStart()
                ->like('al.action', $search)
                ->orLike('u.email', $search)
                ->orLike('al.details', $search)
                ->groupEnd();
        }
        $filtered = $builder->countAllResults(false);
        $rows     = $builder->orderBy('al.id', 'DESC')->limit($length, $start)->get()->getResultArray();

        return [
            'draw'            => $draw,
            'recordsTotal'    => $total,
            'recordsFiltered' => $filtered,
            'data'            => $rows,
        ];
    }

    private function csvSafe(string $value): string
    {
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $value;
        }

        return $value;
    }
}
