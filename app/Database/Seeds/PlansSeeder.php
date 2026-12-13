<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PlansSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $plans = [
            [
                'name'                 => 'Free',
                'for_role'             => 'employer',
                'price'                => '0.00',
                'duration_days'        => 30,
                'job_posts_limit'      => 1,
                'contact_unlock_limit' => 5,
                'featured_limit'       => 0,
                'is_active'            => 1,
            ],
            [
                'name'                 => 'Basic',
                'for_role'             => 'employer',
                'price'                => '499.00',
                'duration_days'        => 30,
                'job_posts_limit'      => 5,
                'contact_unlock_limit' => 25,
                'featured_limit'       => 0,
                'is_active'            => 1,
            ],
            [
                'name'                 => 'Pro',
                'for_role'             => 'employer',
                'price'                => '1299.00',
                'duration_days'        => 60,
                'job_posts_limit'      => 15,
                'contact_unlock_limit' => 100,
                'featured_limit'       => 3,
                'is_active'            => 1,
            ],
            [
                'name'                 => 'Premium',
                'for_role'             => 'employer',
                'price'                => '2999.00',
                'duration_days'        => 90,
                'job_posts_limit'      => 50,
                'contact_unlock_limit' => 500,
                'featured_limit'       => 10,
                'is_active'            => 1,
            ],
        ];

        foreach ($plans as $plan) {
            $exists = $this->db->table('plans')
                ->where('name', $plan['name'])
                ->where('for_role', $plan['for_role'])
                ->get()
                ->getRowArray();

            if ($exists === null) {
                $plan['created_at'] = $now;
                $plan['updated_at'] = $now;
                $this->db->table('plans')->insert($plan);
            }
        }
    }
}
