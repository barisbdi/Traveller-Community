<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('province_id')->constrained()->restrictOnDelete();
            $table->string('title', 150)->nullable();
            $table->text('note');
            $table->date('visited_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'province_id', 'visited_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('memories');
    }
};
