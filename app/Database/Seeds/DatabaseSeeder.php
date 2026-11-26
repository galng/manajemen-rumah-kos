<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run()
    {
        $this->call(AdminUserSeeder::class);
        $this->call(FacilitySeeder::class);
        $this->call(ExpenseCategorySeeder::class);
        $this->call(SettingsSeeder::class);
        $this->call(DemoSeeder::class);
    }
}
