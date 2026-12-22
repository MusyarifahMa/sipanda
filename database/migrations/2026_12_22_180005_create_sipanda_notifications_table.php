<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Do not overwrite a pre-existing Laravel polymorphic notifications table.
        if (Schema::hasTable('notifications')) {
            throw new \RuntimeException('Existing notifications table conflicts with SIPANDA domain schema.');
        }

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('approval_history_id');
            $table->string('title', 255);
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at');

            $table->unique(['user_id', 'approval_history_id'], 'notif_recipient_event_uq');
            $table->index(['user_id', 'read_at', 'created_at', 'id'], 'notif_recipient_read_idx');
            $table->index(['user_id', 'created_at', 'id'], 'notif_recipient_time_idx');
            $table->index(['approval_history_id'], 'notif_history_idx');
            $table->foreign(['user_id'], 'notification_user_id_fk')
                ->references(['id'])->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['approval_history_id'], 'notification_approval_history_id_fk')
                ->references(['id'])->on('approval_histories')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
