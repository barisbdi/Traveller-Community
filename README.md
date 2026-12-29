# Rotaİzi

Türkiye'yi ve dünyayı gezenlerin harita üzerinde buluştuğu gezgin sitesi: ana sayfada etkileşimli dünya, gezgin tavsiyeleri,
`/turkiye` altında 81 ilin sayfası (tek kalıp, `TurkeyController`), Hakkımızda, Blog ve İletişim sayfaları. Topluluk alanı henüz yok.

Laravel 13, MySQL/MariaDB, Blade, Tailwind CSS 4, Alpine.js.

## Kurulum

Gerekenler: PHP 8.3+ (`pdo_mysql`, `fileinfo`, `mbstring`), Composer, Node 20+, MySQL 8 veya MariaDB 10.3+.

```sh
composer install
npm install
cp .env.example .env
php artisan key:generate
```

Veritabanını oluştur ve `.env` içindeki bağlantıyı düzenle:

```sql
CREATE DATABASE rotam81 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

```ini
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=rotam81
DB_USERNAME=root
DB_PASSWORD=
```

```sh
php artisan migrate --seed   # tablolar + 81 il, 198 ülke, 3552 bölge
npm run build
php artisan serve            # http://localhost:8000
```

Geliştirirken `npm run build` yerine ayrı bir terminalde `npm run dev` çalıştır. Testler: `php artisan test`.

### E-posta (şifre yenileme)

`MAIL_MAILER=log` iken e-posta gönderilmez, `storage/logs/laravel.log` dosyasına yazılır. Gerçekten göndermek için
e-posta sağlayıcının SMTP bilgilerini `.env` dosyasına gir. `APP_URL` sitenin gerçek adresi olmalı; e-postadaki
bağlantı oradan üretilir.

```ini
MAIL_MAILER=smtp
MAIL_HOST=
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=
```

### XAMPP notları

- Apache'nin PHP sürümü 8.3'ten eskiyse uygulama Apache altında açılmaz; `php artisan serve` kullan.

## Dosya ağacı

```
app/
  Http/Controllers/
    MapController.php            harita sayfası (/, /giris, /kayit)
    ProvinceController.php       il detayı, işaretleme ve renk
    MemoryController.php         anı ekleme, düzenleme, silme
    RecommendationController.php tavsiye yazma, okuma, oylama
    ReviewController.php         yöneticinin tavsiye onayı
    AccountController.php        hesap bilgileri, şifre, hesabı silme
    Auth/                        giriş, kayıt, çıkış, şifre yenileme
  Http/Requests/                 doğrulama kuralları
  Http/Resources/                JSON çıktıları
  Models/                        User, Province, UserProvince, Memory, MemoryPhoto, Recommendation, RecommendationVote
  Policies/                      MemoryPolicy, RecommendationPolicy
  Services/
    MapStateService.php          haritanın özet sorguları
    MemoryService.php            anı ekleme ve silme
    PhotoStorage.php             profil fotoğrafları, eskiden eklenmiş anı fotoğraflarını silme
config/rotam.php                 palet, varsayılan renk, iletişim adresi
database/data/provinces.json     81 il (seeder kaynağı)
database/data/countries.json     198 ülke (seeder kaynağı; Türkiye dahil)
database/data/regions.json       ülkelerin il/eyaletleri (seeder kaynağı)
database/migrations, seeders, factories
lang/tr/                         Türkçe hata mesajları
resources/
  data/planet.json               il ve ülke sınırları (boylam/enlem); iller turkey-map-react, ülkeler Natural Earth
  data/regions/                  ülkelerin bölge sınırları; ülkeye yaklaşınca tek tek yüklenir
  data/region-names.json         aramanın yer adları (regions.json değişirse yeniden üretilmeli; test denetler)
  data/aliases.json              haritada ayrı durmayan bilinen şehirler: Münih -> Bavyera
  views/map.blade.php            tek sayfa
  views/partials/                hud, memory-list, drawer, memory-form, auth-dialog, search, notice, share, account, advice, review
  js/app.js                      Alpine bileşeni (durum ve akışlar)
  js/globe.js                    dünya küresi: çizim, döndürme, zoom, seçim, açılış
  js/geometry.js                 küre izdüşümü ve sınır hesapları
  js/labels.js                   il ve ülke adlarının yerleşimi
  js/search.js                   yer arama
  js/share.js                    paylaşılacak resim (yalnızca paylaşırken yüklenir)
  js/continents.js               ülkelerin kıtaları
  js/http.js                     fetch ve hata çevirisi
  css/app.css
