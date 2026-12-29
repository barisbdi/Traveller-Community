<?php

namespace App\Models;

use Database\Factories\MemoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['title', 'note', 'visited_at'])]
class Memory extends Model
{
    /** @use HasFactory<MemoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return ['visited_at' => 'date:Y-m-d'];
    }

    /** Yeni ziyaret önce, tarihsizler sonda. */
    public function scopeLatestVisit(Builder $query): void
    {
        $query->orderByRaw('visited_at is null')->orderByDesc('visited_at')->orderByDesc('id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }

    /** Yeni fotoğraf eklenmez; eskiden eklenenler anıyla birlikte silinebilsin diye durur. */
    public function photos(): HasMany
    {
        return $this->hasMany(MemoryPhoto::class);
    }
}
