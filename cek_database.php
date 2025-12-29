<?php
// Cek koneksi database
try {
    $host = "localhost";
    $dbname = "suci";
    $username = "root";
    $password = "";
    
    $conn = new PDO("mysql:host=$host;dbname=$dbname", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2 style='color: green;'>✓ Database Terhubung!</h2>";
    
    // Cek tabel
    $tables = ['produk', 'transaksi', 'transaksi_detail', 'users'];
    
    foreach($tables as $table) {
        $stmt = $conn->query("SHOW TABLES LIKE '$table'");
        if($stmt->rowCount() > 0) {
            echo "<p>✓ Tabel <strong>$table</strong> ada</p>";
            
            // Hitung jumlah data
            $count = $conn->query("SELECT COUNT(*) as total FROM $table")->fetch();
            echo "<p style='margin-left: 20px;'>Jumlah data: {$count['total']}</p>";
        } else {
            echo "<p style='color: red;'>✗ Tabel <strong>$table</strong> TIDAK ada!</p>";
        }
    }
    
} catch(PDOException $e) {
    echo "<h2 style='color: red;'>✗ Error Database: " . $e->getMessage() . "</h2>";
    echo "<p>Pastikan:</p>";
    echo "<ul>";
    echo "<li>Database 'warung_sederhana' sudah dibuat</li>";
    echo "<li>Username: root</li>";
    echo "<li>Password: (kosong)</li>";
    echo "</ul>";
}
?>