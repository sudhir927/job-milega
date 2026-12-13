<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $settings = [
            'auto_approve_jobs'  => '0',
            'support_phone'      => '+919999999999',
            'app_min_version'    => '1.0.0',
            'app_latest_version' => '1.0.0',
            'maintenance_mode'   => '0',
        ];

        foreach ($settings as $key => $value) {
            $exists = $this->db->table('settings')->where('key', $key)->get()->getRowArray();
            if ($exists === null) {
                $this->db->table('settings')->insert([
                    'key'        => $key,
                    'value'      => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
