{{-- Vue shows its own page for addresses it doesn't know. --}}
@include('app', ['meta' => App\View\PageMeta::private('Page not found')])
