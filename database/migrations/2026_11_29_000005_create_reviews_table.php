<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1–5, dijaga oleh StoreReviewRequest
            $table->text('comment')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'recipe_id']); // 1 user = 1 ulasan per resep
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
