
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();

            // Informasi perusahaan
            $table->string('name', 255);

            // Subdomain unik setiap perusahaan
            $table->string('subdomain', 100)->unique();

            // Paket berlangganan
            $table->string('plan', 50)->default('trial');

            // Masa berlaku trial
            $table->timestamp('trial_ends_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
