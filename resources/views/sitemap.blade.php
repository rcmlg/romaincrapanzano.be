{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($groupes as $groupe)
@foreach ($groupe['urls'] as $url)
    <url>
        <loc>{{ $url }}</loc>
@if ($groupe['modifie'])
        <lastmod>{{ $groupe['modifie'] }}</lastmod>
@endif
@foreach ($groupe['urls'] as $langue => $alternative)
        <xhtml:link rel="alternate" hreflang="{{ $langue }}" href="{{ $alternative }}"/>
@endforeach
        <xhtml:link rel="alternate" hreflang="x-default" href="{{ $groupe['urls'][config('app.fallback_locale')] }}"/>
    </url>
@endforeach
@endforeach
</urlset>
