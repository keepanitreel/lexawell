<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Database\Seeders\AgentToolSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class InstallCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:install';

    /**
     * @var string
     */
    protected $description = 'Set up the first user, team, and seed default agents and tools';

    public function handle(): int
    {
        if (User::count() > 0) {
            $this->warn('Application is already installed. Users exist in the database.');

            return self::FAILURE;
        }

        $this->info('Welcome to Supportable! Let\'s set up your account.');
        $this->newLine();

        $name = text(
            label: 'Your name',
            required: true,
        );

        $email = text(
            label: 'Email address',
            required: true,
            validate: fn (string $value) => filter_var($value, FILTER_VALIDATE_EMAIL) ? null : 'Please enter a valid email address.',
        );

        $password = password(
            label: 'Password',
            required: true,
            hint: 'Minimum 8 characters.',
            validate: fn (string $value) => mb_strlen($value) >= 8 ? null : 'Password must be at least 8 characters.',
        );

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $user->forceFill(['email_verified_at' => now()])->save();

        $teamName = text(
            label: 'Team name',
            default: $name.'\'s Team',
            required: true,
        );

        $team = Team::create([
            'name' => $teamName,
            'personal_team' => true,
            'plan' => 'pro',
        ]);

        $team->users()->attach($user->id, ['role' => 'owner']);

        $this->newLine();
        $this->info('Seeding default tools and agents...');

        // Seed tools and agents with team context
        $this->seedForTeam($user, $team);

        $this->newLine();
        $this->components->info('Installation complete!');
        $this->line("  User:  {$user->email}");
        $this->line("  Team:  {$team->name}");
        $this->newLine();

        return self::SUCCESS;
    }

    private function seedForTeam(User $user, Team $team): void
    {
        // Set auth context so BelongsToTeam trait auto-assigns team_id
        auth()->login($user);
        session(['current_team_id' => $team->id]);

        (new AgentToolSeeder)->run();

        auth()->logout();
    }
}
