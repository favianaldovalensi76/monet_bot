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
        Schema::table('monet_data', function (Blueprint $table) {
            // Add missing columns used in the application
            $table->string('status')->nullable()->index()->comment('Status koneksi: Online, LOS, Offline');
            $table->string('tl_nd_inet')->nullable()->index()->comment('Nomor Internet/ND');
            $table->string('witel')->nullable()->index()->comment('Wilayah/lokasi');
            $table->timestamp('last_updated')->nullable()->comment('Timestamp update terakhir');
            
            // Add other missing columns used in MonetController
            $table->string('type_koneksi')->nullable();
            $table->integer('upstream_line_rate_kbps')->nullable();
            $table->decimal('upstream_snr_db', 8, 2)->nullable();
            $table->decimal('upstream_attenuation_db', 8, 2)->nullable();
            $table->integer('upstream_attainable_rate_kbps')->nullable();
            $table->integer('downstream_line_rate_kbps')->nullable();
            $table->decimal('downstream_snr_db', 8, 2)->nullable();
            $table->decimal('downstream_attenuation_db', 8, 2)->nullable();
            $table->integer('downstream_attainable_rate_kbps')->nullable();
            $table->decimal('onu_rx_level', 8, 2)->nullable();
            $table->timestamp('last_seen_original')->nullable();
            $table->string('status_koneksi_original')->nullable();
            $table->string('location_original')->nullable();
            $table->boolean('is_new_los')->default(false);
            $table->timestamp('offline_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->string('tl_reason')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('monet_data', function (Blueprint $table) {
            $table->dropColumn([
                'status', 'tl_nd_inet', 'witel', 'last_updated',
                'type_koneksi', 'upstream_line_rate_kbps', 'upstream_snr_db',
                'upstream_attenuation_db', 'upstream_attainable_rate_kbps',
                'downstream_line_rate_kbps', 'downstream_snr_db', 'downstream_attenuation_db',
                'downstream_attainable_rate_kbps', 'onu_rx_level', 'last_seen_original',
                'status_koneksi_original', 'location_original', 'is_new_los',
                'offline_at', 'reported_at', 'tl_reason'
            ]);
        });
    }
};
