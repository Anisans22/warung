
<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: ../index.php");
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Filter tanggal
$tanggal = $_GET['tanggal'] ?? date('Y-m-d');

// Ambil riwayat transaksi
$stmt = $db->prepare("
    SELECT t.*, 
           COUNT(td.id) as jumlah_item,
           GROUP_CONCAT(p.nama SEPARATOR ', ') as produk_list
    FROM transaksi t
    LEFT JOIN transaksi_detail td ON t.id = td.transaksi_id
    LEFT JOIN produk p ON td.produk_id = p.id
    WHERE DATE(t.tanggal) = ?
    GROUP BY t.id
    ORDER BY t.tanggal DESC
");
$stmt->execute([$tanggal]);
$transaksi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Total pendapatan hari ini
$stmt = $db->prepare("SELECT COALESCE(SUM(total), 0) as total FROM transaksi WHERE DATE(tanggal) = ?");
$stmt->execute([$tanggal]);
$total_hari = $stmt->fetch(PDO::FETCH_ASSOC)['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Transaksi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
</head>
<body>
    <?php include '../navbar.php'; ?>
    
    <div class="container mt-4">
        <h2><i class="bi bi-clock-history"></i> Riwayat Transaksi</h2>
        
        <!-- Filter Card -->
        <div class="card mb-4 shadow">
            <div class="card-body">
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">Filter Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="<?php echo $tanggal; ?>">
                    </div>
                    <div class="col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-funnel"></i> Filter
                        </button>
                    </div>
                    <div class="col-md-6 d-flex align-items-end justify-content-end">
                        <div class="text-end">
                            <h4 class="text-success">
                                <i class="bi bi-cash-stack"></i> Total Hari Ini: 
                                Rp <?php echo number_format($total_hari, 0, ',', '.'); ?>
                            </h4>
                            <p class="text-muted"><?php echo count($transaksi); ?> transaksi</p>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Transactions Table -->
        <div class="card shadow">
            <div class="card-body">
                <?php if(empty($transaksi)): ?>
                    <div class="text-center py-5">
                        <i class="bi bi-receipt text-muted" style="font-size: 4rem;"></i>
                        <h4 class="mt-3">Tidak ada transaksi hari ini</h4>
                        <p class="text-muted">Belum ada transaksi pada tanggal <?php echo $tanggal; ?></p>
                        <a href="index.php" class="btn btn-primary">
                            <i class="bi bi-cart-plus"></i> Buat Transaksi Baru
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>#</th>
                                    <th>Kode Transaksi</th>
                                    <th>Waktu</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Bayar</th>
                                    <th>Kembali</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $counter = 1;
                                foreach($transaksi as $t): 
                                ?>
                                <tr>
                                    <td><?php echo $counter++; ?></td>
                                    <td>
                                        <strong><?php echo $t['kode_transaksi']; ?></strong>
                                    </td>
                                    <td>
                                        <?php echo date('H:i', strtotime($t['tanggal'])); ?><br>
                                        <small class="text-muted">
                                            <?php echo date('d/m/Y', strtotime($t['tanggal'])); ?>
                                        </small>
                                    </td>
                                    <td>
                                        <?php echo $t['jumlah_item']; ?> item<br>
                                        <small class="text-muted">
                                            <?php 
                                            $products = explode(', ', $t['produk_list']);
                                            echo implode(', ', array_slice(array_unique($products), 0, 2));
                                            if(count(array_unique($products)) > 2) echo '...';
                                            ?>
                                        </small>
                                    </td>
                                    <td class="text-end">
                                        Rp <?php echo number_format($t['total'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-end">
                                        Rp <?php echo number_format($t['bayar'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="text-end">
                                        Rp <?php echo number_format($t['kembali'], 0, ',', '.'); ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="detail.php?id=<?php echo $t['id']; ?>" 
                                               class="btn btn-info" title="Detail">
                                                <i class="bi bi-eye"></i>
                                            </a>
                                            <a href="cetak_struk.php?id=<?php echo $t['id']; ?>" 
                                               target="_blank" class="btn btn-warning" title="Cetak">
                                                <i class="bi bi-printer"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="4" class="text-end">TOTAL:</th>
                                    <th class="text-end">Rp <?php echo number_format($total_hari, 0, ',', '.'); ?></th>
                                    <th colspan="3"></th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>