<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Haritada işaretlenebilen yer: Türkiye'nin bir ili, başka bir ülke veya o ülkenin bir bölgesi. */
#[Fillable(['plate_code', 'name', 'slug', 'svg_path_id', 'type'])]
class Province extends Model
{
    public const PROVINCE = 'province';

    public const COUNTRY = 'country';

    public const REGION = 'region';

    /** Türkiye: kendisi işaretlendiyse veya en az bir ili gezildiyse gidilmiş sayılır. */
    public const HOME = 'TR';

    public $timestamps = false;

    /** URL'lerde plaka veya ülke kodu kullanılır: /iller/34, /iller/DE, /iller/DE-BY */
    public function getRouteKeyName(): string
    {
        return 'plate_code';
    }

    /**
     * Sayfayla birlikte gönderilen yerler: iller, ülkeler ve üyenin kaydı olan bölgeler.
     * Binlerce bölgenin tamamı gönderilmez; adları ve sınırları ülkeye yaklaşınca yüklenir.
     */
    public function scopeForMap(Builder $query, ?User $user): void
    {
        $query->where(fn (Builder $query) => $query
            ->where('type', '!=', self::REGION)
            ->when($user, fn (Builder $query) => $query
                ->orWhereIn('id', $user->userProvinces()->select('province_id'))
                ->orWhereIn('id', $user->memories()->select('province_id'))
                ->orWhereIn('id', $user->recommendations()->select('province_id'))
                ->orWhereIn('id', $user->savedRecommendations()->select('recommendations.province_id'))));
    }

    /**
     * Buraya gittiğini işaretleyen üye sayısı; kim oldukları hiçbir yerde gösterilmez.
     * Ülkesinin işareti kaldırılan bölge, üyenin haritasında olduğu gibi burada da sayılmaz.
     */
    public function visitorsCount(): int
    {
        $marks = UserProvince::query()->where('is_visited', true);

        if ($this->plate_code === self::HOME) {
            return $marks->whereRelation('province', fn (Builder $places) => $places->where('type', self::PROVINCE)->orWhere('plate_code', self::HOME))->distinct()->count('user_id');
        }

        return $marks->whereBelongsTo($this)
            ->when($this->type === self::REGION, fn (Builder $marks) => $marks->whereIn('user_id', UserProvince::query()
                ->where('is_visited', true)
                ->whereRelation('province', 'plate_code', Str::before($this->plate_code, '-'))
                ->select('user_id')))
            ->count();
    }

    public function memories(): HasMany
    {
        return $this->hasMany(Memory::class);
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class);
    }

    public function userProvinces(): HasMany
    {
        return $this->hasMany(UserProvince::class);
    }
}
