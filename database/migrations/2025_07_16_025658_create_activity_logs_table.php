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
        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('set null'); // Siapa yang melakukan aksi (nullable jika sistem/guest)
            $table->string('event_type'); // Contoh: 'csv_upload', 'los_reason_update', 'login', 'telegram_report_sent'
            $table->string('subject_type')->nullable(); // Model yang terpengaruh (e.g., 'App\Models\MonetData', 'App\Models\LosReport')
            $table->unsignedBigInteger('subject_id')->nullable(); // ID dari model yang terpengaruh
            $table->text('description')->nullable(); // Deskripsi singkat
            $table->json('properties')->nullable(); // Detail tambahan dalam bentuk JSON (e.g., nama file, old_values, new_values, number of records)
            $table->string('ip_address')->nullable();
            $table->string('user_agent')->nullable(); // Browser/OS info
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']); // Untuk performa query
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
    }
};