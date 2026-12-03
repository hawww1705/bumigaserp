<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cost_templates', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->text('deskripsi')->nullable();
            $table->foreignId('prs_tariff_id')->nullable()->constrained('prs_tariffs')->nullOnDelete();
            $table->string('solar_mode', 20)->default('manual'); // otomatis | manual
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('cost_template_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cost_template_id')->constrained('cost_templates')->cascadeOnDelete();
            $table->string('kategori', 40);
            $table->string('nama', 180);
            $table->decimal('qty', 14, 4)->default(1);
            $table->decimal('tarif', 18, 2)->default(0);
            $table->string('basis', 20)->default('per_bulan'); // per_bulan, per_rit, per_m3, per_hari
            $table->string('penerima_fee', 120)->nullable();
            $table->json('meta_json')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cost_template_items');
        Schema::dropIfExists('cost_templates');
    }
};
