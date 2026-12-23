<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('inputaspirasi', function (Blueprint $table) {
            $table->integer('IDPelaporan')->autoIncrement()->primary();
            $table->integer('NIS');
            $table->integer('IDK');
            $table->string('Lokasi', 200);
            $table->string('Ket', 200);
            $table->enum('Status', ['Menunggu', 'Proses', 'Selesai', ''])->default('');
            $table->enum('Urgensi', ['Rendah', 'Sedang', 'Tinggi'])->default('Sedang');
            $table->string('Foto', 255);
            $table->dateTime('TanggalLaporan')->nullable();
            $table->integer('LastStaffReadFeedbackID')->default(0);
            $table->index('TanggalLaporan', 'idx_inputaspirasi_tanggal');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inputaspirasi');
    }
};
