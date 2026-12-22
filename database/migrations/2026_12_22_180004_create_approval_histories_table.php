<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id');
            $table->foreignId('user_id');
            $table->foreignId('attachment_id');
            $table->string('action', 32);
            $table->string('previous_status', 32)->nullable();
            $table->string('new_status', 32);
            $table->text('notes')->nullable();
            $table->string('actor_name_snapshot', 255);
            $table->string('actor_role_snapshot', 32);
            $table->json('metadata_snapshot')->nullable();
            $table->timestamp('created_at');

            $table->index(['document_id', 'created_at', 'id'], 'hist_doc_time_idx');
            $table->index(['document_id', 'action', 'id'], 'hist_doc_action_idx');
            $table->index(['document_id', 'attachment_id'], 'hist_doc_attachment_idx');
            $table->index(['user_id', 'created_at', 'id'], 'hist_actor_idx');
            $table->foreign(['document_id'], 'approval_his_document_id_fk')
                ->references(['id'])->on('documents')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['user_id'], 'approval_his_user_id_fk')
                ->references(['id'])->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['document_id', 'attachment_id'], 'approval_his_document_id_attachment_id_fk')
                ->references(['document_id', 'id'])->on('document_attachments')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_histories');
    }
};
