<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call('AdminUserSeeder');
        $this->call('CitiesSeeder');
        $this->call('CategoriesSeeder');
        $this->call('SkillsSeeder');
        $this->call('PlansSeeder');
        $this->call('SettingsSeeder');
    }
}
