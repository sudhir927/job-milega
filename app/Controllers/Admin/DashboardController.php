<?php

namespace App\Controllers\Admin;

use Config\Database;

/**
 * Admin panel dashboard with KPIs, Chart.js analytics, pending jobs, and recent activity.
 */
class DashboardController extends AdminBaseController
{
    public function index(): string
    {
        $stats = $this->adminService->getDashboardStats();
        $db    = Database::connect();

        $pendingJobs = $db->table('jobs j')
            ->select('j.id, j.title, j.created_at, c.name AS company_name, city.name AS city_name')
            ->join('companies c', 'c.id = j.company_id')
            ->join('cities city', 'city.id = j.city_id')
            ->where('j.status', 'pending')
            ->orderBy('j.id', 'DESC')
            ->limit(5)
            ->get()
            ->getResultArray();

        $recentLogs = $db->table('admin_logs al')
            ->select('al.action, al.created_at, u.email AS admin_email')
            ->join('users u', 'u.id = al.admin_id')
            ->orderBy('al.id', 'DESC')
            ->limit(6)
            ->get()
            ->getResultArray();

        return view('admin/dashboard', [
            'pageTitle'   => 'Dashboard',
            'stats'       => $stats,
            'pendingJobs' => $pendingJobs,
            'recentLogs'  => $recentLogs,
        ]);
    }
}
