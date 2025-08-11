<?php

require 'vendor/autoload.php';
require 'bootstrap/app.php';

use App\Models\MonetData;
use App\Models\LosReport;

$app = app();

echo "=== TESTING UPLOAD CSV ===\n";

// Cek data sebelum upload
$beforeMonet = MonetData::count();
$beforeLos = LosReport::count();

echo "Data sebelum upload:\n";
echo "- MonetData: {$beforeMonet}\n";
echo "- LosReport: {$beforeLos}\n\n";

// Bersihkan data lama untuk test bersih
echo "Membersihkan data lama...\n";
MonetData::truncate();
LosReport::truncate();
echo "Data berhasil dibersihkan.\n\n";

// Simulasi proses upload dengan menggunakan controller logic
echo "Memulai simulasi upload CSV...\n";

try {
    $csvFile = 'data_csv/data 1.csv';
    
    if (!file_exists($csvFile)) {
        throw new Exception("File CSV tidak ditemukan: {$csvFile}");
    }
    
    // Gunakan logic yang sama seperti di controller
    $csvData = array_map('str_getcsv', file($csvFile));
    $dataRows = array_slice($csvData, 3); // Skip 3 header rows
    
    echo "Total baris data untuk diproses: " . count($dataRows) . "\n";
    
    $processedCount = 0;
    $skippedCount = 0;
    $onlineCount = 0;
    $losCount = 0;
    $offlineCount = 0;
    $newLosCount = 0;
    $errorCount = 0;
    
    foreach ($dataRows as $rowIndex => $row) {
        try {
            // Skip baris kosong
            if (empty(array_filter($row))) {
                echo "Row " . ($rowIndex + 4) . ": Skipping empty row\n";
                $skippedCount++;
                continue;
            }
            
            // Map data berdasarkan posisi kolom
            $ndValue = isset($row[1]) ? trim($row[1]) : '';
            
            // Handle scientific notation untuk ND
            if (empty($ndValue)) {
                echo "Row " . ($rowIndex + 4) . ": Empty ND value\n";
                $skippedCount++;
                continue;
            }
            
            // Convert scientific notation to full number
            if (strpos($ndValue, 'E') !== false) {
                $ndValue = number_format(floatval($ndValue), 0, '', '');
            }
            
            // Validasi final untuk ND
            if (empty($ndValue) || $ndValue === '0') {
                echo "Row " . ($rowIndex + 4) . ": Invalid ND value after conversion: '{$ndValue}'\n";
                $skippedCount++;
                continue;
            }
            
            // PERBAIKAN MAPPING KOLOM
            $onuLinkStatus = isset($row[15]) ? trim($row[15]) : '';
            $callingStationId = isset($row[4]) ? trim($row[4]) : '';
            $statusKoneksi = isset($row[34]) ? trim($row[34]) : '';
            
            // Map status
            $mappedStatus = mapStatus($onuLinkStatus);
            
            // Extract witel dari Calling Station ID
            $witel = extractLocationFromCallingStation($callingStationId);
            
            // Buat data untuk insert/update
            $monetData = [
                'tl_nd_inet' => $ndValue,
                'status' => $mappedStatus,
                'witel' => $witel,
                'last_updated' => now(),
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
                'status_koneksi_original' => $statusKoneksi,
                'nas_ip_address' => isset($row[35]) ? trim($row[35]) : null,
            ];
            
            // Simpan ke database
            MonetData::updateOrCreate(
                ['tl_nd_inet' => $ndValue],
                $monetData
            );
            
            // Count statistics
            if ($mappedStatus === 'Online') {
                $onlineCount++;
            } elseif ($mappedStatus === 'LOS') {
                $losCount++;
                
                // Buat LOS report
                LosReport::updateOrCreate(
                    ['nomor_internet' => $callingStationId],
                    [
                        'nomor_internet' => $callingStationId,
                        'tl_bertugas' => null,
                        'keterangan_los' => null,
                        'waktu_terdeteksi' => now(),
                        'waktu_dilaporkan' => null,
                        'is_reported' => false,
                    ]
                );
                $newLosCount++;
            } elseif ($mappedStatus === 'Offline') {
                $offlineCount++;
            }
            
            $processedCount++;
            
        } catch (Exception $e) {
            echo "Row " . ($rowIndex + 4) . ": ERROR - " . $e->getMessage() . "\n";
            $errorCount++;
            continue;
        }
    }
    
    echo "\n=== HASIL UPLOAD ===\n";
    echo "Total processed: {$processedCount}\n";
    echo "Total skipped: {$skippedCount}\n";
    echo "Total errors: {$errorCount}\n";
    echo "Online: {$onlineCount}\n";
    echo "LOS: {$losCount}\n";
    echo "Offline: {$offlineCount}\n";
    echo "New LOS reports: {$newLosCount}\n";
    echo "Total data rows: " . count($dataRows) . "\n\n";
    
    // Cek data setelah upload
    $afterMonet = MonetData::count();
    $afterLos = LosReport::count();
    
    echo "Data setelah upload:\n";
    echo "- MonetData: {$afterMonet}\n";
    echo "- LosReport: {$afterLos}\n\n";
    
    if ($afterMonet == count($dataRows)) {
        echo "✅ SUCCESS: Semua {$afterMonet} data berhasil masuk ke database!\n";
    } else {
        echo "❌ PROBLEM: Harusnya ada " . count($dataRows) . " data tapi hanya {$afterMonet} yang masuk\n";
    }
    
} catch (Exception $e) {
    echo "❌ ERROR: " . $e->getMessage() . "\n";
}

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
        return \Illuminate\Support\Carbon::parse(trim($dateString))->toDateTimeString();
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