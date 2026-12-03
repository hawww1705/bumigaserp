<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('distance_caches', function (Blueprint $table) {
            $table->id();
            $table->string('cache_key', 64)->unique();
            $table->decimal('origin_lat', 10, 7);
            $table->decimal('origin_lng', 10, 7);
            $table->decimal('dest_lat', 10, 7);
            $table->decimal('dest_lng', 10, 7);
            $table->decimal('distance_km', 10, 2);
            $table->string('duration_text', 80)->nullable();
            $table->text('encoded_polyline')->nullable();
            $table->string('provider', 30)->default('google_routes');
            $table->json('raw_response')->nullable();
            $table->timestamp('calculated_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('distance_caches');
    }
};
