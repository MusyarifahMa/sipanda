<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Existing users are retained but unprovisioned (role NULL, is_active false).
        // No role/active assignment to existing accounts is performed.
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 32)->nullable();
            $table->boolean('is_active')->default(false);

            $table->index(['role', 'is_active'], 'users_role_active_idx');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex('users_role_active_idx');
            $table->dropColumn(['role', 'is_active']);
        });
    }
};
