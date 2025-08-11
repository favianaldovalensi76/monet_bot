<?php

// Test script untuk parsing CSV data
require 'vendor/autoload.php';

function testCsvParsing()
{
    $csvFile = 'data_csv/data 1.csv';
    
    if (!file_exists($csvFile)) {
        echo "File CSV tidak ditemukan: {$csvFile}\n";
        return;
    }
    
    // Baca file CSV
    $csvData = array_map('str_getcsv', file($csvFile));
    
    // Skip 3 header rows
    $dataRows = array_slice($csvData, 3);
    
    echo "=== TEST PARSING CSV ===\n";
    echo "Total rows in CSV: " . count($csvData) . "\n";
    echo "Data rows to process: " . count($dataRows) . "\n\n";
    
    $processedCount = 0;
    $skippedCount = 0;
    $onlineCount = 0;
    $losCount = 0;
    $offlineCount = 0;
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
            $originalNdValue = $ndValue;
            if (strpos($ndValue, 'E') !== false) {
                $ndValue = number_format(floatval($ndValue), 0, '', '');
                echo "Row " . ($rowIndex + 4) . ": Converted ND from {$originalNdValue} to {$ndValue}\n";
            }
            
            // Validasi final untuk ND
            if (empty($ndValue) || $ndValue === '0') {
                echo "Row " . ($rowIndex + 4) . ": Invalid ND value after conversion: '{$ndValue}'\n";
                $skippedCount++;
                continue;
            }
            
            // Ambil data dari kolom-kolom yang diketahui
            $onuLinkStatus = isset($row[15]) ? trim($row[15]) : '';
            $callingStationId = isset($row[4]) ? trim($row[4]) : '';
            
            // Map status
            $mappedStatus = mapStatus($onuLinkStatus);
            
            echo "Row " . ($rowIndex + 4) . ": ND={$ndValue}, ONU Status={$onuLinkStatus}, Mapped={$mappedStatus}\n";
            
            // Count statistics
            if ($mappedStatus === 'Online') {
                $onlineCount++;
            } elseif ($mappedStatus === 'LOS') {
                $losCount++;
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
    
    echo "\n=== HASIL PARSING ===\n";
    echo "Total processed: {$processedCount}\n";
    echo "Total skipped: {$skippedCount}\n";
    echo "Total errors: {$errorCount}\n";
    echo "Online: {$onlineCount}\n";
    echo "LOS: {$losCount}\n";
    echo "Offline: {$offlineCount}\n";
    echo "Total data rows: " . count($dataRows) . "\n";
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

// Jalankan test
testCsvParsing(); 