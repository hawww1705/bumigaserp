<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fuel_references', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('nama', 100);
            $table->string('satuan', 30);
            $table->decimal('btu_per_unit', 18, 4);
            $table->text('keterangan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('fuel_reference_audits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fuel_reference_id')->constrained('fuel_references')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->string('old_nama', 100);
            $table->string('new_nama', 100);
            $table->string('old_satuan', 30);
            $table->string('new_satuan', 30);
            $table->decimal('old_btu_per_unit', 18, 4);
            $table->decimal('new_btu_per_unit', 18, 4);
            $table->text('reason')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fuel_reference_audits');
        Schema::dropIfExists('fuel_references');
    }
};
