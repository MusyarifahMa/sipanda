<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('document_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id');
            $table->foreignId('uploaded_by');
            $table->unsignedInteger('version');
            $table->string('original_name', 255);
            $table->string('stored_name', 100);
            $table->string('file_path', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('file_size');
            $table->timestamp('created_at');

            $table->unique(['document_id', 'version'], 'attachments_doc_version_uq');
            $table->unique(['document_id', 'id'], 'attachments_doc_id_uq');
            $table->unique(['file_path'], 'attachments_path_uq');
            $table->index(['uploaded_by'], 'attachments_uploader_idx');
            $table->foreign(['document_id'], 'document_att_document_id_fk')
                ->references(['id'])->on('documents')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['uploaded_by'], 'document_att_uploaded_by_fk')
                ->references(['id'])->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_attachments');
    }
};
