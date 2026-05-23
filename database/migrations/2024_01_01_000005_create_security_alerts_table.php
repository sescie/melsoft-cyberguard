<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('severity', 20)->default('medium')->index();
            $table->string('alert_type', 50)->index();
            $table->string('ip_address', 45)->nullable()->index();
            $table->string('username')->nullable()->index();
            $table->string('source_system')->nullable();
            $table->json('event_ids')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('resolved')->default(false)->index();
            $table->timestamp('resolved_at')->nullable();
            $table->string('resolved_by')->nullable();
            $table->timestamps();

            $table->index(['resolved', 'severity']);
            $table->index(['resolved', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_alerts');
    }
};
