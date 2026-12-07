<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('position_tiers', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 60)->unique();
            $table->string('name', 120);
            $table->boolean('is_core')->default(false);
            $table->boolean('is_single_holder')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        // Ubah kolom tier dari ENUM menjadi VARCHAR(60) agar mendukung tingkat jabatan kustom.
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE positions MODIFY COLUMN tier VARCHAR(60) NOT NULL DEFAULT 'anggota'");
        }

        $now = now();
        $defaults = [
            ['slug' => 'ketua', 'name' => 'Ketua Umum', 'is_core' => true, 'is_single_holder' => true, 'sort_order' => 1],
            ['slug' => 'wakil_ketua', 'name' => 'Wakil Ketua', 'is_core' => true, 'is_single_holder' => true, 'sort_order' => 2],
            ['slug' => 'sekretaris', 'name' => 'Sekretaris', 'is_core' => true, 'is_single_holder' => true, 'sort_order' => 3],
            ['slug' => 'bendahara', 'name' => 'Bendahara', 'is_core' => true, 'is_single_holder' => true, 'sort_order' => 4],
            ['slug' => 'kepala_departemen', 'name' => 'Kepala Divisi', 'is_core' => false, 'is_single_holder' => true, 'sort_order' => 5],
            ['slug' => 'kepala_divisi', 'name' => 'Koordinator Sub-Divisi', 'is_core' => false, 'is_single_holder' => true, 'sort_order' => 6],
            ['slug' => 'pengurus', 'name' => 'Pengurus', 'is_core' => false, 'is_single_holder' => false, 'sort_order' => 7],
            ['slug' => 'anggota', 'name' => 'Anggota', 'is_core' => false, 'is_single_holder' => false, 'sort_order' => 8],
        ];

        foreach ($defaults as $row) {
            DB::table('position_tiers')->insert($row + [
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('position_tiers');
    }
};
