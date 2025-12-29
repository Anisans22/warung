<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Get POST data
$data = json_decode(file_get_contents('php://input'), true);

if(empty($data['cart'])) {
    echo json_encode(['success' => false, 'message' => 'Keranjang kosong']);
    exit;
}

try {
    $db->beginTransaction();
    
    // Generate transaction code
    $kode_transaksi = 'TRX-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
    
    // Insert transaction
    $stmt = $db->prepare("INSERT INTO transaksi (kode_transaksi, total, bayar, kembali) VALUES (?, ?, ?, ?)");
    $stmt->execute([
        $kode_transaksi,
        $data['total'],
        $data['bayar'],
        $data['kembali']
    ]);
    
    $transaksi_id = $db->lastInsertId();
    
    // Insert transaction details and update stock
    foreach($data['cart'] as $item) {
        // Check stock
        $check = $db->prepare("SELECT stok FROM produk WHERE id = ?");
        $check->execute([$item['id']]);
        $product = $check->fetch(PDO::FETCH_ASSOC);
        
        if(!$product || $product['stok'] < $item['qty']) {
            throw new Exception("Stok produk {$item['nama']} tidak mencukupi");
        }
        
        // Insert detail
        $stmt = $db->prepare("INSERT INTO transaksi_detail (transaksi_id, produk_id, qty, harga_satuan, subtotal) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([
            $transaksi_id,
            $item['id'],
            $item['qty'],
            $item['harga'],
            $item['subtotal']
        ]);
        
        // Update stock
        $stmt = $db->prepare("UPDATE produk SET stok = stok - ? WHERE id = ?");
        $stmt->execute([$item['qty'], $item['id']]);
    }
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'transaksi_id' => $transaksi_id,
        'kode_transaksi' => $kode_transaksi,
        'total' => $data['total'],
        'bayar' => $data['bayar'],
        'kembali' => $data['kembali']
    ]);
    
} catch(Exception $e) {
    $db->rollBack();
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>