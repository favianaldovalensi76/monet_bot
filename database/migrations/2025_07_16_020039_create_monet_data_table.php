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
        Schema::create('monet_data', function (Blueprint $table) {
            $table->id();

            // Kolom Utama & Informasi Dasar
            $table->string('id_probe')->nullable();
            $table->string('ip_embassy')->nullable();
            $table->string('type')->nullable();
            $table->string('calling_station_id')->unique()->comment('ID unik untuk setiap koneksi');
            $table->string('ip_ne')->nullable();
            $table->string('id_customer')->nullable()->index();
            $table->string('location')->nullable();

            // Kolom DSLAM/MSAN (nullable karena tidak semua data adalah DSLAM)
            $table->string('adsl_link_status')->nullable();
            $table->integer('up_line_rate')->nullable();
            $table->decimal('up_snr', 8, 2)->nullable();
            $table->decimal('up_attenuation', 8, 2)->nullable();
            $table->integer('up_attainable_rate')->nullable();
            $table->integer('down_line_rate')->nullable();
            $table->decimal('down_snr', 8, 2)->nullable();
            $table->decimal('down_attenuation', 8, 2)->nullable();
            $table->integer('down_attainable_rate')->nullable();
            
            // Kolom GPON (nullable karena tidak semua data adalah GPON)
            $table->string('onu_link_status')->nullable();
            $table->string('onu_type')->nullable();
            $table->string('onu_serial_number')->nullable();
            $table->decimal('fiber_length', 8, 2)->nullable();
            $table->decimal('olt_tx_dbm', 8, 2)->nullable();
            $table->decimal('olt_rx_dbm', 8, 2)->nullable();
            $table->decimal('onu_tx_dbm', 8, 2)->nullable();
            $table->decimal('onu_rx_dbm', 8, 2)->nullable();
            $table->string('traffic_profile_up')->nullable();
            $table->string('traffic_profile_down')->nullable();

            // Kolom Data Sesi & Lainnya
            $table->string('framed_ip_address')->nullable();
            $table->string('mac_address')->nullable();
            $table->timestamp('last_seen')->nullable();
            $table->timestamp('acct_start_time')->nullable();
            $table->timestamp('acct_stop_time')->nullable();
            $table->string('acct_session_time')->nullable();
            $table->bigInteger('up_bytes')->nullable();
            $table->bigInteger('down_bytes')->nullable();
            $table->string('status_koneksi')->nullable()->index();
            $table->string('nas_ip_address')->nullable();
            
            $table->timestamps(); // created_at, updated_at
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('monet_data');
    }
};