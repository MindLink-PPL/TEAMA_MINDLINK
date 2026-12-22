<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('data_access_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 50)->nullable()->index();
            $table->string('actor_label', 120)->nullable();
            $table->string('action', 80)->index();
            $table->string('resource_type', 80)->index();
            $table->string('resource_ref', 100)->nullable();
            $table->string('outcome', 30)->default('allowed')->index();
            $table->string('http_method', 10);
            $table->string('route_name', 120)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->string('context_summary', 255)->nullable();
            $table->timestamp('accessed_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_access_audit_logs');
    }
};
