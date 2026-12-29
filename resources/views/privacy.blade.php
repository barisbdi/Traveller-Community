{{-- Metin sitenin gerçekte yaptığını anlatır; saklanan bilgi değişirse burası da güncellenmeli. --}}
@extends('layouts.site', ['title' => 'Gizlilik', 'description' => config('app.name').' hangi bilgileri neden saklar, nasıl silinir.'])

@section('content')
    <div class="site-wide prose-page">
        <h1>Gizlilik</h1>
        <p>{{ config('app.name') }}, gezdiğin yerleri ve anılarını saklayan kişisel bir haritadır. Anılarını senden başka kimse göremez; gittiğin yerler ve tavsiyelerin profilinde herkese açıktır.</p>

        <h2>Neleri saklıyoruz?</h2>
        <ul>
            <li><strong>Hesabın:</strong> adın, e-posta adresin ve şifren. Şifren okunamayacak biçimde (özetlenerek) saklanır.</li>
            <li><strong>Haritan:</strong> işaretlediğin ve yıldızladığın yerler, seçtiğin renkler ve ziyaret tarihleri. Gittiğini işaretlediğin yerler profilinde kullanıcı adınla birlikte görünür; ziyaret tarihlerin ve yıldızladıkların görünmez.</li>
            <li><strong>Profilin:</strong> eklediysen fotoğrafın, biyografin ve sosyal medya adreslerin, kullanıcı adın, gittiğin yerler, yayındaki tavsiyelerin ve profilinin beğeni sayısı. Üye olmayanlar dahil siteye giren herkes görebilir. Adın, e-posta adresin ve anıların profilde yer almaz; kimin beğendiği gösterilmez.</li>
            <li><strong>Anıların:</strong> başlık, not ve tarih.</li>
            <li><strong>Tavsiyelerin ve oyların:</strong> yazdığın tavsiye, kullanıcı adın, verdiğin oylar ve yıldızladığın tavsiyeler. Onaylanan tavsiyeni ve kullanıcı adını üye olmayanlar dahil siteye giren herkes görür; kimin oy verdiği veya kaydettiği gösterilmez. Uygunsuz bulup bildirdiğin tavsiyeler de saklanır; yazana kimin bildirdiği söylenmez.</li>
            <li><strong>İletişim mesajların:</strong> İletişim sayfasından yazarsan adın, e-posta adresin ve mesajın. Yalnızca siteyi yöneten kişi okur; hesabını silmen bu mesajları silmez, silinmesini aynı sayfadan isteyebilirsin.</li>
            <li><strong>Oturumun:</strong> giriş yaptığın cihazın IP adresi ve tarayıcı bilgisi.</li>
        </ul>

        <h2>Neden saklıyoruz?</h2>
        <p>Yalnızca siteyi çalıştırmak ve hesabını korumak için. Reklam veya ziyaretçi takibi yapmıyoruz, bilgilerini satmıyoruz.</p>

        <h2>Kimler erişebilir?</h2>
        <p>Bilgiler sitenin barındırıldığı sunucuda durur; siteyi yöneten kişi teknik olarak erişebilir. Şifre yenileme e-postaları, sitenin kullandığı e-posta hizmeti üzerinden gönderilir. Kanunen zorunlu haller dışında kimseyle paylaşılmaz.</p>

        <h2>Çerezler ve cihazında kalanlar</h2>
        <p>Yalnızca girişin için gereken çerezleri kullanırız: oturum, güvenlik ve "beni hatırla" çerezi. Tema seçimin ve yarım kalan anıların sadece kendi tarayıcında durur; taslaklar çıkış yapınca silinir.</p>

        <h2>Bilgilerini nasıl silersin?</h2>
        <p>Bir anıyı sildiğinde sunucudan da silinir. <strong>Profilim</strong> sayfanda <strong>Profili düzenle</strong>'ye dokunup hesabını silersen haritan, anıların, tavsiyelerin ve oyların kalıcı olarak kaldırılır.</p>

        <h2>Hakların</h2>
        <p>6698 sayılı Kişisel Verilerin Korunması Kanunu'nun 11. maddesine göre bilgilerinin işlenip işlenmediğini öğrenebilir, düzeltilmesini veya silinmesini isteyebilir ve itiraz edebilirsin. Bunun için <a class="link" href="{{ route('contact', absolute: false) }}">İletişim</a> sayfasından yazabilirsin.
            @if (config('rotam.contact'))
                Dilersen <a href="mailto:{{ config('rotam.contact') }}">{{ config('rotam.contact') }}</a> adresine de yazabilirsin.
            @endif
        </p>

        <a class="btn btn-primary mt-8" href="/">Haritaya dön</a>
    </div>
@endsection
