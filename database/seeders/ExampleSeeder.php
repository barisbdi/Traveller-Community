<?php

namespace Database\Seeders;

use App\Models\Province;
use App\Models\Recommendation;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Siteyi denemek için örnek üyeler ve tavsiyeler: `php artisan rotam:ornekler`.
 * Gerçek üye yorumu değildir; site yayına açılmadan `--kaldir` ile silinmelidir.
 */
class ExampleSeeder extends Seeder
{
    /** Örnek üyeler bu e-posta uzantısıyla tanınır; adres gerçek olamaz. */
    public const DOMAIN = '@ornek.invalid';

    /** Kullanıcı adı => [ad, [[yer, tavsiye, onaylı mı]]] */
    private const MEMBERS = [
        'elif_yolda' => ['Elif', [
            ['34', 'Kadıköy’e vapurla geçin, akşamüstü Moda sahilinde yürüyün. Trafiğe girmeden şehrin en güzel manzarasını görürsünüz.', true],
            ['50', 'Balon turunu ilk sabaha alın. Rüzgâr yüzünden iptal olursa ertesi güne kaydırma şansınız kalır.', true],
            ['IT-RM', 'Kolezyum biletini internetten önceden alın, kapıdaki sıra çok uzun oluyor.', true],
            ['43', 'Çavdarhisar’daki Aizanoi Antik Kenti’ne mutlaka gidin. Zeus Tapınağı çok iyi korunmuş, merkezden yaklaşık bir saat sürüyor.', true],
        ]],
        'gezgin_mert' => ['Mert', [
            ['34', 'Ayasofya ve Topkapı Sarayı’na sabah erken gidin. Öğleden sonra sıralar iyice uzuyor.', true],
            ['61', 'Sümela Manastırı’na çıkarken yanınıza yağmurluk alın, yazın bile hava bir anda değişiyor.', true],
            ['TR', 'Müze gezecekseniz Müzekart’a bakın, birkaç müzeden sonra kendini çıkarıyor.', true],
            ['43', 'Germiyan Sokağı’ndaki eski Kütahya konaklarını yürüyerek gezin, sonra kaleye çıkıp şehre yukarıdan bakın.', true],
        ]],
        'denizkizi35' => ['Deniz', [
            ['35', 'Kemeraltı Çarşısı’na aç gidin. Boyoz, kumru ve Türk kahvesiyle günü orada geçirebilirsiniz.', true],
            ['48', 'Koyları tekneyle gezin. Haziran ve eylül, hem daha sakin hem daha serin.', true],
            ['GR', 'Adalar arası feribotlarda yaz için biletinizi önceden alın.', true],
        ]],
        'sirtcantali' => ['Can', [
            ['06', 'Anıtkabir’e en az iki saat ayırın, müze bölümü çok ayrıntılı. Sonra Hamamönü’nde mola verebilirsiniz.', true],
            ['JP', 'Şehirler arası trenlerde büyük bavul için önceden yer ayırtmanız gerekebilir, küçük bavulla gezmek rahat.', true],
            ['34', 'Balat’ın sokaklarını hafta içi gezin, hafta sonu çok kalabalık oluyor.', true],
        ]],
        'zeynep_rotada' => ['Zeynep', [
            ['27', 'Zeugma Mozaik Müzesi’ni atlamayın. Çingene Kızı mozaiği ayrı, loş bir odada sergileniyor.', true],
            ['47', 'Mardin’in eski şehrinde gün batımına yakın bir teras bulun, Mezopotamya ovası ayaklarınızın altında kalıyor.', true],
            ['FR', 'Paris’te müzelerin haftada bir kapalı günü var. Louvre salı günleri kapalı, planınızı ona göre yapın.', true],
            ['IT', 'Şehirler arasında trenle gezin. Hızlı tren biletleri erken alınınca çok daha ucuz.', false],
            ['43', 'Çini almadan önce Ulu Cami’nin yanındaki Çini Müzesi’ni gezin, atölyelerde neye bakacağınızı daha iyi anlıyorsunuz.', true],
        ]],
        'kemal_abi' => ['Kemal', [
            ['07', 'Kaleiçi’ni sabah serinliğinde gezin, öğleden sonrayı Konyaaltı sahiline bırakın.', true],
            ['65', 'Van kahvaltısını sabah erken yapın, ardından tekneyle Akdamar Adası’na geçin.', true],
            ['50', 'Yer altı şehirleri serin ve dar oluyor. İnce bir hırka ve rahat ayakkabı alın.', false],
            ['43', 'Kışın gidiyorsanız bir gününüzü Yoncalı veya Ilıca kaplıcalarına ayırın. Yöresel cimcik mantısını da deneyin.', true],
        ]],
    ];

    public function run(): void
    {
        DB::transaction(function () {
            self::remove();

            $members = collect();
            $approved = collect();

            foreach (self::MEMBERS as $username => [$name, $entries]) {
                $user = User::create([
                    'name' => $name,
                    // Ad gerçek bir üyedeyse yanına sayı eklenir.
                    'username' => User::freeUsername($username),
                    'email' => $username.self::DOMAIN,
                    'password' => Str::random(40), // bu hesaplarla giriş yapılmaz
                ]);
                $members->push($user);

                foreach ($entries as [$plate, $body, $isApproved]) {
                    $province = Province::firstWhere('plate_code', $plate);
                    // Bölge, ülkesi de işaretliyse gidilmiş sayılır.
                    $marked = Province::whereIn('plate_code', [$plate, Str::before($plate, '-')])->where('plate_code', '!=', Province::HOME)->pluck('id');
                    foreach ($marked as $id) {
                        $user->userProvinces()->updateOrCreate(['province_id' => $id], ['is_visited' => true]);
                    }

                    $recommendation = $user->recommendations()->make(['body' => $body]);
                    $recommendation->province()->associate($province);
                    $recommendation->status = $isApproved ? Recommendation::APPROVED : Recommendation::PENDING;
                    $recommendation->save();

                    if ($isApproved) {
                        $approved->push($recommendation);
                    }
                }
            }

            // Sıralama görülebilsin diye örnek üyeler birbirine oy verir; her çalıştırmada aynı sonuç çıkar.
            foreach ($approved->values() as $i => $recommendation) {
                foreach ($members as $j => $member) {
                    if ($member->id !== $recommendation->user_id && ($i * 3 + $j * 2) % 5 < 3) {
                        $recommendation->votes()->create(['user_id' => $member->id, 'value' => ($i + $j) % 6 === 0 ? -1 : 1]);
                    }
                }
            }
        });
    }

    /** Tavsiyeleri, oyları ve işaretleriyle birlikte siler. */
    public static function remove(): int
    {
        return User::query()->where('email', 'like', '%'.self::DOMAIN)->delete();
    }
}
