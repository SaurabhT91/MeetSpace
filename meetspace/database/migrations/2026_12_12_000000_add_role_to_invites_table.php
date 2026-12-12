<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Invites now record which account type they grant, and the token column
     * holds a SHA-256 hash of the emailed token instead of the token itself.
     */
    public function up(): void
    {
        Schema::table('invites', function (Blueprint $table) {
            $table->enum('invited_as', ['owner', 'consumer'])->default('consumer')->after('receivers_email');
            $table->unique('token');
        });
    }

    public function down(): void
    {
        Schema::table('invites', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn('invited_as');
        });
    }
};
