<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class ProvinceSeeder extends Seeder
{
    /** Tekrar çalıştırılabilir: plaka koduna göre ekler veya günceller. */
    public function run(): void
    {
        Province::upsert(
            File::json(database_path('data/provinces.json')),
            uniqueBy: ['plate_code'],
            update: ['name', 'slug', 'svg_path_id'],
        );
    }
}
