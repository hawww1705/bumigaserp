<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_cost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->string('kategori', 40);
            $table->string('nama', 180);
            $table->decimal('qty', 14, 4)->default(1);
            $table->decimal('tarif', 18, 2)->default(0);
            $table->string('basis', 20)->default('per_bulan'); // per_bulan, per_rit, per_m3, per_hari
            $table->decimal('total', 18, 2)->default(0);
            $table->boolean('is_manual_override')->default(false);
            $table->string('penerima_fee', 120)->nullable();
            $table->json('meta_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['quotation_id', 'kategori']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_cost_items');
    }
};
