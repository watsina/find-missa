<?php

namespace App\Models;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TeamInvitation extends Model
{
    use BelongsToTeam;

    /** @use HasFactory<\Database\Factories\TeamInvitationFactory> */
    use HasFactory;

    /**
     * How long the link in the email works. Inviting someone again sends a new one.
     */
    public const int VALID_FOR_DAYS = 7;

    protected $guarded = [];

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * The account that already uses the invited address, if there is one.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'email', 'email');
    }

    /**
     * Get the link to the page where the invitation is accepted. That page
     * uses the same signature to call the API.
     */
    public function acceptUrl(): string
    {
        $apiUrl = URL::temporarySignedRoute(
            'invitations.show',
            now()->addDays(self::VALID_FOR_DAYS),
            ['invitation' => $this],
            absolute: false,
        );

        return url("invitations/{$this->id}").'?'.parse_url($apiUrl, PHP_URL_QUERY);
    }

    public function accept(User $user): void
    {
        DB::transaction(function () use ($user) {
            $this->team->members()->syncWithoutDetaching($user);
            $user->roles()->syncWithoutDetaching($this->role()->pluck('id'));
            $user->switchTeam($this->team);

            $this->delete();
        });
    }
}
