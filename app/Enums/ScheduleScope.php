<?php

namespace App\Enums;

use App\Models\Church;
use App\Models\Diocese;

/**
 * What an override applies to.
 */
enum ScheduleScope: string
{
    case Church = 'church';
    case Diocese = 'diocese';

    /**
     * @return class-string<Church|Diocese>
     */
    public function modelClass(): string
    {
        return match ($this) {
            self::Church => Church::class,
            self::Diocese => Diocese::class,
        };
    }
}
