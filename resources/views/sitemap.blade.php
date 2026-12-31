{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
@php($url = rtrim(config('app.url'), '/'))
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ $url }}/</loc></url>
    <url><loc>{{ $url }}/faqs</loc></url>
    <url><loc>{{ $url }}/word-of-the-day</loc></url>
    @foreach($churches as $church)
        <url>
            <loc>{{ $url }}/church-details/{{ $church->code_name }}</loc>
            <lastmod>{{ $church->updated_at->toAtomString() }}</lastmod>
        </url>
    @endforeach
</urlset>
