<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();

$query = $_GET['q'] ?? '';

if(strlen($query) > 1) {
    $stmt = $db->prepare("SELECT id, kode, nama, harga, stok FROM produk 
                         WHERE (kode LIKE ? OR nama LIKE ?) AND stok > 0 
                         ORDER BY nama LIMIT 10");
    $stmt->execute(["%$query%", "%$query%"]);
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $results = [];
}

header('Content-Type: application/json');
echo json_encode($results);
?>