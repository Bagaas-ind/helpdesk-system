
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The original users migration already creates tenant_id on clean installs.
        // Existing databases may have been created before that change, so add it only
        // when absent. Never duplicate the column or overwrite existing tenant data.
        if (! Schema::hasColumn('users', 'tenant_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->foreignId('tenant_id')
                    ->nullable()
                    ->after('id')
                    ->constrained('tenants')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        // Intentionally retain tenant_id: it may have originated in the base users
        // migration or contain production tenant assignments. Removing it is destructive.
    }
};
