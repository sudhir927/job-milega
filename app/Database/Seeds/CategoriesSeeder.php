<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CategoriesSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $categories = [
            ['name' => 'Driver', 'icon' => 'bi-car-front', 'sort_order' => 1],
            ['name' => 'Delivery', 'icon' => 'bi-bicycle', 'sort_order' => 2],
            ['name' => 'Sales', 'icon' => 'bi-graph-up-arrow', 'sort_order' => 3],
            ['name' => 'Security Guard', 'icon' => 'bi-shield-check', 'sort_order' => 4],
            ['name' => 'Office Assistant', 'icon' => 'bi-briefcase', 'sort_order' => 5],
            ['name' => 'Cook', 'icon' => 'bi-cup-hot', 'sort_order' => 6],
            ['name' => 'Electrician', 'icon' => 'bi-lightning-charge', 'sort_order' => 7],
            ['name' => 'Telecaller', 'icon' => 'bi-telephone', 'sort_order' => 8],
            ['name' => 'Data Entry', 'icon' => 'bi-keyboard', 'sort_order' => 9],
            ['name' => 'Accountant', 'icon' => 'bi-calculator', 'sort_order' => 10],
            ['name' => 'Receptionist', 'icon' => 'bi-person-badge', 'sort_order' => 11],
            ['name' => 'Helper', 'icon' => 'bi-people', 'sort_order' => 12],
            ['name' => 'Warehouse', 'icon' => 'bi-box-seam', 'sort_order' => 13],
            ['name' => 'Beautician', 'icon' => 'bi-stars', 'sort_order' => 14],
            ['name' => 'Plumber', 'icon' => 'bi-wrench', 'sort_order' => 15],
            ['name' => 'Carpenter', 'icon' => 'bi-hammer', 'sort_order' => 16],
            ['name' => 'Housekeeping', 'icon' => 'bi-house-check', 'sort_order' => 17],
            ['name' => 'Tailor', 'icon' => 'bi-scissors', 'sort_order' => 18],
            ['name' => 'Mechanic', 'icon' => 'bi-tools', 'sort_order' => 19],
            ['name' => 'Field Executive', 'icon' => 'bi-geo-alt', 'sort_order' => 20],
        ];

        foreach ($categories as $category) {
            $exists = $this->db->table('categories')
                ->where('name', $category['name'])
                ->get()
                ->getRowArray();

            if ($exists === null) {
                $this->db->table('categories')->insert([
                    'name'       => $category['name'],
                    'icon'       => $category['icon'],
                    'is_active'  => 1,
                    'sort_order' => $category['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
