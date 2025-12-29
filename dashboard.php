

<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: index.php");
    exit;
}

require_once 'config/database.php';
$database = new Database();
$db = $database->getConnection();



// Hitung total produk
$query = $db->query("SELECT COUNT(*) as total FROM produk");
$total_produk = $query->fetch(PDO::FETCH_ASSOC)['total'];

// Hitung transaksi hari ini
$query = $db->query("SELECT COUNT(*) as total FROM transaksi WHERE DATE(tanggal) = CURDATE()");
$total_transaksi_hari_ini = $query->fetch(PDO::FETCH_ASSOC)['total'];

// Hitung pendapatan hari ini
$query = $db->query("SELECT SUM(total) as total FROM transaksi WHERE DATE(tanggal) = CURDATE()");
$pendapatan_hari_ini = $query->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Suci Outdoor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background: #2c3e50;
        }
        .sidebar a {
            color: #ecf0f1;
            text-decoration: none;
            padding: 15px;
            display: block;
            border-left: 4px solid transparent;
        }
        .sidebar a:hover, .sidebar a.active {
            background: #34495e;
            border-left: 4px solid #3498db;
        }
        .stat-card {
            border-radius: 10px;
            padding: 20px;
            color: white;
            margin-bottom: 20px;
        }
        .bg-blue { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .bg-green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .bg-orange { background: linear-gradient(135deg, #f46b45 0%, #eea849 100%); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="p-3">
                    <h4 class="text-white">Suci Outdoor</h4>
                    <p class="text-muted">Selamat datang, <?php echo $_SESSION['username']; ?></p>
                </div>
                <nav>
                    <a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a>
                    <a href="produk/index.php"><i class="bi bi-box"></i> Produk</a>
                    <a href="transaksi/index.php"><i class="bi bi-cart"></i> Transaksi baru</a>
                    <a href="transaksi/riwayat.php"><i class="bi bi-clock-history"></i> Riwayat</a>
                    <a href="logout.php" class="mt-5"><i class="bi bi-box-arrow-right"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h2>Dashboard</h2>
                <p class="text-muted">Overview sistem warung kelontong sederhana</p>
                
                <div class="row mt-4">
                    <div class="col-md-4">
                        <div class="stat-card bg-blue">
                            <h3><i class="bi bi-box"></i> <?php echo $total_produk; ?></h3>
                            <p>Total Produk</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card bg-green">
                            <h3><i class="bi bi-cart"></i> <?php echo $total_transaksi_hari_ini; ?></h3>
                            <p>Transaksi Hari Ini</p>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card bg-orange">
                            <h3><i class="bi bi-cash"></i> Rp <?php echo number_format($pendapatan_hari_ini, 0, ',', '.'); ?></h3>
                            <p>Pendapatan Hari Ini</p>
                        </div>
                    </div>
                </div>

                <div class="row mt-4">
                    <div class="col-md-12">
                        <div class="card">
                            <div class="card-header">
                                <h5>Menu Cepat</h5>
                            </div>
                            <div class="card-body">
                                <div class="row text-center">
                                    <div class="col-md-3">
                                        <a href="produk/tambah.php" class="btn btn-primary btn-lg w-100 py-3">
                                            <i class="bi bi-plus-circle"></i><br>
                                            Tambah Produk
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="transaksi/index.php" class="btn btn-success btn-lg w-100 py-3">
                                            <i class="bi bi-cart-plus"></i><br>
                                            Transaksi Baru
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="produk/index.php" class="btn btn-info btn-lg w-100 py-3">
                                            <i class="bi bi-search"></i><br>
                                            Cari Produk
                                        </a>
                                    </div>
                                    <div class="col-md-3">
                                        <a href="transaksi/riwayat.php" class="btn btn-warning btn-lg w-100 py-3">
                                            <i class="bi bi-receipt"></i><br>
                                            Lihat Riwayat
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>