<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gateway_logs', function (Blueprint $table) {
            $table->id();

            $table->uuid('consumer_id')->nullable()->index();
            $table->uuid('service_id')->nullable();
            $table->string('service_name')->nullable()->index();
            $table->uuid('route_id')->nullable();

            $table->string('method', 16)->nullable();
            $table->string('uri', 2048)->nullable();
            $table->unsignedSmallInteger('response_status')->nullable();

            $table->unsignedInteger('latency_request')->nullable();
            $table->unsignedInteger('latency_proxy')->nullable();
            $table->unsignedInteger('latency_gateway')->nullable();

            $table->ipAddress('client_ip')->nullable();

            // created_at: quando a requisição ocorreu originalmente no Gateway (extraído de `started_at` do log).
            // processed_at: quando este sistema inseriu o registro no banco (momento do insert).
            $table->timestamp('created_at')->index();
            $table->timestamp('processed_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_logs');
    }
};
