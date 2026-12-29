<?php

use Database\Seeders\RegionSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /** Kaynak veride yanlış yazılmış bölge adları düzeltildi; adlar regions.json'dan yeniden alınır. */
    public function up(): void
    {
        (new RegionSeeder)->run();
    }

    public function down(): void {}
};
