<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\MonetData;

class LosReport extends Model
{
    use HasFactory;

    protected $table = 'los_reports'; // Pastikan nama tabel benar

    protected $fillable = [
        'nomor_internet', // Ini akan menyimpan ND INET dari tabel monet_data
        'tl_bertugas',
        'keterangan_los',
        'waktu_terdeteksi',
        'waktu_dilaporkan',
        'is_reported',
    ];

    protected $casts = [
        'waktu_terdeteksi' => 'datetime',
        'waktu_dilaporkan' => 'datetime',
        'is_reported' => 'boolean',
    ];

    // Relasi ke MonetData (jika diperlukan untuk mendapatkan detail lainnya)
    public function monetData()
    {
        return $this->belongsTo(MonetData::class, 'nomor_internet', 'calling_station_id');
    }
}
