<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@example.com')],
            [
                'name' => env('ADMIN_NAME', 'Владелец автосервиса'),
                'password' => Hash::make(env('ADMIN_PASSWORD', 'change-me-now')),
            ],
        );

        if (app()->environment('local')) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
