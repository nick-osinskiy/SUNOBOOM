<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('access_requests', function (Blueprint $table): void {
            // Existing reviewed rows remain in history without an invented decision.
            $table->string('decision', 8)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->dropColumn('decision');
        });
    }
};
