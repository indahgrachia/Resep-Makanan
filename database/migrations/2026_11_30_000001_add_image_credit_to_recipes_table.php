<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kredit foto (mis. "Sakurai Midori · CC BY-SA 3.0") untuk foto berlisensi Creative Commons.
 * Diisi oleh seeder untuk resep contoh; kosong untuk foto yang diunggah user sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->string('image_credit')->nullable()->after('image');
            $table->string('image_credit_url')->nullable()->after('image_credit');
        });
    }

    public function down(): void
    {
        Schema::table('recipes', function (Blueprint $table) {
            $table->dropColumn(['image_credit', 'image_credit_url']);
        });
    }
};
