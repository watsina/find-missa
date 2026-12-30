<?php

namespace Database\Factories;

use App\Models\Role;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use PragmaRX\Google2FA\Google2FA;
use Illuminate\Support\Facades\Hash;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the user has turned on two-factor authentication.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => Fortify::currentEncrypter()->encrypt(app(Google2FA::class)->generateSecretKey()),
            'two_factor_confirmed_at' => now(),
        ]);
    }

    /**
     * Indicate that the user should own a team and have it set as current.
     */
    public function withTeam(): static
    {
        return $this->afterCreating(function (User $user) {
            $team = Team::factory()->create(['user_id' => $user->id]);
            $team->members()->attach($user);
            $user->update(['current_team_id' => $team->id]);
        });
    }

    /**
     * Make the user a member of the team, with a role that has the given permissions.
     *
     * @param  array<int, string>  $permissions
     */
    public function memberOf(Team $team, array $permissions = []): static
    {
        return $this
            ->state(['current_team_id' => $team->id])
            ->afterCreating(function (User $user) use ($team, $permissions) {
                $team->members()->attach($user);

                $role = Role::factory()->forTeam($team)->create();
                $role->syncPermissions($permissions);
                $user->roles()->attach($role);
            });
    }
}
