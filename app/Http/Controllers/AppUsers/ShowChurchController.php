<?php

namespace App\Http\Controllers\AppUsers;

use App\Models\Church;
use App\View\PageMeta;
use App\Calendar\ChurchTimetable;
use App\Http\Controllers\Controller;
use App\Http\Resources\PublicChurchResource;

class ShowChurchController extends Controller
{
    public function __invoke(Church $church): PublicChurchResource
    {
        return PublicChurchResource::make($church)->additional([
            ...ChurchTimetable::for($church),
            'title' => PageMeta::churchTitle($church),
        ]);
    }
}
