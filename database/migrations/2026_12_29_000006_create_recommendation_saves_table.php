<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Üyenin yıldızlayıp kaydettiği tavsiyeler */
    public function up(): void
    {
        Schema::create('recommendation_saves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recommendation_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'recommendation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recommendation_saves');
    }
};
