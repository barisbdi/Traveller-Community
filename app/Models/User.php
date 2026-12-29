<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

#[Fillable(['name', 'username', 'bio', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = ['username' => null, 'bio' => null, 'photo' => null, 'links' => null, 'is_admin' => false];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'links' => 'array',
        ];
    }

    /** Şifre değişince eski oturumlar ve "beni hatırla" çerezleri geçersiz kalır. */
    public function changePassword(string $password): void
    {
        $this->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
        $this->endSessions();
    }

    public function endSessions(): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $this->id)->delete();
        }
    }

    public function userProvinces(): HasMany
    {
        return $this->hasMany(UserProvince::class);
    }

    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    /** Profilini beğenen üyeler */
    public function likers(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'profile_likes', 'user_id', 'liker_id')->withTimestamps();
    }

    /** Yıldızladığı tavsiyeler; yayından kalkan, yeniden onaylanana kadar görünmez. */
    public function savedRecommendations(): BelongsToMany
    {
        return $this->belongsToMany(Recommendation::class, 'recommendation_saves')
            ->withTimestamps()
            ->where('recommendations.status', Recommendation::APPROVED);
    }

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            $user->username ??= self::freeUsername($user->name);
        });
    }

    /**
     * Adın ilk sözcüğünden boşta bir kullanıcı adı üretir: "Ayşe Yılmaz" -> ayse, doluysa ayse482.
     * Herkese görüneceği için soyadı kullanılmaz. Kayıtta üye kendi seçer; bu, adı verilmeden oluşturulan hesaplar içindir.
     */
    public static function freeUsername(string $name): string
    {
        $first = Str::before(trim($name), ' ');
        $base = substr((string) preg_replace('/[^a-z0-9_]/', '', Str::lower(Str::ascii($first))), 0, 15);
        $base = strlen($base) < 3 ? 'gezgin' : $base;

        $username = $base;
        while (in_array($username, self::reservedUsernames(), true) || self::where('username', $username)->exists()) {
            $username = $base.random_int(100, 99999);
        }

        return $username;
    }

    /** @return list<string> */
    private static function reservedUsernames(): array
    {
        return ['admin', 'yonetici', 'moderator', 'rotam81', 'rotaizi', Str::lower(config('app.name'))];
    }

    /** @return list<mixed> */
    public static function usernameRules(?self $owner = null): array
    {
        return [
            'string', 'min:3', 'max:20', 'regex:/^[a-z0-9_]+$/D',
            Rule::notIn(self::reservedUsernames()),
            Rule::unique(self::class, 'username')->ignore($owner),
        ];
    }

    /** Üyenin bu yere gittiğini gösteren işaretler; Türkiye'ye gidilmiş olması illerinden de anlaşılır. */
    public function visitsTo(Province $province): HasMany
    {
        return $this->userProvinces()
            ->when(
                $province->plate_code === Province::HOME,
                fn ($marks) => $marks->whereRelation('province', fn ($places) => $places->where('type', Province::PROVINCE)->orWhere('plate_code', Province::HOME)),
                fn ($marks) => $marks->whereBelongsTo($province),
            )
            ->where('is_visited', true);
    }

    /** İle özel renk seçilmediğinde kullanılan renk. Arayüzden değiştirilmez; eskiden seçilmişse korunur. */
    public function mapColor(): string
    {
        return $this->map_color ?? config('rotam.default_color');
    }

    /** Profil fotoğrafının adresi; yoksa null */
    public function photoUrl(): ?string
    {
        return $this->photo === null ? null : route('profiles.photo', $this->photo, false);
    }
}
