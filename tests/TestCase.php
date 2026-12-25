<?php

namespace Tests;

use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Context;
use JMac\Testing\Traits\AdditionalAssertions;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use AdditionalAssertions;
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    /**
     * Sign in, and work in the user's team. Factories then create records in it.
     */
    public function actingAsUser(User $user): static
    {
        Auth::login($user);

        $user->currentTeam?->makeCurrent();

        return $this;
    }

    public function actingAsRandomUser(array $attributes = []): static
    {
        return $this->actingAsUser(User::factory()->create($attributes));
    }

    /**
     * Sign in as someone who owns a team.
     */
    public function actingAsUserWithTeam(array $attributes = []): static
    {
        return $this->actingAsUser(User::factory()->withTeam()->create($attributes));
    }

    /**
     * Sign in as a member of a new team who has only the given permissions.
     */
    public function actingAsMember(string ...$permissions): static
    {
        // Otherwise the new role would be created in the team of the previous user.
        Context::forget('team_id');

        return $this->actingAsUser(User::factory()->memberOf(Team::factory()->create(), $permissions)->create());
    }

    public function actingAsSuperAdmin(): static
    {
        return $this->actingAsRandomUser(['is_super_admin' => true]);
    }

    public function actingAsSuperAdminWithTeam(): static
    {
        return $this->actingAsUserWithTeam(['is_super_admin' => true]);
    }
}
