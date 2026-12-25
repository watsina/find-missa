<?php

namespace App\Enums;

/**
 * What an override does with the usual times: cancel them, or move them.
 */
enum ScheduleAction: string
{
    case Exclude = 'exclude';
    case Modify = 'modify';
}
