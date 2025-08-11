<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\MonetData;
use App\Models\LosReport;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use League\Csv\Reader;
use League\Csv\Statement;
use League\Csv\Exception as CsvException;
use Illuminate\Support\Carbon;

class MonetController extends Controller
{
    /**
     * Menampilkan daftar data Monnet dengan filter dan paginasi.
     */
    public function index(Request $request)
    {
        $query = MonetData::query();

        // Search filter - fix parameter name to match form
        if ($request->filled('search')) {
            $query->where('tl_nd_inet', 'like', '%' . $request->search . '%');
        }
        
        // Backward compatibility for old nd_inet parameter
        if ($request->filled('nd_inet')) {
            $query->where('tl_nd_inet', 'like', '%' . $request->nd_inet . '%');
        }
        
        // Status filter
        if ($request->filled('status') && $request->status !== 'Semua') {
            $query->where('status', $request->status);
        }
        
        // Wilayah filter - fix parameter name to match form
        if ($request->filled('wilayah') && $request->wilayah !== 'Semua') {
            $query->where('witel', $request->wilayah);
        }
        
        // Backward compatibility for old witel parameter
        if ($request->filled('witel') && $request->witel !== 'Semua') {
            $query->where('witel', $request->witel);
        }
        
        // Date filter
        if ($request->filled('filter_tanggal')) {
            try {
                $date = Carbon::parse($request->filter_tanggal)->toDateString();
                $query->whereDate('last_updated', $date);
            } catch (\Exception $e) {
                Log::warning("Invalid date format for filter_tanggal: " . $request->filter_tanggal);
            }
        }

        $monetData = $query->orderBy('last_updated', 'desc')->paginate(10);

        // Debug logging untuk pagination
        Log::info("Monet Data pagination info - Total: " . $monetData->total() . 
                  ", Current page: " . $monetData->currentPage() . 
                  ", Per page: " . $monetData->perPage() .
                  ", Last page: " . $monetData->lastPage());
        Log::info("Applied filters - search: " . ($request->search ?? 'none') . 
                  ", status: " . ($request->status ?? 'none') . 
                  ", wilayah: " . ($request->wilayah ?? 'none') . 
                  ", filter_tanggal: " . ($request->filter_tanggal ?? 'none'));

        $witels = MonetData::select('witel')->distinct()->pluck('witel')->filter()->sort()->values();

        $locations = MonetData::select('witel')->distinct()->pluck('witel')->filter()->sort()->values();

        return view('monet_data', compact('monetData', 'witels', 'locations'));
    }

