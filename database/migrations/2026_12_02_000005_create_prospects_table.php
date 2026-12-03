<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('prospects', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 180);
            $table->string('bidang_usaha', 150)->nullable();
            $table->string('kota', 120)->nullable();
            $table->text('alamat')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->string('kontak_pic', 120)->nullable();
            $table->string('no_wa', 40)->nullable();
            $table->text('catatan')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index('nama');
            $table->index('kota');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('prospects');
    }
};
