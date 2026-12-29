<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['province_id', 'is_visited', 'is_starred', 'color', 'visited_at'])]
class UserProvince extends Model
{
    protected function casts(): array
    {
        return [
            'is_visited' => 'boolean',
            'is_starred' => 'boolean',
            'visited_at' => 'date:Y-m-d',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function province(): BelongsTo
    {
        return $this->belongsTo(Province::class);
    }
}
