<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'Admin Warehouse',
                'email' => 'admin@warehouse.local',
                'password' => bcrypt('password'),
            ]
        );

        $this->call(AssetWarehouseProductSeeder::class);
    }
}
