<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Make device_commands.issued_by nullable so that
     * system-generated commands (e.g., auto-sync config on device boot)
     * can be queued without requiring a user ID.
     */
    public function up(): void
    {
        Schema::table('device_commands', function (Blueprint $table) {
            // Drop the existing FK constraint first, then re-add as nullable
            $table->dropForeign(['issued_by']);
            $table->foreignId('issued_by')->nullable()->change();
            $table->foreign('issued_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('device_commands', function (Blueprint $table) {
            $table->dropForeign(['issued_by']);
            $table->foreignId('issued_by')->nullable(false)->change();
            $table->foreign('issued_by')->references('id')->on('users');
        });
    }
};
