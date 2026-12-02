<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('miner_audit_logs', function (Blueprint $table) {
            $table->id();
            // nullOnDelete: the history should survive even if the miner or
            // the user is removed later.
            $table->foreignId('miner_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('field', 32);
            $table->string('old_value', 255)->nullable();
            $table->string('new_value', 255)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['miner_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('miner_audit_logs');
    }
};
