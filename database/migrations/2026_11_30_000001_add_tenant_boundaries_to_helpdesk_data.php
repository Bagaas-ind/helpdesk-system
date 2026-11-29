<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('tickets') && ! Schema::hasColumn('tickets', 'tenant_id')) {
            Schema::table('tickets', function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                $table->index(['tenant_id', 'status']);
            });
        }

        if (Schema::hasTable('ticket_categories') && ! Schema::hasColumn('ticket_categories', 'tenant_id')) {
            Schema::table('ticket_categories', function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                $table->index(['tenant_id', 'is_active']);
            });
        }

        if (Schema::hasTable('technician_invitations') && ! Schema::hasColumn('technician_invitations', 'tenant_id')) {
            Schema::table('technician_invitations', function (Blueprint $table) {
                $table->foreignId('tenant_id')->nullable()->after('id')->constrained('tenants')->nullOnDelete();
                $table->index(['tenant_id', 'email']);
            });
        }

        // Backfill tickets from their reporter's existing workspace. Unresolvable legacy
        // records remain tenant-less and are intentionally invisible to workspace users.
        if (Schema::hasTable('tickets') && Schema::hasColumn('tickets', 'tenant_id')) {
            DB::table('tickets')
                ->join('users', 'users.id', '=', 'tickets.user_id')
                ->whereNull('tickets.tenant_id')
                ->whereNotNull('users.tenant_id')
                ->update(['tickets.tenant_id' => DB::raw('users.tenant_id')]);
        }

        if (Schema::hasTable('technician_invitations') && Schema::hasColumn('technician_invitations', 'tenant_id')) {
            DB::table('technician_invitations')
                ->join('users', 'users.id', '=', 'technician_invitations.invited_by_id')
                ->whereNull('technician_invitations.tenant_id')
                ->whereNotNull('users.tenant_id')
                ->update(['technician_invitations.tenant_id' => DB::raw('users.tenant_id')]);
        }

        // Categories were previously global. Split each category into one row per
        // workspace represented by its tickets, and remap those tickets safely.
        if (Schema::hasTable('ticket_categories') && Schema::hasColumn('ticket_categories', 'tenant_id')) {
            $categories = DB::table('ticket_categories')->whereNull('tenant_id')->get();
            $tenantIds = DB::table('tenants')->pluck('id');

            foreach ($categories as $category) {
                $usedBy = DB::table('tickets')
                    ->where('category_id', $category->id)
                    ->whereNotNull('tenant_id')
                    ->distinct()
                    ->pluck('tenant_id');

                $targets = $usedBy->isNotEmpty() ? $usedBy : $tenantIds;
                $firstTenant = $targets->first();

                if ($firstTenant === null) {
                    continue;
                }

                DB::table('ticket_categories')->where('id', $category->id)->update(['tenant_id' => $firstTenant]);

                foreach ($targets->skip(1) as $tenantId) {
                    $newId = DB::table('ticket_categories')->insertGetId([
                        'tenant_id' => $tenantId,
                        'name' => $category->name,
                        'slug' => substr($category->slug, 0, 150) . '-tenant-' . $tenantId,
                        'is_active' => $category->is_active,
                        'created_at' => $category->created_at,
                        'updated_at' => $category->updated_at,
                    ]);

                    DB::table('tickets')
                        ->where('category_id', $category->id)
                        ->where('tenant_id', $tenantId)
                        ->update(['category_id' => $newId]);
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['technician_invitations', 'ticket_categories', 'tickets'] as $tableName) {
            if (! Schema::hasTable($tableName) || ! Schema::hasColumn($tableName, 'tenant_id')) {
                continue;
            }

            Schema::table($tableName, function (Blueprint $table) {
                $table->dropConstrainedForeignId('tenant_id');
            });
        }
    }
};
