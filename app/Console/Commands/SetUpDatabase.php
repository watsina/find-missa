<?php

namespace App\Console\Commands;

use App\Models\Team;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Database\Seeders\HolidaySeeder;

/**
 * Only adds what is missing, so it's safe to run at every start. The email
 * address is only used while there's no super admin, because they may change
 * theirs later.
 */
class SetUpDatabase extends Command
{
    protected $signature = 'db:setup
        {email=info@findmissa.org : The email address of the super admin}
        {country=Uganda : The country of the team}';

    protected $description = 'Prepare a new installation: add a super admin, the team of a country and the common feasts';

    public function handle(): int
    {
        ['email' => $email, 'country' => $country] = $this->arguments();

        DB::transaction(function () use ($email, $country) {
            $admin = User::firstWhere('is_super_admin', true);
            $user = $admin ?? $this->addSuperAdmin($email);

            $team = Team::firstOrCreate(
                ['country' => $country],
                ['name' => "Team {$country}", 'user_id' => $user->id],
            );

            if (! $user->currentTeam) {
                $user->switchTeam($team);
            }

            $this->callSilently('db:seed', ['--class' => HolidaySeeder::class, '--force' => true]);

            $this->report("Super admin {$user->email}", ! $admin);
            $this->report("Team for {$country}", $team->wasRecentlyCreated);
        });

        return self::SUCCESS;
    }

    protected function addSuperAdmin(string $email): User
    {
        // Someone who was deleted still has their email address, and stays deleted.
        $user = User::withTrashed()->firstOrCreate(['email' => $email], ['name' => 'Admin']);
        $user->forceFill(['is_super_admin' => true])->save();

        if ($user->wasRecentlyCreated) {
            $this->components->info('Choose a password with "Forgot your password?" on the login page.');
        }

        return $user;
    }

    protected function report(string $record, bool $isNew): void
    {
        $this->components->twoColumnDetail($record, $isNew ? 'added' : 'exists already');
    }
}
