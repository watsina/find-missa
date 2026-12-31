<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PageController;

Route::controller(PageController::class)->group(function () {
    Route::get('/', 'home');
    Route::get('faqs', 'faqs');
    Route::get('word-of-the-day', 'wordOfTheDay');
    Route::get('church-details/{church}', 'church');

    Route::get('sitemap.xml', 'sitemap');
    Route::get('robots.txt', 'robots');

    // Fortify needs this name for the link in its emails.
    Route::get('auth/reset-password/{token}', 'private')->middleware('guest')->name('password.reset');

    // Every other address that the Vue router knows (see ui/routes).
    Route::get('{section}/{page?}', 'private')
        ->whereIn('section', ['auth', 'backoffice', 'errors', 'invitations'])
        ->where('page', '.*');
});

// As a route, so that the 404 page knows who is signed in.
Route::fallback(fn () => abort(404))->where('fallbackPlaceholder', '(?!api/).*');
