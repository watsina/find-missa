<?php

namespace App\Models\Concerns;

use App\Models\Team;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use App\Models\UserActionLog;
use Illuminate\Support\Facades\Auth;

/**
 * Saves who created, changed or deleted a record.
 */
trait RecordsUserActions
{
    protected static function bootRecordsUserActions(): void
    {
        static::created(fn (self $model) => $model->recordAction('created', after: $model->getAttributes()));
        static::updated(fn (self $model) => $model->recordAction('updated', $model->getPrevious(), $model->getChanges()));
        static::deleted(fn (self $model) => $model->recordAction('deleted', before: $model->getAttributes()));
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    private function recordAction(string $name, array $before = [], array $after = []): void
    {
        // Hidden attributes are secrets, such as password hashes.
        $ignored = [...$this->getHidden(), 'created_at', 'updated_at'];

        $before = Arr::except($before, $ignored);
        $after = Arr::except($after, $ignored);

        if (! $before && ! $after) {
            return;
        }

        UserActionLog::create([
            'event_id' => Str::ulid(),
            'name' => $name,
            'entity_type' => $this->getMorphClass(),
            'entity_id' => $this->getKey(),
            // Logging in happens before a team is chosen for the request.
            'team_id' => Team::currentId() ?? Auth::user()?->current_team_id,
            'user_id' => Auth::id(),
            'before' => $before ?: null,
            'after' => $after ?: null,
            'occurred_at' => now(),
        ]);
    }
}
