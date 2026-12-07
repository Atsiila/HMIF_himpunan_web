<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('positions', function (Blueprint $table) {
            $table->index('tier');
            $table->foreign('tier')
                ->references('slug')
                ->on('position_tiers')
                ->cascadeOnUpdate()
                ->restrictOnDelete();
        });

        Schema::table('achievements', function (Blueprint $table) {
            $table->index('category');
            $table->index(['level', 'is_published', 'achieved_at'], 'achievements_filter_idx');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->index(['status', 'batch'], 'members_status_batch_idx');
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->index(['status', 'is_published'], 'programs_status_pub_idx');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->index(['status', 'is_published', 'start_at'], 'events_filter_idx');
        });

        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->index(['status', 'type', 'transaction_date'], 'finance_tx_filter_idx');
        });

        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->index(['status', 'letter_date'], 'incoming_letters_filter_idx');
        });

        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->index(['status', 'letter_date'], 'outgoing_letters_filter_idx');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->index(['published_at', 'expires_at'], 'announcements_window_idx');
        });

        Schema::table('organization_milestones', function (Blueprint $table) {
            $table->index(['is_published', 'sort_order'], 'milestones_pub_sort_idx');
        });

        Schema::table('organization_statements', function (Blueprint $table) {
            $table->index(['type', 'is_published'], 'statements_type_pub_idx');
        });

        Schema::table('aspirations', function (Blueprint $table) {
            $table->index(['status', 'category'], 'aspirations_status_cat_idx');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->index('status', 'contact_messages_status_idx');
        });

        Schema::table('inventory_loans', function (Blueprint $table) {
            $table->index(['status', 'due_at'], 'inventory_loans_status_due_idx');
        });
    }

    public function down(): void
    {
        Schema::table('inventory_loans', function (Blueprint $table) {
            $table->dropIndex('inventory_loans_status_due_idx');
        });

        Schema::table('contact_messages', function (Blueprint $table) {
            $table->dropIndex('contact_messages_status_idx');
        });

        Schema::table('aspirations', function (Blueprint $table) {
            $table->dropIndex('aspirations_status_cat_idx');
        });

        Schema::table('organization_statements', function (Blueprint $table) {
            $table->dropIndex('statements_type_pub_idx');
        });

        Schema::table('organization_milestones', function (Blueprint $table) {
            $table->dropIndex('milestones_pub_sort_idx');
        });

        Schema::table('announcements', function (Blueprint $table) {
            $table->dropIndex('announcements_window_idx');
        });

        Schema::table('outgoing_letters', function (Blueprint $table) {
            $table->dropIndex('outgoing_letters_filter_idx');
        });

        Schema::table('incoming_letters', function (Blueprint $table) {
            $table->dropIndex('incoming_letters_filter_idx');
        });

        Schema::table('finance_transactions', function (Blueprint $table) {
            $table->dropIndex('finance_tx_filter_idx');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropIndex('events_filter_idx');
        });

        Schema::table('programs', function (Blueprint $table) {
            $table->dropIndex('programs_status_pub_idx');
        });

        Schema::table('members', function (Blueprint $table) {
            $table->dropIndex('members_status_batch_idx');
        });

        Schema::table('achievements', function (Blueprint $table) {
            $table->dropIndex(['category']);
            $table->dropIndex('achievements_filter_idx');
        });

        Schema::table('positions', function (Blueprint $table) {
            $table->dropForeign(['tier']);
            $table->dropIndex(['tier']);
        });
    }
};
