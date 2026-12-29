<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;

class RegionSeeder extends Seeder
{
    /** Türkiye dışındaki ülkelerin il/eyaletleri. Tekrar çalıştırılabilir: koda göre ekler veya günceller. */
    public function run(): void
    {
        $regions = array_map(
            fn (array $region) => [...$region, 'type' => Province::REGION],
            File::json(database_path('data/regions.json')),
        );

        foreach (array_chunk($regions, 500) as $chunk) {
            Province::upsert($chunk, uniqueBy: ['plate_code'], update: ['name', 'slug', 'svg_path_id', 'type']);
        }
    }
}
