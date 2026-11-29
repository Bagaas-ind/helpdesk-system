<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            
            // TAMBAHKAN INI: Relasi ke Tenant (Nullable untuk Super Admin)
            $t->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            
            $t->string('name', 120);
            $t->string('email')->unique(); // Email tetap global unik
            $t->timestamp('email_verified_at')->nullable();
            $t->string('password');
            $t->string('role', 20)->default('employee')->index(); // pastikan role 'company_admin' masuk di logic Anda
            $t->string('locale', 5)->default('id');
            $t->string('google_id')->nullable()->unique();
            $t->boolean('is_active')->default(true)->index();
            $t->timestamp('last_login_at')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $t) {
            $t->string('email')->primary();
            $t->string('token');
            $t->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sessions');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
    }
};