    /**
     * Memproses upload file CSV, menyimpan data ke database, dan menangani logika NEW LOS.
     */
    public function uploadCsv(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'monnet_csv' => 'required|file|mimes:csv,txt|max:10240',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'message' => 'Gagal: ' . $validator->errors()->first('monnet_csv')
            ], 422);
        }

        $path = null;
        try {
            $file = $request->file('monnet_csv');
            $path = $file->store('csv_uploads');
            $fullPath = Storage::path($path);

            if (!file_exists($fullPath)) {
                throw new \Exception("File gagal disimpan sementara di server.");
            }

            // Baca file CSV secara langsung dan sederhana
            $csvData = array_map('str_getcsv', file($fullPath));
            
            // Ambil header dari baris pertama
            $headers = $csvData[0];
            Log::info('CSV Headers found:', $headers);
            
            // Proses data mulai dari baris ke-4 (skip 3 header rows)
            $dataRows = array_slice($csvData, 3); // Skip 3 baris header
            
            Log::info('Total rows in CSV: ' . count($csvData));
            Log::info('Data rows to process: ' . count($dataRows));
            
            // Inisialisasi counter
            $processedCount = 0;
            $skippedCount = 0;
            $onlineCount = 0;
            $losCount = 0;
            $offlineCount = 0;
            $newLosCount = 0;
            $errorCount = 0;

            DB::beginTransaction();

            // Ambil existing data untuk perbandingan
            $existingData = MonetData::pluck('tl_nd_inet', 'tl_nd_inet');
            $existingLosReports = LosReport::pluck('nomor_internet', 'nomor_internet');

            foreach ($dataRows as $rowIndex => $row) {
                try {
                    // Skip baris kosong
                    if (empty(array_filter($row))) {
                        Log::info("Row " . ($rowIndex + 4) . ": Skipping empty row");
                        $skippedCount++;
                        continue;
                    }
                    
                    // Map data berdasarkan posisi kolom yang diketahui
                    $ndValue = isset($row[1]) ? trim($row[1]) : '';
                    
                    // Handle scientific notation untuk ND - PERBAIKAN VALIDASI
                    if (empty($ndValue)) {
                        Log::warning("Row " . ($rowIndex + 4) . ": Empty ND value");
                        $skippedCount++;
                        continue;
                    }
                    
                    // Convert scientific notation to full number
                    if (strpos($ndValue, 'E') !== false) {
                        $originalNdValue = $ndValue;
                        $ndValue = number_format(floatval($ndValue), 0, '', '');
                        Log::info("Row " . ($rowIndex + 4) . ": Converted ND from {$originalNdValue} to {$ndValue}");
                    }
                    
                    // Validasi final untuk ND - pastikan tidak kosong setelah konversi
                    if (empty($ndValue) || $ndValue === '0') {
                        Log::warning("Row " . ($rowIndex + 4) . ": Invalid ND value after conversion: '{$ndValue}'");
                        $skippedCount++;
                        continue;
                    }
                    
                    // PERBAIKAN MAPPING KOLOM - sesuai struktur CSV yang benar
                    $onuLinkStatus = isset($row[15]) ? trim($row[15]) : ''; // ONU Link Status
                    $callingStationId = isset($row[4]) ? trim($row[4]) : '';
                    $statusKoneksi = isset($row[34]) ? trim($row[34]) : ''; // DIPERBAIKI: Status Koneksi di kolom 34
                    
                    // Map status dengan logika yang benar
                    $mappedStatus = $this->mapStatus($onuLinkStatus);
                    
                    // Extract witel dari Calling Station ID
                    $witel = $this->extractLocationFromCallingStation($callingStationId);
                    
                    Log::info("Processing Row " . ($rowIndex + 4) . ": ND={$ndValue}, ONU Status={$onuLinkStatus}, Mapped={$mappedStatus}, Witel={$witel}");
                    
                    // Buat data untuk insert/update - PERBAIKAN MAPPING KOLOM
                    $monetData = [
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
                        'last_seen_original' => $this->parseDateTime(isset($row[28]) ? $row[28] : null),
                        'acct_start_time' => $this->parseDateTime(isset($row[29]) ? $row[29] : null),
                        'acct_stop_time' => $this->parseDateTime(isset($row[30]) ? $row[30] : null),
                        'acct_session_time' => isset($row[31]) ? trim($row[31]) : null,
                        'up_bytes' => $this->parseBytes(isset($row[32]) ? $row[32] : '0'), // DIPERBAIKI: Up bytes di kolom 32
                        'down_bytes' => $this->parseBytes(isset($row[33]) ? $row[33] : '0'), // DIPERBAIKI: Down bytes di kolom 33
                        'status_koneksi_original' => $statusKoneksi,
                        'nas_ip_address' => isset($row[35]) ? trim($row[35]) : null, // DIPERBAIKI: NAS IP di kolom 35
                    ];
                    
                    // Simpan ke database - PERBAIKAN: gunakan calling_station_id sebagai key unik
                    MonetData::updateOrCreate(
                        ['calling_station_id' => $callingStationId], // DIPERBAIKI: gunakan calling_station_id sebagai key
                        $monetData
                    );
                    
                    // Count statistics
                    if ($mappedStatus === 'Online') {
                        $onlineCount++;
                    } elseif ($mappedStatus === 'LOS') {
                        $losCount++;
                        
                        // Cek apakah LOS baru - PERBAIKAN: gunakan calling_station_id sebagai key
                        if (!isset($existingLosReports[$callingStationId])) {
                            $newLosCount++;
                            
                            // Buat LOS report
                            LosReport::updateOrCreate(
                                ['nomor_internet' => $callingStationId], // DIPERBAIKI: gunakan calling_station_id
                                [
                                    'nomor_internet' => $callingStationId,
                                    'tl_bertugas' => null,
                                    'keterangan_los' => null,
                                    'waktu_terdeteksi' => Carbon::now(),
                                    'waktu_dilaporkan' => null,
                                    'is_reported' => false,
                                ]
                            );
                        }
                    } elseif ($mappedStatus === 'Offline') {
                        $offlineCount++;
                    }
                    
                    $processedCount++;
                    
                    Log::info("Successfully processed Row " . ($rowIndex + 4) . ": ND={$ndValue}, Status={$mappedStatus}");
                    
                } catch (\Exception $e) {
                    Log::error("Error processing row " . ($rowIndex + 4) . ": " . $e->getMessage());
                    Log::error("Row data: " . json_encode($row));
                    $errorCount++;
                    continue;
                }
            }

            DB::commit();

            // Buat pesan sukses yang detail
            $message = "✅ Sukses: CSV berhasil diupload! ";
            $message .= "Total {$processedCount} data diproses dari " . count($dataRows) . " baris. ";
            $message .= "Rincian: {$onlineCount} Online, {$losCount} LOS, {$offlineCount} Offline. ";
            
            if ($skippedCount > 0) {
                $message .= "{$skippedCount} baris di-skip (ND kosong/invalid). ";
            }
            
            if ($errorCount > 0) {
                $message .= "{$errorCount} baris error. ";
            }
            
            if ($newLosCount > 0) {
                $message .= "{$newLosCount} LOS baru ditambahkan ke laporan.";
            }

            Log::info("Upload completed: " . $message);

            return response()->json([
                'success' => true, 
                'message' => $message,
                'statistics' => [
                    'total_processed' => $processedCount,
                    'online_count' => $onlineCount,
                    'los_count' => $losCount,
                    'offline_count' => $offlineCount,
                    'new_los_count' => $newLosCount,
                    'skipped_count' => $skippedCount,
                    'error_count' => $errorCount,
                    'total_rows' => count($dataRows)
                ]
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Upload Error: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false, 
                'message' => 'Gagal: ' . $e->getMessage()
            ], 500);

        } finally {
            if ($path && Storage::exists($path)) {
                Storage::delete($path);
            }
        }
    }

    /**
     * Memperbarui alasan TL untuk data Monnet tertentu.
     */
    public function updateTlReason(Request $request, MonetData $monetData)
    {
        $request->validate(['tl_reason' => 'nullable|string|max:255']);
        $monetData->tl_reason = $request->tl_reason;
        $monetData->save();
        return response()->json(['message' => 'Alasan TL berhasil diperbarui.']);
    }

    /**
     * Helper method to map status values from ONU Link Status column
     */
    private function mapStatus($onuLinkStatus)
    {
        $onuLinkStatus = strtoupper(trim($onuLinkStatus ?? ''));
        
        // Debug logging untuk troubleshooting
        Log::info("Status mapping - ONU Link Status: '" . $onuLinkStatus . "'");
        
        // Direct mapping dari ONU Link Status column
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
                // Jika kosong, default ke Offline
                Log::warning("Empty ONU Link Status, defaulting to Offline");
                return 'Offline';
            default:
                // Log unknown status untuk debugging
                Log::warning("Unknown ONU Link Status encountered: '" . $onuLinkStatus . "'");
                return 'Offline'; // Default ke Offline untuk status tidak dikenal
        }
    }

    /**
     * Helper method to extract location/witel from Calling Station Id
     */
    private function extractLocationFromCallingStation($callingStationId)
    {
        if (!empty($callingStationId)) {
            // Pattern: GPON00-D4-WOS-4FAW pon 0/1/7/22:2310
            // Extract the 3-letter code after D4- (like WOS, MGE, TEM, etc.)
            if (preg_match('/D4-([A-Z]{3,4})-/i', $callingStationId, $matches)) {
                $locationCode = strtoupper($matches[1]);
                
                // Map location codes to full names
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
                
                $fullLocation = $locationMap[$locationCode] ?? $locationCode;
                Log::info("Extracted location: " . $fullLocation . " from Calling Station: " . $callingStationId);
                return $fullLocation;
            }
        }
        
        return 'Unknown';
    }

    /**
     * Helper method to parse datetime strings
     */
    private function parseDateTime($dateString)
    {
        if (empty($dateString) || trim($dateString) === '' || trim($dateString) === '-') {
            return null;
        }
        
        $dateString = trim($dateString);
        
        try {
            // Handle various date formats
            $parsedDate = Carbon::parse($dateString);
            return $parsedDate->toDateTimeString();
        } catch (\Exception $e) {
            Log::debug("parseDateTime: Could not parse '{$dateString}': " . $e->getMessage());
            return null;
        }
    }

    /**
     * Helper method to parse byte values (handle MB, GB, KB suffixes)
     */
    private function parseBytes($byteString)
    {
        if (empty($byteString) || trim($byteString) === '') {
            return 0;
        }
        
        $byteString = trim($byteString);
        
        // Handle cases like "Start" or non-numeric values
        if (!preg_match('/[\d.,]/', $byteString)) {
            Log::debug("parseBytes: Non-numeric value encountered: '{$byteString}', returning 0");
            return 0;
        }
        
        // Extract numeric value and unit - improved regex
        if (preg_match('/^([\d,.]+)\s*(GB|MB|KB|byte|B)?/i', $byteString, $matches)) {
            $value = (float)str_replace([',', '"'], ['', ''], $matches[1]);
            $unit = strtoupper($matches[2] ?? 'BYTE');
            
            // Handle various unit formats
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
        
        Log::debug("parseBytes: Could not parse '{$byteString}', returning 0");
        return 0;
    }
}
