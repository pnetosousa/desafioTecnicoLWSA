<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('log_ingestion_states', function (Blueprint $table) {
            $table->id();
            $table->string('file_path')->unique();
            $table->unsignedBigInteger('bytes_processed')->default(0);
            $table->unsignedBigInteger('lines_processed')->default(0);
            $table->unsignedBigInteger('lines_skipped')->default(0);
            $table->timestamp('last_processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_ingestion_states');
    }
};
