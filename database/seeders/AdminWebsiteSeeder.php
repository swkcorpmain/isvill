<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminWebsiteSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'website@pesantren.test'],
            [
                'name' => 'Admin Website',
                'password' => 'password',
                'role' => User::ROLE_ADMIN_WEBSITE,
                'phone' => '0816666666',
                'is_active' => true,
            ]
        );
    }
}
