<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'disk_path', 'original_name', 'sort_order'])]
class MemoryPhoto extends Model
{
    public function memory(): BelongsTo
    {
        return $this->belongsTo(Memory::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Küçük önizleme, asıl dosyanın yanında `_thumb` ekiyle durur. */
    public function thumbPath(): string
    {
        return preg_replace('/\.webp$/', '_thumb.webp', $this->disk_path);
    }

    /** @return list<string> */
    public function files(): array
    {
        return [$this->disk_path, $this->thumbPath()];
    }
}
