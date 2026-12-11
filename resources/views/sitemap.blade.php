{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
@foreach ([route('home'), route('sell'), route('gallery'), route('about'), route('contact'), route('privacy'), route('terms')] as $u)
    <url><loc>{{ $u }}</loc><changefreq>weekly</changefreq></url>
@endforeach
@foreach ($cars as $car)
    <url><loc>{{ route('cars.show', $car) }}</loc><lastmod>{{ $car->updated_at->toAtomString() }}</lastmod><changefreq>daily</changefreq></url>
@endforeach
</urlset>
