<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotation_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quotation_id')->constrained('quotations')->cascadeOnDelete();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->string('action', 60);
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->text('notes')->nullable();
            $table->decimal('snapshot_omzet', 18, 2)->default(0);
            $table->decimal('snapshot_biaya', 18, 2)->default(0);
            $table->decimal('snapshot_untung', 18, 2)->default(0);
            $table->decimal('snapshot_margin_persen', 10, 4)->default(0);
            $table->decimal('snapshot_penghematan', 18, 2)->nullable();
            $table->decimal('snapshot_harga_jual_usd', 18, 6)->default(0);
            $table->timestamp('created_at')->useCurrent();

            $table->index(['quotation_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotation_events');
    }
};
