<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->string('decision_reason', 1000)->nullable();
            $table->string('notification_status', 24)->nullable();
            $table->unsignedInteger('decision_version')->default(0);
        });
        Schema::create('access_request_decision_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('access_request_id')->constrained('access_requests')->cascadeOnDelete();
            $table->string('decision', 8)->nullable();
            $table->string('reason', 1000)->nullable();
            $table->string('notification_status', 24)->nullable();
            $table->timestamp('decided_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_request_decision_history');
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->dropColumn(['decision_reason', 'notification_status', 'decision_version']);
        });
    }
};
