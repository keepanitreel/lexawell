<?php

namespace Database\Seeders;

use App\Models\Team;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $user = User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt('password'),
                'email_verified_at' => now(),
            ],
        );

        if ($user->teams()->count() === 0) {
            $team = Team::create(['name' => 'Test Team']);
            $user->teams()->attach($team, ['role' => 'owner']);
        }

        $this->call(AgentToolSeeder::class);
    }
}
