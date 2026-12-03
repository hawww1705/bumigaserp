<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prs_tariffs', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 120);
            $table->decimal('kapasitas_m3_jam', 12, 2);
            $table->decimal('tarif_bulanan', 18, 2);
            $table->boolean('include_gas_meter')->default(true);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index('kapasitas_m3_jam');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prs_tariffs');
    }
};
