<?php

namespace App\Http\Controllers;

use App\Models\Diocese;
use App\Enums\ImportType;
use Illuminate\Http\JsonResponse;
use App\Http\Requests\ImportRequest;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Authorize('data.import')]
class ImportController extends Controller
{
    /**
     * Download an example file.
     */
    public function show(ImportType $type): BinaryFileResponse
    {
        return response()->download($type->templatePath(), "{$type->value}-template.csv");
    }

    /**
     * Import churches or schedules, for the whole country or for one diocese.
     */
    public function store(ImportRequest $request, ImportType $type): JsonResponse
    {
        $import = $type->importer(Diocese::find($request->validated('diocese_id')));
        $import->import($request->file('file'));

        return response()->json([
            'added' => $import->added,
            'updated' => $import->updated,
            'existing' => $import->existing,
        ]);
    }
}
