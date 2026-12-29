<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Bir yere giden üyenin, oraya gidecekler için yazdığı tavsiye. Yalnızca onaylanan görünür. */
#[Fillable(['body'])]
class Recommendation extends Model
{
    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    protected $attributes = ['status' => self::PENDING, 'is_decision_new' => false];

    protected function casts(): array
    {
        return ['is_decision_new' => 'boolean'];
    }

    /** @return array{pending: int, reported: int} Yöneticinin bakması gerekenler */
    public static function reviewCounts(): array
    {
        return [
            'pending' => self::query()->where('status', self::PENDING)->count(),
            'reported' => self::query()->reported()->count(),
        ];
    }

    public function scopeApproved(Builder $query): void
    {
        $query->where('status', self::APPROVED);
    }

    /** Yayında olup hakkında bakılmamış bildirim bulunanlar */
    public function scopeReported(Builder $query): void
    {
        $query->where('status', self::APPROVED)->whereHas('openReports');
    }

    /** Yayındakiler ve üyenin henüz onaylanmamış kendi tavsiyeleri. Üye olmayan yalnızca yayındakileri görür. */
    public function scopeVisibleTo(Builder $query, ?User $user): void
    {
        if (! $user) {
            $query->where('status', self::APPROVED);

            return;
        }

        $query->where(fn (Builder $query) => $query
            ->where('status', self::APPROVED)
            ->orWhere(fn (Builder $own) => $own->where('status', self::PENDING)->where('user_id', $user->id)));
    }

    public function scopeWithScores(Builder $query): void
    {
        $query->withCount([
            'votes as likes' => fn (Builder $votes) => $votes->where('value', 1),
            'votes as dislikes' => fn (Builder $votes) => $votes->where('value', -1),
        ]);
    }

    /** Gösterilecek bilgiler: yazan, yer, puanlar; okuyan üyeyse kendi oyu, yıldızı ve bildirimi */
    public function scopeForReader(Builder $query, ?User $user): void
    {
        $query->with(['user:id,username,photo', 'province:id,plate_code,name'])->withScores();

        if (! $user) {
            return;
        }

        $query
            ->withMax(['votes as my_vote' => fn (Builder $votes) => $votes->where('user_id', $user->id)], 'value')
            ->withExists(['savers as is_saved' => fn (Builder $savers) => $savers->whereKey($user->id)])
            ->withExists(['reports as is_reported' => fn (Builder $reports) => $reports->where('user_id', $user->id)]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /** Tavsiyeyi yıldızlayan üyeler */
    public function savers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'recommendation_saves')->withTimestamps();
    }

    public function reports(): HasMany
    {
        return $this->hasMany(RecommendationReport::class);
    }

    /** Yöneticinin henüz bakmadığı bildirimler */
    public function openReports(): HasMany
    {
        return $this->reports()->whereNull('resolved_at');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(RecommendationVote::class);
    }
}
