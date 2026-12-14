<?php

use App\Support\AccessRequestNumbers;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('access_request_numbers', function (Blueprint $table): void {
            // No link to a person or request is retained here, only issued numbers.
            $table->unsignedInteger('number')->primary();
        });
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->unsignedInteger('public_number')->nullable()->unique();
        });
        DB::transaction(function (): void {
            DB::table('access_requests')->select('id')->whereNull('public_number')->chunkById(500, function ($rows): void {
                foreach ($rows as $row) {
                    $number = AccessRequestNumbers::reserve();
                    DB::table('access_requests')->where('id', $row->id)->update(['public_number' => $number]);
                }
            });
        });
    }

    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->dropUnique(['public_number']);
        });
        Schema::table('access_requests', function (Blueprint $table): void {
            $table->dropColumn('public_number');
        });
        Schema::dropIfExists('access_request_numbers');
    }
};
