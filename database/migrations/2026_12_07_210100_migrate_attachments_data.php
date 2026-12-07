<?php

use App\Models\Meeting;
use App\Models\Program;
use App\Models\Task;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $expected = 0;

            if (Schema::hasTable('meeting_attachments')) {
                $rows = DB::table('meeting_attachments')->get();
                $expected += $rows->count();
                foreach ($rows as $row) {
                    DB::table('attachments')->insert([
                        'attachable_type' => Meeting::class,
                        'attachable_id' => $row->meeting_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'mime_type' => null,
                        'size' => $row->size ?? 0,
                        'uploaded_by' => null,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            if (Schema::hasTable('task_attachments')) {
                $rows = DB::table('task_attachments')->get();
                $expected += $rows->count();
                foreach ($rows as $row) {
                    DB::table('attachments')->insert([
                        'attachable_type' => Task::class,
                        'attachable_id' => $row->task_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'mime_type' => null,
                        'size' => $row->size ?? 0,
                        'uploaded_by' => $row->uploaded_by,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            if (Schema::hasTable('program_documents')) {
                $rows = DB::table('program_documents')->get();
                $expected += $rows->count();
                foreach ($rows as $row) {
                    DB::table('attachments')->insert([
                        'attachable_type' => Program::class,
                        'attachable_id' => $row->program_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'mime_type' => $row->mime_type,
                        'size' => $row->size ?? 0,
                        'uploaded_by' => $row->uploaded_by,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            $actual = DB::table('attachments')->count();
            if ($actual < $expected) {
                throw new RuntimeException("Migrasi data attachments gagal: expected >= {$expected}, got {$actual}");
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('attachments')) {
            return;
        }

        DB::transaction(function () {
            if (Schema::hasTable('meeting_attachments')) {
                foreach (DB::table('attachments')->where('attachable_type', Meeting::class)->get() as $row) {
                    DB::table('meeting_attachments')->insert([
                        'meeting_id' => $row->attachable_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'size' => $row->size,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            if (Schema::hasTable('task_attachments')) {
                foreach (DB::table('attachments')->where('attachable_type', Task::class)->get() as $row) {
                    DB::table('task_attachments')->insert([
                        'task_id' => $row->attachable_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'size' => $row->size,
                        'uploaded_by' => $row->uploaded_by,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            if (Schema::hasTable('program_documents')) {
                foreach (DB::table('attachments')->where('attachable_type', Program::class)->get() as $row) {
                    DB::table('program_documents')->insert([
                        'program_id' => $row->attachable_id,
                        'name' => $row->name,
                        'file_path' => $row->file_path,
                        'mime_type' => $row->mime_type,
                        'size' => $row->size,
                        'uploaded_by' => $row->uploaded_by,
                        'created_at' => $row->created_at,
                        'updated_at' => $row->updated_at,
                    ]);
                }
            }

            DB::table('attachments')->delete();
        });
    }
};
