<?php

require 'vendor/autoload.php';
require 'bootstrap/app.php';

use App\Models\MonetData;
use App\Models\LosReport;

$app = app();

echo "=== DEBUG LOS REPORT RELATION ===\n\n";

// 1. Cek total data di masing-masing tabel
$totalMonetData = MonetData::count();
$totalLosReport = LosReport::count();

echo "Total data:\n";
echo "- MonetData: {$totalMonetData}\n";
echo "- LosReport: {$totalLosReport}\n\n";

// 2. Cek data MonetData dengan status LOS
$monetDataLos = MonetData::where('status', 'LOS')->get();
echo "MonetData dengan status LOS: " . $monetDataLos->count() . "\n";

if ($monetDataLos->count() > 0) {
    echo "Sample MonetData LOS:\n";
    foreach ($monetDataLos->take(3) as $data) {
        echo "- ID: {$data->id}, ND: {$data->tl_nd_inet}, Calling Station: {$data->calling_station_id}, Status: {$data->status}\n";
    }
}
echo "\n";

// 3. Cek data LosReport
$losReports = LosReport::all();
echo "Semua LosReport: " . $losReports->count() . "\n";

if ($losReports->count() > 0) {
    echo "Sample LosReport:\n";
    foreach ($losReports->take(3) as $report) {
        echo "- ID: {$report->id}, Nomor Internet: {$report->nomor_internet}, Is Reported: " . ($report->is_reported ? 'Yes' : 'No') . "\n";
    }
}
echo "\n";

// 4. Test relasi - cari LosReport yang punya MonetData
echo "=== TEST RELASI ===\n";
$losReportsWithMonetData = LosReport::with('monetData')->get();

foreach ($losReportsWithMonetData as $report) {
    echo "LosReport ID {$report->id} (nomor_internet: {$report->nomor_internet}):\n";
    
    if ($report->monetData) {
        echo "  ✅ Ada relasi MonetData - Status: {$report->monetData->status}\n";
    } else {
        echo "  ❌ TIDAK ada relasi MonetData\n";
        
        // Coba cari manual
        $manualFind = MonetData::where('calling_station_id', $report->nomor_internet)->first();
        if ($manualFind) {
            echo "  🔍 Ditemukan manual: Status = {$manualFind->status}\n";
        } else {
            echo "  🔍 Tidak ditemukan manual juga\n";
        }
    }
    echo "\n";
}

// 5. Test query yang sama seperti di controller
echo "=== TEST QUERY CONTROLLER ===\n";
$controllerQuery = LosReport::whereHas('monetData', function($q) {
    $q->where('status', 'LOS');
})->with('monetData')->get();

echo "LosReport dengan MonetData status LOS: " . $controllerQuery->count() . "\n";

if ($controllerQuery->count() > 0) {
    foreach ($controllerQuery as $report) {
        echo "- LosReport ID {$report->id}: {$report->nomor_internet} -> MonetData Status: {$report->monetData->status}\n";
    }
} else {
    echo "❌ TIDAK ADA DATA yang match dengan query controller!\n\n";
    
    // Debug lebih lanjut
    echo "Debug manual:\n";
    
    // Cek semua distinct status di MonetData
    $allStatuses = MonetData::select('status')->distinct()->pluck('status');
    echo "Semua status di MonetData: " . $allStatuses->implode(', ') . "\n";
    
    // Cek apakah ada MonetData dengan calling_station_id yang sama dengan LosReport
    foreach ($losReports->take(3) as $report) {
        $matchingMonet = MonetData::where('calling_station_id', $report->nomor_internet)->first();
        if ($matchingMonet) {
            echo "LosReport {$report->nomor_internet} -> MonetData Status: '{$matchingMonet->status}' (length: " . strlen($matchingMonet->status) . ")\n";
        }
    }
}

echo "\n=== KESIMPULAN ===\n";
if ($controllerQuery->count() == 0 && $losReports->count() > 0 && $monetDataLos->count() > 0) {
    echo "❌ MASALAH: Ada LosReport dan MonetData LOS tapi relasi tidak bekerja\n";
    echo "Kemungkinan penyebab:\n";
    echo "1. Field calling_station_id di MonetData tidak match dengan nomor_internet di LosReport\n";
    echo "2. Status di MonetData bukan exactly 'LOS' (mungkin ada spasi atau case berbeda)\n";
    echo "3. Relasi di model salah\n";
} elseif ($controllerQuery->count() > 0) {
    echo "✅ RELASI BEKERJA: {$controllerQuery->count()} data LOS ditemukan\n";
} else {
    echo "ℹ️  Tidak ada data untuk ditest\n";
} 