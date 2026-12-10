<?php

namespace Database\Seeders;

use App\Models\Email;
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
        // Testnutzer (idempotent, damit db:seed mehrfach laufen kann)
        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => Hash::make('password'),
            ]
        );

        User::firstOrCreate(
            ['email' => 'robert.hofer.zuerich@bluewin.ch'],
            [
                'name' => 'Robert Hofer',
                'password' => Hash::make('password'),
            ]
        );

        // Generiert 15 Test-E-Mails nur in Dev-Umgebungen (mit Faker)
        if (Email::count() === 0 && function_exists('fake')) {
            Email::factory(15)->create();
        }
    }
}
