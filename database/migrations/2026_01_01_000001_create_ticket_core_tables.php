<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_categories', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->string('name', 100);
            $t->string('slug', 120);
            $t->boolean('is_active')->default(true)->index();
            $t->timestamps();
            
            // UBAH UNIQUE: Unik per tenant, bukan global
            $t->unique(['tenant_id', 'name']);
            $t->unique(['tenant_id', 'slug']);
        });

        Schema::create('ticket_sequences', function (Blueprint $t) {
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->unsignedSmallInteger('year');
            $t->unsignedBigInteger('last_number')->default(0);
            
            // UBAH PRIMARY KEY: Sequence dihitung per tenant per tahun
            $t->primary(['tenant_id', 'year']);
        });

        Schema::create('tickets', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->string('reference', 20); // Hapus unique di sini, kita buat composite unique di bawah
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('assigned_to_id')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('category_id')->constrained('ticket_categories')->restrictOnDelete();
            $t->string('subject', 160);
            $t->text('description');
            $t->string('priority', 20)->default('medium')->index();
            $t->string('status', 20)->default('open')->index();
            $t->text('resolution_notes')->nullable();
            $t->timestamp('assigned_at')->nullable();
            $t->timestamp('resolved_at')->nullable();
            $t->timestamp('closed_at')->nullable();
            $t->unsignedSmallInteger('reopen_count')->default(0);
            $t->timestamps();
            $t->softDeletes();
            
            // UBAH INDEX & UNIQUE
            $t->unique(['tenant_id', 'reference']);
            $t->index(['tenant_id', 'user_id', 'created_at']);
            $t->index(['tenant_id', 'assigned_to_id', 'status']);
            $t->index(['tenant_id', 'category_id', 'created_at']);
            $t->index(['tenant_id', 'status', 'created_at']);
        });

        Schema::create('ticket_comments', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI (Opsional tapi disarankan untuk mempercepat query)
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $t->text('body');
            $t->boolean('is_internal_note')->default(false);
            $t->timestamps();
            $t->index(['tenant_id', 'ticket_id', 'created_at']);
        });

        Schema::create('ticket_status_histories', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('from_status', 20)->nullable();
            $t->string('to_status', 20);
            $t->text('note')->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['tenant_id', 'ticket_id', 'created_at']);
        });

        Schema::create('ticket_activities', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80);
            $t->json('metadata')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('created_at')->useCurrent();
            $t->index(['tenant_id', 'ticket_id', 'created_at']);
        });

        Schema::create('ticket_attachments', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->foreignId('ticket_id')->constrained()->cascadeOnDelete();
            $t->foreignId('comment_id')->nullable()->constrained('ticket_comments')->nullOnDelete();
            $t->foreignId('uploaded_by_id')->constrained('users')->restrictOnDelete();
            $t->string('disk', 30)->default('local');
            $t->string('path', 500);
            $t->string('original_name', 255);
            $t->string('mime_type', 100);
            $t->unsignedBigInteger('size');
            $t->boolean('is_internal')->default(false);
            $t->timestamps();
            $t->index(['tenant_id', 'ticket_id']);
        });

        Schema::create('otp_verifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 255);
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('last_sent_at');
            $t->timestamp('consumed_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'consumed_at']);
        });

        Schema::create('technician_invitations', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->string('email')->index();
            $t->string('name', 120)->nullable();
            $t->string('token_hash', 64)->unique();
            $t->foreignId('invited_by_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('expires_at');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamp('revoked_at')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->nullable()->constrained('tenants')->cascadeOnDelete();
            
            $t->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('action', 80)->index();
            $t->string('subject_type', 80)->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('metadata')->nullable();
            $t->string('ip_address', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
            $t->index(['tenant_id', 'subject_type', 'subject_id']);
        });

        Schema::create('settings', function (Blueprint $t) {
            // TAMBAHKAN INI
            $t->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            
            $t->string('key', 80);
            $t->text('value')->nullable();
            $t->timestamp('updated_at')->nullable();
            
            // UBAH PRIMARY KEY
            $t->primary(['tenant_id', 'key']);
        });

        Schema::create('notifications', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->string('type');
            $t->morphs('notifiable');
            $t->text('data');
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['notifications', 'settings', 'audit_logs', 'technician_invitations', 'otp_verifications', 'ticket_attachments', 'ticket_activities', 'ticket_status_histories', 'ticket_comments', 'tickets', 'ticket_sequences', 'ticket_categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};