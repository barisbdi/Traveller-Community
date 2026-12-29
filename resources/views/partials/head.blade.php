{{-- Bütün sayfaların ortak başlık bilgileri --}}
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><path d='M16 2a10 10 0 0 0-10 10c0 7 10 18 10 18s10-11 10-18A10 10 0 0 0 16 2Z' fill='%23e2583e'/><circle cx='16' cy='12' r='4' fill='white'/></svg>">
    {{-- Tema ilk boyamadan önce uygulanır ki sayfa açılışında renk zıplaması olmasın. --}}
    <script>
        (() => {
            let theme = null;
            try { theme = localStorage.getItem('rotam.theme'); } catch {}
            theme ??= matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = theme;

            // Açılış efekti: sayfa her açıldığında; doğrudan giriş veya il bağlantısında oynatılmaz.
            try {
                if (location.pathname === '/' && !location.search && !location.hash
                    && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
                    document.documentElement.dataset.intro = '';
                    // Bir şey ters giderse harita gizli kalmasın.
                    setTimeout(() => document.documentElement.removeAttribute('data-intro'), 9000);
                }
            } catch {}
        })();
    </script>
