<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enterprise_systems', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique()->index();
            $table->text('description')->nullable();
            $table->string('contact_email')->nullable();
            $table->string('secret_key')->unique()->index();
            $table->string('status', 20)->default('active')->index(); // active | inactive | suspended
            $table->string('environment', 20)->default('production'); // production | staging | development
            $table->json('allowed_ips')->nullable();   // empty = any IP allowed
            $table->unsignedBigInteger('event_count')->default(0);
            $table->unsignedBigInteger('alert_count')->default(0);
            $table->timestamp('last_ping_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // Add enterprise_system_id to security_events
        Schema::table('security_events', function (Blueprint $table) {
            $table->foreignId('enterprise_system_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('enterprise_systems')
                  ->nullOnDelete();
        });

        // Add enterprise_system_id to security_alerts
        Schema::table('security_alerts', function (Blueprint $table) {
            $table->foreignId('enterprise_system_id')
                  ->nullable()
                  ->after('id')
                  ->constrained('enterprise_systems')
                  ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('security_alerts', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\EnterpriseSystem::class);
        });
        Schema::table('security_events', function (Blueprint $table) {
            $table->dropForeignIdFor(\App\Models\EnterpriseSystem::class);
        });
        Schema::dropIfExists('enterprise_systems');
    }
};
