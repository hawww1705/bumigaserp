<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('quotations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('root_id')->nullable()->index();
            $table->unsignedBigInteger('parent_id')->nullable()->index();
            $table->string('nomor', 40)->index();
            $table->unsignedInteger('version')->default(1);
            $table->boolean('is_latest_version')->default(true)->index();
            $table->string('status', 30)->default('draft')->index();

            $table->foreignId('prospect_id')->constrained('prospects')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('judul', 180);

            // Lokasi klien & Google Maps
            $table->text('lokasi_alamat')->nullable();
            $table->string('lokasi_kota', 120)->nullable();
            $table->decimal('lokasi_lat', 10, 7)->nullable();
            $table->decimal('lokasi_lng', 10, 7)->nullable();
            $table->decimal('jarak_km', 10, 2)->default(0);
            $table->string('jarak_source', 20)->default('manual'); // google | manual
            $table->timestamp('jarak_calculated_at')->nullable();
            $table->string('route_duration_text', 80)->nullable();
            $table->text('route_polyline')->nullable();

            // Kebutuhan klien: mode (a) fuel atau mode (b) cng_direct
            $table->string('input_mode', 20)->default('fuel'); // fuel | cng_direct
            $table->foreignId('fuel_reference_id')->nullable()->constrained('fuel_references')->nullOnDelete();
            $table->decimal('fuel_volume_bulan', 18, 4)->nullable();
            $table->string('fuel_volume_detail', 255)->nullable();
            $table->decimal('fuel_harga_satuan', 18, 2)->nullable();
            $table->decimal('cng_m3_input', 18, 4)->nullable();

            // Harga & konversi
            $table->decimal('harga_jual_rp_m3', 18, 2)->default(0);
            $table->decimal('kurs_usd', 18, 4)->default(19000);
            $table->decimal('harga_beli_usd_mmbtu', 18, 6)->default(0);
            $table->decimal('hpp_usd_mmbtu', 18, 6)->default(0);
            $table->decimal('faktor_volume', 10, 4)->default(27.8500);
            $table->decimal('faktor_harga', 10, 4)->default(27.8500);

            // Operasional & PRS
            $table->decimal('jam_operasi_hari', 6, 2)->default(8.00);
            $table->unsignedSmallInteger('hari_operasi_bulan')->default(30);
            $table->foreignId('prs_tariff_id')->nullable()->constrained('prs_tariffs')->nullOnDelete();
            $table->boolean('take_or_pay_active')->default(false);
            $table->decimal('take_or_pay_min_m3', 18, 4)->nullable();

            // Parameter Solar & Ritase
            $table->string('solar_mode', 20)->default('manual'); // otomatis | manual
            $table->decimal('solar_km_per_liter', 8, 2)->default(5.00);
            $table->decimal('solar_harga_liter', 14, 2)->default(6800.00);
            $table->decimal('solar_uang_makan', 14, 2)->default(250000.00);
            $table->unsignedSmallInteger('solar_hari')->default(30);
            $table->decimal('solar_jumlah_unit', 8, 2)->default(1.00);
            $table->decimal('solar_tarif_harian', 14, 2)->default(0.00);

            // Hasil perhitungan (disimpan DECIMAL & di-freeze saat diajukan)
            $table->decimal('calc_mmbtu_bulan', 18, 6)->default(0);
            $table->decimal('calc_m3_bulan', 18, 6)->default(0);
            $table->decimal('calc_m3_per_jam', 18, 4)->default(0);
            $table->decimal('calc_harga_jual_usd_mmbtu', 18, 6)->default(0);
            $table->decimal('calc_harga_jual_rp_mmbtu', 18, 2)->default(0);
            $table->decimal('calc_margin_usd_mmbtu', 18, 6)->default(0);
            $table->decimal('calc_margin_rp_mmbtu', 18, 2)->default(0);
            $table->decimal('calc_biaya_cng_klien_bulan', 18, 2)->default(0);
            $table->decimal('calc_margin_kotor_bulan', 18, 2)->default(0);
            $table->decimal('calc_total_biaya_bulan', 18, 2)->default(0);
            $table->decimal('calc_untung_bersih_bulan', 18, 2)->default(0);
            $table->decimal('calc_margin_persen', 10, 4)->default(0);
            $table->decimal('calc_biaya_bbm_sekarang_bulan', 18, 2)->nullable();
            $table->decimal('calc_penghematan_klien_bulan', 18, 2)->nullable();
            $table->decimal('calc_penghematan_klien_persen', 10, 4)->nullable();
            $table->decimal('calc_breakeven_rp_m3', 18, 2)->default(0);

            // Status harga & snapshot
            $table->boolean('is_price_final')->default(false);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->longText('snapshot_json')->nullable();
            $table->text('catatan_marketing')->nullable();
            $table->timestamps();

            $table->unique(['nomor', 'version']);
            $table->index(['created_by', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quotations');
    }
};
