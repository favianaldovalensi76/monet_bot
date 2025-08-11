<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MonetData extends Model
{
    use HasFactory;

    /**
     * PERBAIKAN 1: Menunjuk ke tabel 'monet_data' secara eksplisit.
     * Ini memastikan model ini selalu menggunakan tabel yang benar.
     */
    protected $table = 'monet_data';

    /**
     * PERBAIKAN 2: Menggunakan $guarded sebagai ganti $fillable.
     * Ini adalah cara yang lebih sederhana dan aman di Laravel.
     * Artinya, semua kolom boleh diisi secara massal KECUALI kolom 'id'.
     * Anda tidak perlu lagi mendaftarkan setiap kolom satu per satu.
     */
    protected $guarded = ['id'];

    /**
     * The attributes that should be cast.
     * Ini sudah benar, kita pertahankan.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'is_new_los' => 'boolean',
        'last_updated' => 'datetime',
        'offline_at' => 'datetime',
        'reported_at' => 'datetime',
        'last_seen_original' => 'datetime',
        'acct_start_time' => 'datetime',
        'acct_stop_time' => 'datetime',
    ];

    /**
     * PENAMBAHAN: Mendefinisikan relasi ke LosReport.
     * Ini akan berguna saat Anda ingin mengambil data loss dari MonnetData.
     * Relasi ini menghubungkan 'calling_station_id' di tabel ini dengan 'nomor_internet' di tabel los_reports.
     */
    public function losReport()
    {
        return $this->hasOne(LosReport::class, 'nomor_internet', 'calling_station_id');
    }

    /**
     * Accessor to get formatted witel (sto) for consistent display.
     *
     * @return string
     */
    public function getFormattedWitelAttribute()
    {
        $mapping = [
            // KEBUMEN
            'GOM' => 'GOMBONG',
            'KAK' => 'KARANGANYAR',
            'KBM' => 'KEBUMEN',
            'KTW' => 'KUTOWINANGUN ',

            // MAGELANG
            'MGE' => 'MAGELANG',
            'MTY' => 'MERTOYUDAN',

            // MUNTILAN
            'SWT' => 'SAWITAN',
            'MUN' => 'MUNTILAN',
            'MNK' => 'MUNGKID',

            // PURWOREJO
            'PWJ' => 'PURWOREJO',
            'KTA' => 'KUTOARJO',

            // TEMANGGUNG
            'TEM' => 'TEMANGGUNG',
            'PRN' => 'PARAKAN',

            // WONOSOBO
            'WOS' => 'WONOSOBO',
        ];

        $raw = strtoupper(trim($this->witel ?? $this->location ?? 'N/A'));

        return $mapping[$raw] ?? $raw;
    }

    /* SETTING ALSAN TL */

    /**
     * Accessor to get the nomor internet (ND) from id_customer.
     *
     * @return string|null
     */
    public function getNdAttribute()
    {
        return $this->tl_nd_inet;
    }
}
