<?php

use App\Enums\Difficulty;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('title', 120);
            $table->string('slug', 140)->unique();
            $table->text('description');
            $table->string('image')->nullable();
            $table->unsignedSmallInteger('cooking_time'); // dalam menit
            $table->unsignedTinyInteger('servings');
            $table->enum('difficulty', Difficulty::values())->default(Difficulty::Sedang->value);
            $table->timestamps();

            $table->index('title');
            $table->index('cooking_time');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipes');
    }
};
