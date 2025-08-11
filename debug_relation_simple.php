<?php
// Script debug sederhana - akses via browser: http://127.0.0.1:8000/debug_relation_simple.php

// Pastikan file ini di root folder dan accessible via web

echo "<h1>DEBUG LOS RELATION</h1>";

// Database connection check
try {
    $pdo = new PDO('sqlite:' . __DIR__ . '/database/database.sqlite');
    echo "<p>✅ Database connection: OK</p>";
    
    // 1. Check MonetData count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM monet_data");
    $monetDataCount = $stmt->fetch()['count'];
    echo "<p>Total MonetData: <strong>{$monetDataCount}</strong></p>";
    
    // 2. Check MonetData with LOS status
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM monet_data WHERE status = 'LOS'");
    $monetDataLosCount = $stmt->fetch()['count'];
    echo "<p>MonetData dengan status LOS: <strong>{$monetDataLosCount}</strong></p>";
    
    // 3. Check LosReport count
    $stmt = $pdo->query("SELECT COUNT(*) as count FROM los_reports");
    $losReportCount = $stmt->fetch()['count'];
    echo "<p>Total LosReport: <strong>{$losReportCount}</strong></p>";
    
    // 4. Sample MonetData LOS
    if ($monetDataLosCount > 0) {
        echo "<h3>Sample MonetData LOS:</h3>";
        $stmt = $pdo->query("SELECT id, tl_nd_inet, calling_station_id, status FROM monet_data WHERE status = 'LOS' LIMIT 3");
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>ND</th><th>Calling Station ID</th><th>Status</th></tr>";
        while ($row = $stmt->fetch()) {
            echo "<tr><td>{$row['id']}</td><td>{$row['tl_nd_inet']}</td><td>{$row['calling_station_id']}</td><td>{$row['status']}</td></tr>";
        }
        echo "</table>";
    }
    
    // 5. Sample LosReport
    if ($losReportCount > 0) {
        echo "<h3>Sample LosReport:</h3>";
        $stmt = $pdo->query("SELECT id, nomor_internet, is_reported FROM los_reports LIMIT 3");
        echo "<table border='1'>";
        echo "<tr><th>ID</th><th>Nomor Internet</th><th>Is Reported</th></tr>";
        while ($row = $stmt->fetch()) {
            $reported = $row['is_reported'] ? 'Yes' : 'No';
            echo "<tr><td>{$row['id']}</td><td>{$row['nomor_internet']}</td><td>{$reported}</td></tr>";
        }
        echo "</table>";
    }
    
    // 6. Test JOIN between LosReport and MonetData
    if ($losReportCount > 0 && $monetDataLosCount > 0) {
        echo "<h3>Test JOIN (Relasi):</h3>";
        $stmt = $pdo->query("
            SELECT lr.id as los_id, lr.nomor_internet, md.status, md.tl_nd_inet 
            FROM los_reports lr 
            LEFT JOIN monet_data md ON lr.nomor_internet = md.calling_station_id 
            WHERE md.status = 'LOS'
            LIMIT 5
        ");
        
        $joinResults = $stmt->fetchAll();
        if (!empty($joinResults)) {
            echo "<p>✅ <strong>Relasi BERHASIL!</strong> Ditemukan " . count($joinResults) . " data yang match</p>";
            echo "<table border='1'>";
            echo "<tr><th>LOS ID</th><th>Nomor Internet</th><th>MonetData Status</th><th>ND</th></tr>";
            foreach ($joinResults as $row) {
                echo "<tr><td>{$row['los_id']}</td><td>{$row['nomor_internet']}</td><td>{$row['status']}</td><td>{$row['tl_nd_inet']}</td></tr>";
            }
            echo "</table>";
        } else {
            echo "<p>❌ <strong>Relasi GAGAL!</strong> Tidak ada data yang match</p>";
            
            // Debug lebih detail
            echo "<h4>Debug Detail:</h4>";
            $stmt = $pdo->query("SELECT nomor_internet FROM los_reports LIMIT 1");
            $sampleLos = $stmt->fetch();
            
            if ($sampleLos) {
                $nomor = $sampleLos['nomor_internet'];
                echo "<p>Sample LosReport nomor_internet: <code>{$nomor}</code></p>";
                
                $stmt = $pdo->prepare("SELECT calling_station_id, status FROM monet_data WHERE calling_station_id = ?");
                $stmt->execute([$nomor]);
                $matching = $stmt->fetch();
                
                if ($matching) {
                    echo "<p>Matching MonetData found: calling_station_id = <code>{$matching['calling_station_id']}</code>, status = <code>{$matching['status']}</code></p>";
                } else {
                    echo "<p>❌ No matching MonetData found for calling_station_id = <code>{$nomor}</code></p>";
                }
            }
        }
    }
    
    // 7. Diagnosis
    echo "<h3>DIAGNOSIS:</h3>";
    if ($monetDataCount < 50) {
        echo "<p>⚠️ <strong>MASALAH:</strong> Data CSV belum di-upload dengan benar. Harusnya ada 52 data MonetData.</p>";
        echo "<p><strong>SOLUSI:</strong> Upload ulang file CSV melalui halaman Data Monnet.</p>";
    } elseif ($monetDataLosCount == 0) {
        echo "<p>⚠️ <strong>MASALAH:</strong> Tidak ada data dengan status LOS di MonetData.</p>";
        echo "<p><strong>SOLUSI:</strong> Cek mapping status di controller.</p>";
    } elseif ($losReportCount == 0) {
        echo "<p>⚠️ <strong>MASALAH:</strong> Tidak ada LosReport yang dibuat.</p>";
        echo "<p><strong>SOLUSI:</strong> Cek logika pembuatan LosReport di controller.</p>";
    } elseif (empty($joinResults)) {
        echo "<p>⚠️ <strong>MASALAH:</strong> Relasi antara LosReport dan MonetData tidak bekerja.</p>";
        echo "<p><strong>SOLUSI:</strong> Cek relasi di model atau perbaiki data.</p>";
    } else {
        echo "<p>✅ <strong>SEMUA OK!</strong> Data dan relasi bekerja dengan baik.</p>";
    }
    
} catch (Exception $e) {
    echo "<p>❌ Database error: " . $e->getMessage() . "</p>";
}
?> 