<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Üyenin uygunsuz bulduğu tavsiye için yöneticiye bildirimi */
#[Fillable(['user_id'])]
class RecommendationReport extends Model
{
    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }
}
