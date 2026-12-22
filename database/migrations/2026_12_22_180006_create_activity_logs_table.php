<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable();
            $table->string('activity', 48);
            $table->text('description');
            $table->string('actor_name_snapshot', 255)->nullable();
            $table->string('actor_role_snapshot', 32)->nullable();
            $table->foreignId('document_id')->nullable();
            $table->timestamp('created_at');

            $table->index(['created_at', 'id'], 'logs_time_idx');
            $table->index(['user_id', 'created_at', 'id'], 'logs_actor_time_idx');
            $table->index(['activity', 'created_at', 'id'], 'logs_activity_time_idx');
            $table->index(['document_id'], 'logs_doc_idx');
            $table->foreign(['user_id'], 'activity_log_user_id_fk')
                ->references(['id'])->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['document_id'], 'activity_log_document_id_fk')
                ->references(['id'])->on('documents')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};
