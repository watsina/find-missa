<?php

namespace App\Http\Controllers;

use App\Exports\ChurchesExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Routing\Attributes\Controllers\Authorize;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

#[Authorize('data.export')]
class ExportChurchesController extends Controller
{
    public function __invoke(): BinaryFileResponse
    {
        return Excel::download(new ChurchesExport, 'churches-'.today()->toDateString().'.xlsx');
    }
}
