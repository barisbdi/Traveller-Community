<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Tablo artık ülkeleri de tutar: illerde plate_code plaka (34), ülkelerde ISO kodudur (DE). */
    public function up(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            $table->string('type', 10)->default('province');
        });
    }

    public function down(): void
    {
        Schema::table('provinces', function (Blueprint $table) {
            $table->dropColumn('type');
        });
    }
};
