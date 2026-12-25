<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Each table, with its column that refers to another one.
     */
    private const array REFERENCES = [
        'parishes' => ['diocese_id', 'dioceses'],
        'sub_parishes' => ['parish_id', 'parishes'],
        'priests' => ['parish_id', 'parishes'],
        'churches' => ['priest_id', 'priests'],
    ];

    public function up(): void
    {
        foreach (self::REFERENCES as $table => [$column, $parent]) {
            $this->whereMissing($table, $column, $parent)->update([$column => null]);

            Schema::table($table, function (Blueprint $table) use ($column, $parent) {
                $table->foreign($column)->references('id')->on($parent)->nullOnDelete();
            });
        }

        // The database can't check columns that refer to different tables.
        foreach (['parish' => 'parishes', 'subParish' => 'sub_parishes'] as $type => $parent) {
            $this->whereMissing('churches', 'parishable_id', $parent)
                ->where('parishable_type', $type)
                ->update(['parishable_type' => null, 'parishable_id' => null]);
        }

        foreach (['church' => 'churches', 'diocese' => 'dioceses'] as $type => $parent) {
            $this->whereMissing('schedule_overrides', 'scope_id', $parent)
                ->where('scope_type', $type)
                ->delete();
        }
    }

    public function down(): void
    {
        foreach (self::REFERENCES as $table => [$column]) {
            Schema::table($table, fn (Blueprint $table) => $table->dropForeign([$column]));
        }
    }

    /**
     * Find the rows that refer to a record that doesn't exist any more.
     */
    private function whereMissing(string $table, string $column, string $parent): Builder
    {
        return DB::table($table)->whereNotNull($column)->whereNotIn($column, DB::table($parent)->select('id'));
    }
};
