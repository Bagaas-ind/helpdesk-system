<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (! Schema::hasColumn('tenants', 'support_email')) {
                $table->string('support_email')->nullable();
            }
            if (! Schema::hasColumn('tenants', 'default_locale')) {
                $table->string('default_locale', 5)->default('id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            if (Schema::hasColumn('tenants', 'default_locale')) {
                $table->dropColumn('default_locale');
            }
            if (Schema::hasColumn('tenants', 'support_email')) {
                $table->dropColumn('support_email');
            }
        });
    }
};
