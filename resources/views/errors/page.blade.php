{{-- Hata sayfası tek başına çalışır: derlenmiş dosyalara veya veritabanına ihtiyaç duymaz. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @include('partials.page-style')
    <style>
        body { display: grid; place-items: center; }
        main { max-width: 24rem; padding: 2rem 1.5rem; text-align: center; }
        p { margin: 0 0 1.5rem; }
    </style>
</head>
<body>
    <main>
        <h1>{{ $title }}</h1>
        <p>{{ $message }}</p>
        <a class="button" href="/">Haritaya dön</a>
    </main>
</body>
</html>
