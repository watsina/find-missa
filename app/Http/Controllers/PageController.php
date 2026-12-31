<?php

namespace App\Http\Controllers;

use App\Models\Church;
use App\View\PageMeta;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Contracts\View\View;

/**
 * Sends the HTML that starts the Vue app, with the right title and preview for
 * each public page. Vue draws the page itself (see ui/routes).
 */
class PageController extends Controller
{
    public function home(Request $request): View
    {
        return view('app', ['meta' => PageMeta::home($request)]);
    }

    public function faqs(): View
    {
        return view('app', ['meta' => PageMeta::faqs()]);
    }

    public function wordOfTheDay(Request $request): View
    {
        return view('app', ['meta' => PageMeta::wordOfTheDay($request)]);
    }

    public function church(Church $church): View
    {
        return view('app', ['meta' => PageMeta::church($church)]);
    }

    /**
     * The back office, and the pages for signing in.
     */
    public function private(): View
    {
        return view('app', ['meta' => PageMeta::private()]);
    }

    public function sitemap(): Response
    {
        return response()
            ->view('sitemap', ['churches' => Church::orderBy('id')->get(['code_name', 'updated_at'])])
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: ".rtrim(config('app.url'), '/')."/sitemap.xml\n")
            ->header('Content-Type', 'text/plain');
    }
}
