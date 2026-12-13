<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class SkillsSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $skills = [
            'Driving (LMV)',
            'Driving (HMV)',
            'Two-Wheeler Riding',
            'Google Maps Navigation',
            'Parcel Delivery',
            'Cash Handling',
            'Customer Service',
            'Field Sales',
            'Retail Sales',
            'Security Patrol',
            'CCTV Monitoring',
            'Office Administration',
            'MS Excel',
            'MS Word',
            'Data Entry',
            'Fast Typing',
            'Telecalling',
            'Tally Prime',
            'GST Billing',
            'Reception Desk',
            'Indian Cooking',
            'Kitchen Helper',
            'Electrical Wiring',
            'AC Repair',
            'Plumbing',
            'Carpentry',
            'Housekeeping',
            'Warehouse Packing',
            'Inventory Management',
            'Beautician',
            'Tailoring',
            'Bike Mechanic',
        ];

        foreach ($skills as $name) {
            $exists = $this->db->table('skills')->where('name', $name)->get()->getRowArray();
            if ($exists === null) {
                $this->db->table('skills')->insert([
                    'name'        => $name,
                    'category_id' => null,
                    'is_active'   => 1,
                    'created_at'  => $now,
                    'updated_at'  => $now,
                ]);
            }
        }
    }
}
