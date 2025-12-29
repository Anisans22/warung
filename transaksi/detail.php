<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: ../index.php");
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

$id = $_GET['id'];

// Get transaction data
$stmt = $db->prepare("SELECT * FROM transaksi WHERE id = ?");
$stmt->execute([$id]);
$transaksi = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$transaksi) {
    echo "Transaksi tidak ditemukan!";
    exit;
}

// Get transaction details
$stmt = $db->prepare("
    SELECT td.*, p.kode, p.nama as nama_produk 
    FROM transaksi_detail td
    JOIN produk p ON td.produk_id = p.id
    WHERE td.transaksi_id = ?
    ORDER BY td.id
");
$stmt->execute([$id]);
$detail = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include '../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="card shadow">
            <div class="card-header bg-info text-white">
                <div class="d-flex justify-content-between align-items-center">
                    <h4><i class="bi bi-receipt"></i> Detail Transaksi</h4>
                    <span class="badge bg-light text-dark fs-6">
                        <?php echo $transaksi['kode_transaksi']; ?>
                    </span>
                </div>
            </div>
            <div class="card-body">
                <!-- Transaction Info -->
                <div class="row mb-4">
                    <div class="col-md-6">
                        <h5>Informasi Transaksi</h5>
                        <table class="table table-sm">
                            <tr>
                                <th width="40%">Kode Transaksi</th>
                                <td><?php echo $transaksi['kode_transaksi']; ?></td>
                            </tr>
                            <tr>
                                <th>Tanggal & Waktu</th>
                                <td>
                                    <?php echo date('d/m/Y', strtotime($transaksi['tanggal'])); ?>
                                    <?php echo date('H:i:s', strtotime($transaksi['tanggal'])); ?>
                                </td>
                            </tr>
                            <tr>
                                <th>Jumlah Item</th>
                                <td><?php echo count($detail); ?> produk</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-md-6">
                        <h5>Pembayaran</h5>
                        <table class="table table-sm">
                            <tr>
                                <th width="40%">Total Belanja</th>
                                <td class="text-end">Rp <?php echo number_format($transaksi['total'], 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <th>Uang Diterima</th>
                                <td class="text-end">Rp <?php echo number_format($transaksi['bayar'], 0, ',', '.'); ?></td>
                            </tr>
                            <tr>
                                <th>Kembalian</th>
                                <td class="text-end">Rp <?php echo number_format($transaksi['kembali'], 0, ',', '.'); ?></td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Products List -->
                <h5>Daftar Produk</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th>#</th>
                                <th>Kode Produk</th>
                                <th>Nama Produk</th>
                                <th class="text-end">Harga Satuan</th>
                                <th class="text-end">Qty</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $counter = 1;
                            foreach($detail as $d): 
                            ?>
                            <tr>
                                <td><?php echo $counter++; ?></td>
                                <td><?php echo $d['kode']; ?></td>
                                <td><?php echo $d['nama_produk']; ?></td>
                                <td class="text-end">Rp <?php echo number_format($d['harga_satuan'], 0, ',', '.'); ?></td>
                                <td class="text-end"><?php echo $d['qty']; ?></td>
                                <td class="text-end">Rp <?php echo number_format($d['subtotal'], 0, ',', '.'); ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <th colspan="5" class="text-end">Total Belanja:</th>
                                <th class="text-end">Rp <?php echo number_format($transaksi['total'], 0, ',', '.'); ?></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                
                <!-- Action Buttons -->
                <div class="d-flex justify-content-between mt-4">
                    <a href="riwayat.php" class="btn btn-secondary">
                        <i class="bi bi-arrow-left"></i> Kembali ke Riwayat
                    </a>
                    <div>
                        <a href="cetak_struk.php?id=<?php echo $id; ?>" target="_blank" 
                           class="btn btn-primary">
                            <i class="bi bi-printer"></i> Cetak Struk
                        </a>
                        <a href="index.php" class="btn btn-success">
                            <i class="bi bi-cart-plus"></i> Transaksi Baru
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>