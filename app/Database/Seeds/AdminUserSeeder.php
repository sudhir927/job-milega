<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run()
    {
        $now   = date('Y-m-d H:i:s');
        $phone = '9999999999';

        $exists = $this->db->table('users')->where('phone', $phone)->get()->getRowArray();
        if ($exists !== null) {
            return;
        }

        $this->db->table('users')->insert([
            'role'          => 'admin',
            'name'          => 'JobSathi Admin',
            'phone'         => $phone,
            'email'         => 'admin@jobsathi.in',
            'password'      => password_hash('Admin@123', PASSWORD_BCRYPT),
            'status'        => 'active',
            'last_login_at' => null,
            'created_at'    => $now,
            'updated_at'    => $now,
        ]);
    }
}
