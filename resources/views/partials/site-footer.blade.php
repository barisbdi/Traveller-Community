<footer class="site-footer">
    <div class="site-wide grid gap-8 py-8 md:grid-cols-12">
        <div class="grid content-start gap-2 md:col-span-6">
            @include('partials.brand')
            <p class="body-text max-w-sm text-sm text-muted">Türkiye'yi ve dünyayı gezenlerin harita üzerinde buluştuğu bağımsız gezgin topluluğu.</p>
        </div>
        <nav class="grid grid-cols-2 gap-6 text-sm sm:grid-cols-3 md:col-span-6" aria-label="Alt menü">
            <div class="footer-links">
                <h2>Keşfet</h2>
                <a href="/">Etkileşimli küre</a>
                <a href="{{ route('turkey', absolute: false) }}">Türkiye'nin illeri</a>
                <a href="/#tavsiyeler">Gezgin tavsiyeleri</a>
            </div>
            <div class="footer-links">
                <h2>Topluluk</h2>
                <a href="/#topluluk">Çok yakında</a>
            </div>
            <div class="footer-links">
                <h2>Platform</h2>
                <a href="{{ route('about', absolute: false) }}">Hakkımızda</a>
                <a href="{{ route('blog', absolute: false) }}">Blog</a>
                <a href="{{ route('contact', absolute: false) }}">İletişim</a>
                <a href="{{ route('privacy', absolute: false) }}">Gizlilik</a>
            </div>
        </nav>
    </div>
    <div class="site-wide"><p class="border-t border-line py-4 text-xs text-muted">© {{ now()->year }} {{ config('app.name') }}</p></div>
</footer>
