<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** İletişim sayfasından gelen mesaj; yalnızca yönetici okur. */
#[Fillable(['name', 'email', 'message'])]
class ContactMessage extends Model
{
    protected function casts(): array
    {
        return ['read_at' => 'datetime'];
    }
}
