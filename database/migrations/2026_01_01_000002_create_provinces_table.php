<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->char('plate_code', 2)->unique();
            $table->string('name', 50);
            $table->string('slug', 50)->unique();
            $table->string('svg_path_id', 10)->unique();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provinces');
    }
};
