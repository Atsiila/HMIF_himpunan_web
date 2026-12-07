<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('letter_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 20)->unique();
            $table->string('description')->nullable();
            $table->timestamps();
        });

        Schema::create('letter_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('period_key', 20)->unique();
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
        });

        Schema::create('incoming_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 80);
            $table->string('reference_number', 80)->nullable()->unique();
            $table->foreignId('letter_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sender');
            $table->date('letter_date');
            $table->date('received_date');
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->enum('status', ['new', 'disposed', 'archived'])->default('new');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('received_date');
        });

        Schema::create('outgoing_letters', function (Blueprint $table) {
            $table->id();
            $table->string('letter_number', 80);
            $table->foreignId('letter_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('recipient');
            $table->date('letter_date');
            $table->string('subject');
            $table->longText('body')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('status', ['draft', 'pending', 'approved', 'sent', 'archived'])->default('draft');
            $table->foreignId('signed_by')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('letter_date');
        });

        Schema::create('dispositions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incoming_letter_id')->constrained()->cascadeOnDelete();
            $table->foreignId('from_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('to_member_id')->nullable()->constrained('members')->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->text('note')->nullable();
            $table->enum('status', ['pending', 'processed', 'done'])->default('pending');
            $table->timestamps();
        });

        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('category', 60)->default('umum');
            $table->string('file_path');
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size')->default(0);
            $table->foreignId('management_period_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_public')->default(false);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('meetings', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('agenda')->nullable();
            $table->foreignId('department_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('program_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('management_period_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('scheduled_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('location')->nullable();
            $table->string('online_link')->nullable();
            $table->enum('status', ['planned', 'ongoing', 'done', 'canceled'])->default('planned');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index('scheduled_at');
        });

        Schema::create('meeting_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->enum('status', ['invited', 'confirmed', 'attended', 'absent'])->default('invited');
            $table->timestamp('checked_in_at')->nullable();
            $table->timestamps();
            $table->unique(['meeting_id', 'member_id']);
        });

        Schema::create('meeting_minutes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->longText('content');
            $table->text('decisions')->nullable();
            $table->foreignId('note_taker')->nullable()->constrained('members')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('meeting_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meeting_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('file_path');
            $table->unsignedInteger('size')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meeting_attachments');
        Schema::dropIfExists('meeting_minutes');
        Schema::dropIfExists('meeting_participants');
        Schema::dropIfExists('meetings');
        Schema::dropIfExists('documents');
        Schema::dropIfExists('dispositions');
        Schema::dropIfExists('outgoing_letters');
        Schema::dropIfExists('incoming_letters');
        Schema::dropIfExists('letter_sequences');
        Schema::dropIfExists('letter_categories');
    }
};
