<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('security_events', function (Blueprint $table) {
            $table->id();
            $table->string('event_type', 50)->index();
            $table->string('username')->nullable()->index();
            $table->string('ip_address', 45)->index();
            $table->string('source_system', 100)->index();
            $table->string('location')->nullable();
            $table->string('user_agent')->nullable();
            $table->json('metadata')->nullable();
            $table->boolean('is_suspicious')->default(false)->index();
            $table->timestamps();

            $table->index(['event_type', 'created_at']);
            $table->index(['ip_address', 'event_type']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('security_events');
    }
};
