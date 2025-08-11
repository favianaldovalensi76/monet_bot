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
        Schema::create('los_reports', function (Blueprint $table) {
            $table->id();
            $table->string('nomor_internet'); // Menggunakan nomor internet sebagai identifier unik dari monet_data
            $table->string('tl_bertugas')->nullable(); // TL Bertugas
            $table->text('keterangan_los')->nullable(); // Alasan TL
            $table->timestamp('waktu_terdeteksi')->nullable(); // Waktu Terdeteksi (sama dengan Last Seen di monet_data)
            $table->timestamp('waktu_dilaporkan')->nullable(); // Waktu Dilaporkan (via Bot)
            $table->boolean('is_reported')->default(false); // Status laporan
            $table->timestamps();

            // Foreign key constraint (opsional tapi disarankan jika nomor_internet unik di monet_data)
            // Jika nomor_internet tidak unik di monet_data, ini tidak bisa menjadi foreign key.
            // Jika ini hanya string, pastikan validasi di aplikasi.
            // $table->foreign('nomor_internet')->references('nomor_internet')->on('monet_data')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('los_reports');
    }
};