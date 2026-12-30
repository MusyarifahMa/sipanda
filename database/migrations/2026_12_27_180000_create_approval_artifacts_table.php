<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('approval_artifacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_history_id')->unique();
            $table->string('verification_id', 48)->unique();
            $table->string('state', 16);
            $table->char('source_sha256', 64);
            $table->unsignedSmallInteger('attempt_count')->default(0);
            $table->string('lease_token', 48)->nullable();
            $table->timestamp('lease_until')->nullable();
            $table->timestamp('next_attempt_at')->nullable();
            $table->string('failure_code', 40)->nullable();
            $table->string('private_path', 255)->nullable()->unique();
            $table->char('final_sha256', 64)->nullable();
            $table->unsignedBigInteger('final_size')->nullable();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->index(['state', 'next_attempt_at'], 'artifacts_queue_idx');
            $table->index(['state', 'lease_until'], 'artifacts_lease_idx');
            $table->foreign('approval_history_id', 'artifact_approval_history_fk')
                ->references('id')->on('approval_histories')->restrictOnUpdate()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Do not destroy requests, proofs or retry state on a populated installation.
        if (DB::table('approval_artifacts')->exists()) {
            throw new RuntimeException('Approval artifacts exist; rollback requires an approved retention plan.');
        }
        Schema::dropIfExists('approval_artifacts');
    }
};
