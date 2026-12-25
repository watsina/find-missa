<?php

namespace App\Models;

use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use App\Models\Concerns\HasRoles;
use App\Models\Concerns\HasTeams;
use Laravel\Sanctum\HasApiTokens;
use App\Models\Concerns\HasProfilePhoto;
use Illuminate\Notifications\Notifiable;
use App\Models\Concerns\RecordsUserActions;
use Illuminate\Database\Eloquent\SoftDeletes;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use HasRoles;
    use HasTeams;
    use Notifiable;
    use RecordsUserActions;
    use Searchable;
    use SoftDeletes;
    use TwoFactorAuthenticatable;

    /**
     * Whether someone is a super admin is only set on the server.
     */
    protected $guarded = ['is_super_admin'];

    protected $hidden = [
        'password',
        'is_super_admin',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    protected $appends = ['profile_photo_url', 'two_factor_enabled', 'is_admin'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_super_admin' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        // A super admin adds people without a password. They choose their own
        // with "Forgot your password?".
        static::creating(function (User $user): void {
            $user->password ??= Str::password();
        });
    }

    /**
     * Get what people can search for.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return $this->only('name', 'email');
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function twoFactorEnabled(): Attribute
    {
        return Attribute::get(fn () => $this->hasEnabledTwoFactorAuthentication());
    }

    /**
     * @return Attribute<bool, never>
     */
    protected function isAdmin(): Attribute
    {
        return Attribute::get(fn () => (bool) $this->is_super_admin);
    }

    /**
     * Get what the frontend needs to know about the signed-in user.
     *
     * @return array<string, mixed>
     */
    public function info(): array
    {
        return [
            'user' => $this->withoutRelations()->toArray(),
            'current_team' => $this->currentTeam?->toArray(),
            'all_teams' => $this->allTeams()->toArray(),
            'permissions' => $this->permissions()->toArray(),
        ];
    }
}
