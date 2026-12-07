<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->deduplicatePivot('permission_role', 'permission_id', 'role_id');
        $this->deduplicatePivot('role_user', 'role_id', 'user_id');

        if (DB::getDriverName() === 'mysql') {
            if (Schema::hasColumn('permission_role', 'id')) {
                DB::statement('ALTER TABLE `permission_role` DROP PRIMARY KEY, DROP COLUMN `id`, ADD PRIMARY KEY (`permission_id`, `role_id`)');
            }
            if (Schema::hasColumn('role_user', 'id')) {
                DB::statement('ALTER TABLE `role_user` DROP PRIMARY KEY, DROP COLUMN `id`, ADD PRIMARY KEY (`role_id`, `user_id`)');
            }
        } else {
            // SQLite tidak mendukung DROP COLUMN pada kolom PRIMARY KEY secara langsung.
            if (Schema::hasColumn('permission_role', 'id')) {
                $this->rebuildSqlitePivot('permission_role', 'permission_id', 'permissions', 'role_id', 'roles');
            }
            if (Schema::hasColumn('role_user', 'id')) {
                $this->rebuildSqlitePivot('role_user', 'role_id', 'roles', 'user_id', 'users');
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            if (! Schema::hasColumn('permission_role', 'id')) {
                DB::statement('ALTER TABLE `permission_role` DROP PRIMARY KEY, ADD `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
            }
            if (! Schema::hasColumn('role_user', 'id')) {
                DB::statement('ALTER TABLE `role_user` DROP PRIMARY KEY, ADD `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY FIRST');
            }
        } else {
            if (! Schema::hasColumn('permission_role', 'id')) {
                $this->rebuildSqlitePivotWithId('permission_role', 'permission_id', 'permissions', 'role_id', 'roles');
            }
            if (! Schema::hasColumn('role_user', 'id')) {
                $this->rebuildSqlitePivotWithId('role_user', 'role_id', 'roles', 'user_id', 'users');
            }
        }
    }

    private function deduplicatePivot(string $table, string $colA, string $colB): void
    {
        if (! Schema::hasColumn($table, 'id')) {
            return;
        }

        $duplicates = DB::table($table)
            ->select($colA, $colB, DB::raw('MIN(id) as keep_id'))
            ->groupBy($colA, $colB)
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $dup) {
            DB::table($table)
                ->where($colA, $dup->{$colA})
                ->where($colB, $dup->{$colB})
                ->where('id', '!=', $dup->keep_id)
                ->delete();
        }
    }

    private function rebuildSqlitePivot(string $table, string $colA, string $refA, string $colB, string $refB): void
    {
        $tmp = $table . '_tmp_cleanup';
        Schema::create($tmp, function (Blueprint $t) use ($colA, $refA, $colB, $refB) {
            $t->foreignId($colA)->constrained($refA)->cascadeOnDelete();
            $t->foreignId($colB)->constrained($refB)->cascadeOnDelete();
            $t->primary([$colA, $colB]);
        });

        DB::statement("INSERT OR IGNORE INTO `{$tmp}` (`{$colA}`, `{$colB}`) SELECT `{$colA}`, `{$colB}` FROM `{$table}`");
        Schema::drop($table);
        Schema::rename($tmp, $table);
    }

    private function rebuildSqlitePivotWithId(string $table, string $colA, string $refA, string $colB, string $refB): void
    {
        $tmp = $table . '_tmp_restore';
        Schema::create($tmp, function (Blueprint $t) use ($colA, $refA, $colB, $refB) {
            $t->id();
            $t->foreignId($colA)->constrained($refA)->cascadeOnDelete();
            $t->foreignId($colB)->constrained($refB)->cascadeOnDelete();
            $t->unique([$colA, $colB]);
        });

        DB::statement("INSERT INTO `{$tmp}` (`{$colA}`, `{$colB}`) SELECT `{$colA}`, `{$colB}` FROM `{$table}`");
        Schema::drop($table);
        Schema::rename($tmp, $table);
    }
};
