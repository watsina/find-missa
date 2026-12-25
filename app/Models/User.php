<?php

namespace App\Models;

use Illuminate\Support\Str;
use Laravel\Scout\Searchable;
use App\Models\Concerns\HasRoles;
use App\Models\Concerns\HasTeams;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;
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
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $guarded = ['is_super_admin'];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'is_super_admin',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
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

    public static function booted()
    {
        static::creating(function ($user) {
            if (blank($user->password)) {
                $user->password = Hash::make(Str::random(10));
            }
        });
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array
     */
    public function toSearchableArray()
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
