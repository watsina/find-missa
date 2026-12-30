<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\SubParish;
use PhpOffice\PhpSpreadsheet\IOFactory;

test('it exports every church on a sheet for its diocese', function () {
    $this->actingAsMember('data.export');

    $parish = Parish::factory()->for(Diocese::factory()->create(['name' => 'Kampala: North/South, a name that is too long']))->create(['name' => 'Ntinda']);
    $churches = Church::factory()->for($parish, 'parishable');
    $churches->create(['name' => 'B', 'contact_phone' => '+256700000000']);
    $churches->create(['name' => 'A', 'district' => '=1+1']);
    SubParish::factory()->for($parish)->create(['name' => 'Bukoto']);
    Diocese::factory()->create(['name' => 'Gulu']);

    $path = $this->get(route('churches-export'))->assertDownload()->getFile()->getPathname();
    $workbook = IOFactory::load($path);

    expect($workbook->getSheetNames())->toBe(['Dioceses', 'Gulu', 'Kampala  North South, a name th'])
        ->and($workbook->getSheet(0)->toArray())->toHaveCount(3);

    $rows = $workbook->getSheet(2)->toArray();

    expect(array_map(fn (array $row) => [$row[2], $row[3], $row[4], $row[7], $row[12]], $rows))->toMatchArray([
        1 => ['Ntinda', null, 'A', '=1+1', $rows[1][12]],
        2 => ['Ntinda', null, 'B', $rows[2][7], '+256700000000'],
        3 => ['Ntinda', 'Bukoto', null, $rows[3][7], null],
    ]);
});

test('it needs permission', function () {
    $this->actingAsMember('data.import');

    $this->getJson(route('churches-export'))->assertForbidden();
});
