<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_provinces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('province_id')->constrained()->restrictOnDelete();
            $table->boolean('is_visited')->default(false);
            // null: kullanıcının genel rengi geçerli. Doluysa bu il için onu ezer.
            $table->string('color', 7)->nullable();
            $table->date('visited_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'province_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_provinces');
    }
};