routes/web.php
tests/Feature/                   Map, Auth, PasswordReset, Account, Province, Memory, Recommendation
```

## Davranış

- Harita tek bir küredir: Türkiye 81 iliyle, diğer 197 ülke tek parça seçilir. Üstteki sayaç gidilen ülke
  ve şehir (il + bölge) sayısını gösterir. Ülkeler `provinces` tablosunda
  `type = country` ile, plaka yerine ISO koduyla durur. Türkiye uzaktan bakınca tek parça
  seçilip işaretlenir; en az bir ili gezildiyse de gidilmiş sayılır.
- **Bölgeler:** "Bu ülkeye gittim" işaretli ülkeye yaklaşınca il/eyaletleri açılır (`type = region`, kod `DE-BY`).
  İşaret kalkınca gizlenir, kayıtları silinmez. Nokta olarak duran çok küçük ülkelerde bölge yoktur.
- **Renk:** `user_provinces.color` boşsa `users.map_color` (arayüzden değiştirilmez), o da boşsa
  `config('rotam.default_color')` geçerlidir. Renk, il penceresinden seçilir.
- **İşaret:** Yalnızca gidildi olarak işaretli illere anı eklenebilir. İşareti kaldırmak anıları silmez.
- **Anılar listesi:** Ülkeler → o ülkede gidilen il/bölgeler → anılar. Ülkenin kendi anıları şehirlerin altındadır.
  Gidildi işaretli yerler anısı olmasa da listelenir; işareti kalkan yer anısı varsa kalır.
- **Tavsiyeler:** Gidildi işaretli yerde "Tavsiye ver" görünür. İşaret kaldırılırsa oraya verilen tavsiyeler de, üyeye sorularak silinir. Üye bir yere birden fazla tavsiye verebilir;
  gönderilen tavsiye değiştirilemez, silinebilir. Yönetici onaylayana kadar yalnızca yazanı "(onay sürecinde)" notuyla görür.
  Her üye bir tavsiyeye bir oy verir (değiştirebilir, geri alabilir), kendi tavsiyesine veremez.
  Kullanıcı adı kayıtta adın ilk sözcüğünden oluşur, Profilim > Profili düzenle'den değiştirilir; eski tavsiyelerde de yenisi görünür.
- **Yıldız:** Yeri (gidilsin veya gidilmesin, `user_provinces.is_starred`) veya tavsiyeyi kaydeder; hesap menüsündeki "Kaydettiklerim"de durur. Haritada o yerin ve ülkesinin adının yanında
  yıldız çıkar. Yayından kalkan tavsiye, yeniden onaylanana kadar listede ve haritada görünmez.
- **Üye olmayanlar:** Yer panelini ve yayındaki bütün tavsiyeleri (`/tavsiyeler`) okuyabilir. İşaretleme, anı, tavsiye, oy, yıldız ve bildirim üyelik ister.
- **Haritadaki balon:** Yayında tavsiyesi olan yerin adının yanında çıkar; bölgesinde tavsiye olan ülkede de görünür.
- **Bildirimler:** Onay veya ret sonucu yazana hesap menüsünde görünür (`is_decision_new`). Üyelerin uygunsuz bulduğu tavsiyeler yöneticide "Bildirilen" sekmesine düşer.
- **Yer paneli:** Yerin tavsiyeleri ile üyenin anıları "Tavsiyeler" ve "Anılarım" düğmeleriyle ayrı alanlarda açılır; mobilde ve bilgisayarda aynıdır.
- **Profil:** `/profil/{kullanıcı adı}` herkese açıktır; fotoğrafı, biyografiyi, sosyal medya adreslerini (`SocialLinks`), gidilen yerleri ve yayındaki tavsiyeleri gösterir. Fotoğraf tarayıcıda küçültülür, sunucuda yeniden çizilip `storage/app/private/avatars` altında saklanır (PHP `gd` gerekir). Anı, ad, e-posta ve ziyaret tarihi gönderilmez. Üyeler başkasının profilini bir kez beğenir (`profile_likes`). Yönetici, açtığı profilden uygunsuz fotoğrafı, biyografiyi ve bağlantıları kaldırabilir.
- **Giden sayısı:** Yer penceresinde adın altında, orayı işaretleyen üyelerin yalnızca toplamı yazar (`Province::visitorsCount()`). Örnek üyeler de sayılır.
- **Örnekler:** `php artisan rotam:ornekler` denemek için örnek üye ve tavsiye ekler, `--kaldir` siler.
  Gerçek yorum olmadıkları için **siteyi yayına açmadan önce sil**; `APP_ENV=production` iken eklenmez.
- **Yönetici:** `php artisan rotam:admin e-posta` yetki verir, `--kaldir` geri alır. Onay ekranı hesap menüsündedir.
- **Blog:** Her yazı `resources/blog/` içinde bir Markdown dosyasıdır; dosya adı `yıl-ay-gün-adres.md`, ilk satırları `title:` ve `summary:`, boş satırdan sonra metin.
- **İletişim:** Formdan gelenler `contact_messages` tablosuna yazılır, e-posta gönderilmez. Yönetici hesap menüsündeki "Gelen mesajlar"dan okur ve siler.
- **Arama:** Tarayıcıda yapılır, Türkçe harf fark etmez. Aramadan açılan bölge işaretlenince ülkesi de işaretlenir.
- **Geri tuşu:** Her açık pencere geçmişe bir adım ekler; geri tuşu en üsttekini kapatır, hepsi kapalıysa siteden çıkar.
- **Şifre yenileme:** Bağlantı 60 dakika geçerli ve tek kullanımlıktır. Adres kayıtlı olmasa da aynı yanıt verilir.
  Şifre değişince diğer cihazlardaki oturumlar kapanır.
- **Anı:** Not zorunlu, başlık ve tarih isteğe bağlıdır. Fotoğraf eklenmez.
- **Taslak:** Kaydedilmeyen anı yalnızca o tarayıcıda saklanır (localStorage) ve
  açılışta hatırlatılır. Kaydedince, vazgeçince veya çıkış yapınca silinir.
- **Paylaşma:** Resim tarayıcıda çizilir (1080 x 1920 PNG), sunucuya gönderilmez. Alttaki adres ve kare kod `APP_URL`'den gelir; yerel adreste görünmez. Telefonun paylaşma menüsü yalnızca
  HTTPS'te çalışır; yoksa indirme düğmesi kalır.
- **Hızlı işaretleme:** Dokunulan yer pencere açılmadan boyanır. Anısı veya işaretli şehri olan yerin işareti bu kipte kalkmaz.
- **Oturum:** Kayıt ve şifre yenileme sonrası cihaz hatırlanır; girişte "Beni hatırla" seçili gelir.
- **Hesap:** Ad, e-posta, şifre ve silme. E-posta, şifre ve silme için mevcut şifre istenir. Silme dosyaları da kaldırır.
- **Gizlilik sayfası (`/gizlilik`):** İletişim adresi `.env` içindeki `CONTACT_EMAIL` değeridir. Saklanan bilgi değişirse metni güncelle.
- **Gizlilik:** Başkasının anısına erişim 404 döner; kaydın varlığı da belli olmaz.
- **Eski fotoğraflar:** Fotoğraf özelliği kaldırıldı. Önceden eklenenler `memory_photos` tablosunda ve
  `storage/app/public/memories/` altında durur, sitede gösterilmez; anısı veya hesabı silinince kaldırılır.
  Bu yüzden `php artisan storage:link` çalıştırma: dosyaları herkese açar.
- **Silme:** Kayıtlar transaction içinde silinir, dosyalar yalnızca commit'ten sonra kaldırılır.
- **Sorgular:** Harita, veri miktarından bağımsız olarak sabit sayıda sorguyla açılır (testle denetlenir).

## Harita verisi

İl sınırları [turkey-map-react](https://github.com/erdigokce/turkey-map-react) projesinden uyarlanmıştır
(MIT, © 2020 Erdi Gökçe). Lisans metni: `resources/data/LICENSE-turkey-map.txt`.

Ülke ve bölge sınırları Natural Earth verisidir (kamu malı): ülkeler `world-atlas` paketinden,
bölgeler `ne_10m_admin_1_states_provinces` dosyasından dönüştürüldü. Kırım, BM'nin tanıdığı şekilde Ukrayna'dadır.
