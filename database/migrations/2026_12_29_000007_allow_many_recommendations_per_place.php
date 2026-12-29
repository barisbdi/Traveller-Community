<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Üye aynı yere birden fazla tavsiye verebilir. */
    public function up(): void
    {
        // Yabancı anahtar bir dizin ister; eskisi kalkmadan yenisi eklenir.
        Schema::table('recommendations', fn (Blueprint $table) => $table->index(['user_id', 'province_id']));
        Schema::table('recommendations', fn (Blueprint $table) => $table->dropUnique(['user_id', 'province_id']));
    }

    public function down(): void
    {
        Schema::table('recommendations', fn (Blueprint $table) => $table->unique(['user_id', 'province_id']));
        Schema::table('recommendations', fn (Blueprint $table) => $table->dropIndex(['user_id', 'province_id']));
    }
};
