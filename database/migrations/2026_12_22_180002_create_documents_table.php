<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->foreignId('category_id')->nullable();
            $table->string('title', 255)->nullable();
            $table->string('document_number', 100)->nullable();
            $table->date('document_date')->nullable();
            $table->text('description')->nullable();
            $table->string('status', 32)->default('draft');
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('last_submitted_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status', 'last_submitted_at', 'id'], 'docs_owner_status_idx');
            $table->index(['status', 'last_submitted_at', 'id'], 'docs_status_queue_idx');
            $table->index(['submitted_at', 'id'], 'docs_submitted_idx');
            $table->index(['category_id'], 'docs_category_idx');
            $table->index(['document_number'], 'docs_number_idx');
            $table->foreign(['user_id'], 'documents_user_id_fk')
                ->references(['id'])->on('users')
                ->restrictOnUpdate()->restrictOnDelete();
            $table->foreign(['category_id'], 'documents_category_id_fk')
                ->references(['id'])->on('document_categories')
                ->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
