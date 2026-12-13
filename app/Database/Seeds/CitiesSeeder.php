<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CitiesSeeder extends Seeder
{
    public function run()
    {
        $now = date('Y-m-d H:i:s');

        $cities = [
            ['name' => 'Delhi', 'state' => 'Delhi'],
            ['name' => 'Mumbai', 'state' => 'Maharashtra'],
            ['name' => 'Bengaluru', 'state' => 'Karnataka'],
            ['name' => 'Hyderabad', 'state' => 'Telangana'],
            ['name' => 'Chennai', 'state' => 'Tamil Nadu'],
            ['name' => 'Pune', 'state' => 'Maharashtra'],
            ['name' => 'Kolkata', 'state' => 'West Bengal'],
            ['name' => 'Ahmedabad', 'state' => 'Gujarat'],
            ['name' => 'Jaipur', 'state' => 'Rajasthan'],
            ['name' => 'Lucknow', 'state' => 'Uttar Pradesh'],
            ['name' => 'Surat', 'state' => 'Gujarat'],
            ['name' => 'Kanpur', 'state' => 'Uttar Pradesh'],
            ['name' => 'Nagpur', 'state' => 'Maharashtra'],
            ['name' => 'Indore', 'state' => 'Madhya Pradesh'],
            ['name' => 'Thane', 'state' => 'Maharashtra'],
            ['name' => 'Bhopal', 'state' => 'Madhya Pradesh'],
            ['name' => 'Visakhapatnam', 'state' => 'Andhra Pradesh'],
            ['name' => 'Patna', 'state' => 'Bihar'],
            ['name' => 'Vadodara', 'state' => 'Gujarat'],
            ['name' => 'Ghaziabad', 'state' => 'Uttar Pradesh'],
            ['name' => 'Ludhiana', 'state' => 'Punjab'],
            ['name' => 'Agra', 'state' => 'Uttar Pradesh'],
            ['name' => 'Nashik', 'state' => 'Maharashtra'],
            ['name' => 'Faridabad', 'state' => 'Haryana'],
            ['name' => 'Meerut', 'state' => 'Uttar Pradesh'],
            ['name' => 'Rajkot', 'state' => 'Gujarat'],
            ['name' => 'Varanasi', 'state' => 'Uttar Pradesh'],
            ['name' => 'Chandigarh', 'state' => 'Chandigarh'],
            ['name' => 'Coimbatore', 'state' => 'Tamil Nadu'],
            ['name' => 'Kochi', 'state' => 'Kerala'],
        ];

        foreach ($cities as $city) {
            $exists = $this->db->table('cities')
                ->where('name', $city['name'])
                ->get()
                ->getRowArray();

            if ($exists === null) {
                $this->db->table('cities')->insert([
                    'name'       => $city['name'],
                    'state'      => $city['state'],
                    'is_active'  => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
