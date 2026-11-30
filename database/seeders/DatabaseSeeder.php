<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PlanSeeder::class);

        User::updateOrCreate(['email' => env('SUPER_ADMIN_EMAIL', 'admin@escobarnet.test')], [
            'name' => 'Escobar Net',
            'password' => env('SUPER_ADMIN_PASSWORD', 'password'),
            'role' => UserRole::SuperAdmin,
            'email_verified_at' => now(),
        ]);

        if (app()->environment(['local', 'testing']) || env('SEED_DEMO', false)) {
            $this->call(DemoSeeder::class);
        }
    }
}
