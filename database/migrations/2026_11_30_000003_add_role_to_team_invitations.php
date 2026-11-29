<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('technician_invitations', 'role')) {
            Schema::table('technician_invitations', function (Blueprint $table) {
                $table->string('role', 20)->default('technician')->after('email');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('technician_invitations', 'role')) {
            Schema::table('technician_invitations', fn (Blueprint $table) => $table->dropColumn('role'));
        }
    }
};
