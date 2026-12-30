<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Model;

abstract class Controller
{
    /**
     * Get how many records the user wants on a page, 100 at most.
     */
    protected function getItemsPerPage(Request $request): int
    {
        return max(1, min($request->integer('itemsPerPage', 20), 100));
    }

    /**
     * Load the lists of a record that the user may see.
     *
     * @param  array<string, class-string<Model>>  $lists  Relations, each with the model of its records.
     */
    protected function loadVisible(Model $record, array $lists): void
    {
        $record->load(array_keys(array_filter($lists, fn (string $model) => Gate::allows('viewAny', $model))));
    }
}
