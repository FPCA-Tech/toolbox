<?php

namespace Database\Seeders;

use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        User::query()->firstOrCreate(
            ['username' => 'admin'],
            [
                'name' => 'FPCA Tech Admin',
                'email' => 'admin@fpca.tech',
                'role' => 'admin',
                'password' => 'password',
            ],
        );

        SiteSetting::query()->firstOrCreate(
            ['setting_key' => 'last_youtube_worship_services_sync'],
            ['setting_value' => '0'],
        );
    }
}
