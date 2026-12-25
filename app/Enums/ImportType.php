<?php

namespace App\Enums;

use App\Models\Diocese;
use App\Imports\SheetImport;
use App\Imports\ChurchesImport;
use App\Imports\SchedulesImport;

/**
 * What can be imported from a spreadsheet. Each type has an example file in
 * resources/import-templates.
 */
enum ImportType: string
{
    case Churches = 'churches';
    case Schedules = 'schedules';

    /**
     * @param  ?Diocese  $diocese  Limits the import to one diocese.
     */
    public function importer(?Diocese $diocese): SheetImport
    {
        return match ($this) {
            self::Churches => new ChurchesImport($diocese),
            self::Schedules => new SchedulesImport($diocese),
        };
    }

    public function templatePath(): string
    {
        return resource_path("import-templates/{$this->value}.csv");
    }
}
