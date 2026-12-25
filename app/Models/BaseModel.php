<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTeam;
use Illuminate\Database\Eloquent\Model;
use App\Models\Concerns\RecordsUserActions;

/**
 * A record that belongs to a team, and whose changes are in the activity log.
 */
abstract class BaseModel extends Model
{
    use BelongsToTeam;
    use RecordsUserActions;

    protected $guarded = [];
}
