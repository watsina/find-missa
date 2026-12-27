<?php

use App\Models\Church;
use App\Models\Parish;
use App\Models\Diocese;
use App\Models\SpecialDay;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('records that refer to a deleted one are repaired first', function () {
    $migration = require database_path('migrations/2026_12_26_000003_add_missing_foreign_keys.php');
    $migration->down();

    $church = Church::factory()->for(Parish::factory(), 'parishable')->create();
    $orphan = Church::factory()->create(['parishable_type' => 'subParish', 'parishable_id' => 999, 'priest_id' => 999]);
    $parish = Parish::factory()->create(['diocese_id' => 999]);
    $kept = SpecialDay::factory()->at($church)->create();
    SpecialDay::factory()->at($church)->create(['scope_type' => 'diocese', 'scope_id' => 999]);

    $migration->up();

    expect($orphan->fresh())->parishable_id->toBeNull()->parishable_type->toBeNull()->priest_id->toBeNull()
        ->and($parish->fresh()->diocese_id)->toBeNull()
        ->and($church->fresh()->parishable_id)->toBe($church->parishable_id)
        ->and(SpecialDay::pluck('id')->all())->toBe([$kept->id]);
});

test('deleting a diocese keeps its parishes', function () {
    $parish = Parish::factory()->for(Diocese::factory())->create();

    DB::table('dioceses')->delete();

    expect($parish->fresh()->diocese_id)->toBeNull()
        ->and(Schema::getForeignKeys('churches'))->toHaveCount(1);
});
