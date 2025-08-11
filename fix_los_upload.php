<?php

require 'vendor/autoload.php';
require 'bootstrap/app.php';

use App\Models\MonetData;
use App\Models\LosReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

$app = app();

echo "=== FIX LOS UPLOAD & RELATION ===\n\n";

try {
    DB::beginTransaction();
    
    // 1. Bersihkan data lama untuk test clean
    echo "1. Membersihkan data lama...\n";
    MonetData::truncate();
    LosReport::truncate();
    echo "   Data berhasil dibersihkan.\n\n";
    
    // 2. Upload data CSV ke database
    echo "2. Upload data CSV ke database...\n";
    $csvFile = 'data_csv/data 1.csv';
    
    if (!file_exists($csvFile)) {
        throw new Exception("File CSV tidak ditemukan: {$csvFile}");
    }
    
    $csvData = array_map('str_getcsv', file($csvFile));
    $dataRows = array_slice($csvData, 3); // Skip 3 header rows
    
    echo "   Total baris data: " . count($dataRows) . "\n";
    
    $processedCount = 0;
    $onlineCount = 0;
    $losCount = 0;
    $offlineCount = 0;
    $newLosCount = 0;
    
    foreach ($dataRows as $rowIndex => $row) {
        // Skip baris kosong
        if (empty(array_filter($row))) {
            continue;
        }
        
        // Get ND value and convert scientific notation
        $ndValue = isset($row[1]) ? trim($row[1]) : '';
        if (empty($ndValue)) {
            continue;
        }
        
        if (strpos($ndValue, 'E') !== false) {
            $ndValue = number_format(floatval($ndValue), 0, '', '');
        }
        
        if (empty($ndValue) || $ndValue === '0') {
            continue;
        }
        
        // Get other data
        $onuLinkStatus = isset($row[15]) ? trim($row[15]) : '';
        $callingStationId = isset($row[4]) ? trim($row[4]) : '';
        
        // Map status
        $mappedStatus = mapStatus($onuLinkStatus);
        
        // Extract witel
        $witel = extractLocationFromCallingStation($callingStationId);
        
        // Create MonetData record
        $monetData = MonetData::updateOrCreate(
            ['calling_station_id' => $callingStationId], // PERBAIKAN: gunakan calling_station_id sebagai key
            [
                'tl_nd_inet' => $ndValue,
                'status' => $mappedStatus,
                'witel' => $witel,
                'last_updated' => Carbon::now(),
                'calling_station_id' => $callingStationId,
                'ip_embassy' => isset($row[2]) ? trim($row[2]) : null,
                'type_koneksi' => isset($row[3]) ? trim($row[3]) : null,
                'ip_ne' => isset($row[5]) ? trim($row[5]) : null,
                'onu_link_status' => $onuLinkStatus,
                'onu_serial_number' => isset($row[16]) ? trim($row[16]) : null,
                'framed_ip_address' => isset($row[26]) ? trim($row[26]) : null,
                'mac_address' => isset($row[27]) ? trim($row[27]) : null,
                'last_seen_original' => parseDateTime(isset($row[28]) ? $row[28] : null),
                'acct_start_time' => parseDateTime(isset($row[29]) ? $row[29] : null),
                'acct_stop_time' => parseDateTime(isset($row[30]) ? $row[30] : null),
                'acct_session_time' => isset($row[31]) ? trim($row[31]) : null,
                'up_bytes' => parseBytes(isset($row[32]) ? $row[32] : '0'),
                'down_bytes' => parseBytes(isset($row[33]) ? $row[33] : '0'),
                'status_koneksi_original' => isset($row[34]) ? trim($row[34]) : null,
                'nas_ip_address' => isset($row[35]) ? trim($row[35]) : null,
            ]
        );
        
        // Count statistics
        if ($mappedStatus === 'Online') {
            $onlineCount++;
        } elseif ($mappedStatus === 'LOS') {
            $losCount++;
            
            // Create LOS report - PERBAIKAN: gunakan calling_station_id sebagai key
            LosReport::updateOrCreate(
                ['nomor_internet' => $callingStationId],
                [
                    'nomor_internet' => $callingStationId,
                    'tl_bertugas' => null,
                    'keterangan_los' => null,
                    'waktu_terdeteksi' => Carbon::now(),
                    'waktu_dilaporkan' => null,
                    'is_reported' => false,
                ]
            );
            $newLosCount++;
        } elseif ($mappedStatus === 'Offline') {
            $offlineCount++;
        }
        
        $processedCount++;
    }
    
    DB::commit();
    
    echo "   Upload selesai!\n";
    echo "   - Total processed: {$processedCount}\n";
    echo "   - Online: {$onlineCount}\n";
    echo "   - LOS: {$losCount}\n";
    echo "   - Offline: {$offlineCount}\n";
    echo "   - New LOS reports: {$newLosCount}\n\n";
    
    // 3. Verify data in database
    echo "3. Verifikasi data di database...\n";
    $totalMonetData = MonetData::count();
    $totalLosReport = LosReport::count();
    $monetDataLos = MonetData::where('status', 'LOS')->count();
    
    echo "   - Total MonetData: {$totalMonetData}\n";
    echo "   - Total LosReport: {$totalLosReport}\n";
    echo "   - MonetData dengan status LOS: {$monetDataLos}\n\n";
    
    // 4. Test relasi LosReport -> MonetData
    echo "4. Test relasi LosReport dengan MonetData...\n";
    $losReportsWithRelation = LosReport::whereHas('monetData', function($q) {
        $q->where('status', 'LOS');
    })->with('monetData')->get();
    
    echo "   LosReport yang berhasil berelasi dengan MonetData LOS: " . $losReportsWithRelation->count() . "\n";
    
    if ($losReportsWithRelation->count() > 0) {
        echo "   ✅ RELASI BERHASIL!\n";
        echo "   Sample data:\n";
        foreach ($losReportsWithRelation->take(3) as $report) {
            echo "   - LosReport: {$report->nomor_internet} -> MonetData Status: {$report->monetData->status}\n";
        }
    } else {
        echo "   ❌ RELASI GAGAL!\n";
        
        // Debug manual
        echo "   Debug manual:\n";
        $sampleLosReport = LosReport::first();
        if ($sampleLosReport) {
            echo "   Sample LosReport nomor_internet: {$sampleLosReport->nomor_internet}\n";
            
            $matchingMonetData = MonetData::where('calling_station_id', $sampleLosReport->nomor_internet)->first();
            if ($matchingMonetData) {
                echo "   Matching MonetData found: Status = {$matchingMonetData->status}\n";
            } else {
                echo "   No matching MonetData found!\n";
            }
        }
    }
    
    echo "\n5. HASIL FINAL:\n";
    if ($totalMonetData == count($dataRows) && $losReportsWithRelation->count() == $losCount) {
        echo "   ✅ SUCCESS! Semua data berhasil upload dan relasi bekerja!\n";
        echo "   - {$totalMonetData} data MonetData tersimpan\n";
        echo "   - {$losReportsWithRelation->count()} data LOS tersedia di halaman laporan\n";
    } else {
        echo "   ⚠️  ADA MASALAH:\n";
        echo "   - Ekspektasi MonetData: " . count($dataRows) . ", Aktual: {$totalMonetData}\n";
        echo "   - Ekspektasi LOS di laporan: {$losCount}, Aktual: " . $losReportsWithRelation->count() . "\n";
    }
    
} catch (Exception $e) {
    DB::rollBack();
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

// Helper functions
function mapStatus($onuLinkStatus)
{
    $onuLinkStatus = strtoupper(trim($onuLinkStatus ?? ''));
    
    switch ($onuLinkStatus) {
        case 'ONLINE':
            return 'Online';
        case 'LOS':
            return 'LOS';
        case 'OFFLINE':
            return 'Offline';
        case '':
        case 'NULL':
        case '-':
            return 'Offline';
        default:
            return 'Offline';
    }
}

function extractLocationFromCallingStation($callingStationId)
{
    if (!empty($callingStationId)) {
        if (preg_match('/D4-([A-Z]{3,4})-/i', $callingStationId, $matches)) {
            $locationCode = strtoupper($matches[1]);
            
            $locationMap = [
                'WOS' => 'Wonosobo',
                'MGE' => 'Magelang', 
                'TEM' => 'Temanggung',
                'MNK' => 'Magelang',
                'PWJ' => 'Purworejo',
                'KAK' => 'Kebumen',
                'GOM' => 'Gombong',
                'MTY' => 'Muntilan',
                'MUN' => 'Muntilan',
            ];
            
            return $locationMap[$locationCode] ?? $locationCode;
        }
    }
    
    return 'Unknown';
}

function parseDateTime($dateString)
{
    if (empty($dateString) || trim($dateString) === '' || trim($dateString) === '-') {
        return null;
    }
    
    try {
        return Carbon::parse(trim($dateString))->toDateTimeString();
    } catch (Exception $e) {
        return null;
    }
}

function parseBytes($byteString)
{
    if (empty($byteString) || trim($byteString) === '') {
        return 0;
    }
    
    $byteString = trim($byteString);
    
    if (!preg_match('/[\d.,]/', $byteString)) {
        return 0;
    }
    
    if (preg_match('/^([\d,.]+)\s*(GB|MB|KB|byte|B)?/i', $byteString, $matches)) {
        $value = (float)str_replace([',', '"'], ['', ''], $matches[1]);
        $unit = strtoupper($matches[2] ?? 'BYTE');
        
        switch ($unit) {
            case 'GB':
                return $value * 1024 * 1024 * 1024;
            case 'MB':
                return $value * 1024 * 1024;
            case 'KB':
                return $value * 1024;
            case 'B':
            case 'BYTE':
            case '':
            default:
                return $value;
        }
    }
    
    return 0;
} 