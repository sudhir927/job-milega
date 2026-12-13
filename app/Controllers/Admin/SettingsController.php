<?php

namespace App\Controllers\Admin;

use App\Models\CityModel;
use App\Models\SettingModel;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Admin Settings, Push Notification Broadcast, and Admin Activity Logs.
 */
class SettingsController extends AdminBaseController
{
    public function index(): string
    {
        $model = model(SettingModel::class);

        return view('admin/settings', [
            'pageTitle' => 'Settings',
            'settings'  => [
                'auto_approve_jobs'  => $model->getValue('auto_approve_jobs', '0'),
                'support_phone'      => $model->getValue('support_phone', '+919999999999'),
                'app_min_version'    => $model->getValue('app_min_version', '1.0.0'),
                'app_latest_version' => $model->getValue('app_latest_version', '1.0.0'),
                'maintenance_mode'   => $model->getValue('maintenance_mode', '0'),
            ],
        ]);
    }

    public function save(): RedirectResponse
    {
        $model = model(SettingModel::class);

        $values = [
            'auto_approve_jobs'  => $this->request->getPost('auto_approve_jobs') ? '1' : '0',
            'support_phone'      => trim((string) $this->request->getPost('support_phone')),
            'app_min_version'    => trim((string) $this->request->getPost('app_min_version')),
            'app_latest_version' => trim((string) $this->request->getPost('app_latest_version')),
            'maintenance_mode'   => $this->request->getPost('maintenance_mode') ? '1' : '0',
        ];

        foreach ($values as $key => $val) {
            $model->setValue($key, $val);
        }

        $this->adminService->logAction($this->adminId(), 'settings_updated', $values);

        return redirect()->to('/admin/settings')->with('success', 'Platform settings updated.');
    }

    public function broadcastForm(): string
    {
        return view('admin/broadcast', [
            'pageTitle' => 'Push Broadcast',
            'cities'    => model(CityModel::class)->where('is_active', 1)->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function sendBroadcast(): RedirectResponse
    {
        $audience = (string) $this->request->getPost('audience');
        $title    = trim((string) $this->request->getPost('title'));
        $body     = trim((string) $this->request->getPost('body'));
        $cityId   = (int) ($this->request->getPost('city_id') ?? 0);

        if (! in_array($audience, ['all', 'seekers', 'employers', 'city'], true) || $title === '' || $body === '') {
            return redirect()->back()->withInput()->with('error', 'Audience, title, and message body are required.');
        }

        if ($audience === 'city' && $cityId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Please select a city for city-wise broadcast.');
        }

        $sent = $this->adminService->sendBroadcast($this->adminId(), $audience, $title, $body, $cityId ?: null);

        return redirect()->to('/admin/broadcast')->with('success', "Broadcast queued/sent to {$sent} user(s).");
    }

    public function logs(): string
    {
        return view('admin/logs', ['pageTitle' => 'Admin Activity Logs']);
    }

    public function logsDatatable(): ResponseInterface
    {
        $dt = $this->dataTableParams();

        return $this->json($this->adminService->dataTableLogs(
            $dt['draw'],
            $dt['start'],
            $dt['length'],
            $dt['search']
        ));
    }
}
