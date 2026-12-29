{{-- Haritasız sayfaların iskeleti: üst menü, içerik, alt bilgi. JavaScript gerektirmez. --}}
<!DOCTYPE html>
<html lang="tr">
<head>
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ rtrim(config('app.url'), '/').request()->getPathInfo() }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="tr_TR">
    <meta property="og:site_name" content="{{ config('app.name') }}">
    <meta property="og:title" content="{{ $title }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/onizleme.png">
    @include('partials.head')
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col">
    @include('partials.site-header', ['interactive' => false])
    <main class="flex-1 py-10 md:py-14">
        @yield('content')
    </main>
    @include('partials.site-footer')
</body>
</html>
