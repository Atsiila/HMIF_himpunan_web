<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('achievement_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('color', 20)->default('#2f81fd');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Kategori lama tadinya hardcoded di AchievementController::CATEGORIES.
        // achievements.category tetap menyimpan slug, jadi data prestasi tidak berubah.
        DB::table('achievement_categories')->insert([
            ['name' => 'Kompetisi', 'slug' => 'kompetisi', 'color' => '#2f81fd', 'sort_order' => 1, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Publikasi Ilmiah', 'slug' => 'publikasi', 'color' => '#1f9d55', 'sort_order' => 2, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Kreativitas', 'slug' => 'kreativitas', 'color' => '#f5a623', 'sort_order' => 3, 'created_at' => now(), 'updated_at' => now()],
            ['name' => 'Penghargaan Non-Kompetisi', 'slug' => 'nonkompetisi', 'color' => '#8e44ad', 'sort_order' => 4, 'created_at' => now(), 'updated_at' => now()],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('achievement_categories');
    }
};
