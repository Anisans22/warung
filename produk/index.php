<?php 
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: ../index.php");
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();


// HANYA ADA 2 FILTER: menipis & habis
$filter = $_GET['filter'] ?? 'menipis'; // Default tampilkan yang menipis

// Query HANYA untuk menipis & habis saja
if($filter == 'menipis') {
    // HANYA produk dengan stok 1-5 (menipis)
    $query = "SELECT * FROM produk WHERE stok BETWEEN 1 AND 5 ORDER BY stok ASC";
    $title_filter = " (Stok Menipis)";
} else {
    // HANYA produk dengan stok 0 (habis)
    $query = "SELECT * FROM produk WHERE stok = 0 ORDER BY nama";
    $title_filter = " (Stok Habis)";
}

$stmt = $db->prepare($query);
$stmt->execute();
$produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!-- Tambahkan filter tabs di atas tabel -->
<!-- FILTER CARD - Hanya 2 pilihan -->
<div class="card mb-4 shadow-sm">
    <div class="card-body">
        <div class="d-flex justify-content-center gap-3">
            <!-- FILTER MENIPIS SAJA -->
            <a href="index.php?filter=menipis" 
               class="btn btn-lg <?php echo $filter == 'menipis' ? 'btn-warning' : 'btn-outline-warning'; ?>">
                <i class="bi bi-exclamation-triangle"></i> Stok Menipis
                <span class="badge bg-warning text-dark ms-1">
                    <?php 
                    $count_menipis = $db->query("SELECT COUNT(*) as total FROM produk WHERE stok BETWEEN 1 AND 5")->fetch()['total'];
                    echo $count_menipis;
                    ?>
                </span>
            </a>
            
            <!-- FILTER HABIS SAJA -->
            <a href="index.php?filter=habis" 
               class="btn btn-lg <?php echo $filter == 'habis' ? 'btn-danger' : 'btn-outline-danger'; ?>">
                <i class="bi bi-x-circle"></i> Stok Habis
                <span class="badge bg-danger ms-1">
                    <?php 
                    $count_habis = $db->query("SELECT COUNT(*) as total FROM produk WHERE stok = 0")->fetch()['total'];
                    echo $count_habis;
                    ?>
                </span>
            </a>
        </div>
        
        <!-- PESAN FILTER AKTIF -->
        <div class="text-center mt-3">
            <small class="text-muted">
                <i class="bi bi-info-circle"></i>
                <?php 
                if($filter == 'menipis') {
                    echo "Menampilkan produk dengan stok 1-5 unit (hampir habis)";
                } else {
                    echo "Menampilkan produk yang stoknya 0 (habis)";
                }
                ?>
            </small>
        </div>
    </div>
</div>

<!-- Di tabel produk, tambahkan warna baris berdasarkan stok -->
<table class="table table-bordered">
    <thead>
        <tr>
            <th>Kode</th>
            <th>Nama Produk</th>
            <th>Harga</th>
            <th>Stok</th>
            <th>Status</th>
            <th>Aksi</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach($produk as $p): 
            // Tentukan warna baris berdasarkan stok
            $row_class = '';
            $status_badge = '';
            
            if($p['stok'] == 0) {
                $row_class = 'table-danger';
                $status_badge = '<span class="badge bg-danger">Habis</span>';
            } elseif($p['stok'] <= 5) {
                $row_class = 'table-warning';
                $status_badge = '<span class="badge bg-warning text-dark">Menipis</span>';
            } else {
                $status_badge = '<span class="badge bg-success">Aman</span>';
            }
        ?>
        <tr class="<?php echo $row_class; ?>">
            <td><?php echo $p['kode']; ?></td>
            <td><?php echo $p['nama']; ?></td>
            <td>Rp <?php echo number_format($p['harga'], 0, ',', '.'); ?></td>
            <td>
                <?php echo $p['stok']; ?>
                <?php if($p['stok'] <= 5 && $p['stok'] > 0): ?>
                <br><small class="text-danger">(Hampir habis!)</small>
                <?php endif; ?>
            </td>
            <td><?php echo $status_badge; ?></td>
            <td>
                <a href="edit.php?id=<?php echo $p['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                <a href="index.php?hapus=<?php echo $p['id']; ?>" 
                   class="btn btn-sm btn-danger" 
                   onclick="return confirm('Hapus produk ini?')">Hapus</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php
// Hapus produk
if(isset($_GET['hapus'])) {
    $id = $_GET['hapus'];
    
    // VALIDASI: Pastikan ID adalah angka
    if(is_numeric($id)) {
        try {
            // Tambahkan pengecekan apakah produk ada sebelum dihapus
            $stmt = $db->prepare("SELECT COUNT(*) FROM produk WHERE id = ?");
            $stmt->execute([$id]);
            $exists = $stmt->fetchColumn();
            
            if($exists > 0) {
                $stmt = $db->prepare("DELETE FROM produk WHERE id = ?");
                $stmt->execute([$id]);
                
                // Redirect dengan pesan sukses
                $_SESSION['pesan'] = 'Produk berhasil dihapus';
                header("Location: index.php?pesan=hapus_sukses");
                exit(); // PASTIKAN ada exit() setelah header
            } else {
                $_SESSION['error'] = 'Produk tidak ditemukan';
                header("Location: index.php?pesan=produk_tidak_ada");
                exit();
            }
        } catch(PDOException $e) {
            // Log error dan tampilkan pesan user-friendly
            error_log("Error hapus produk: " . $e->getMessage());
            $_SESSION['error'] = 'Gagal menghapus produk. Silakan coba lagi.';
            header("Location: index.php?pesan=error_hapus");
            exit();
        }
    } else {
        $_SESSION['error'] = 'ID tidak valid';
        header("Location: index.php?pesan=id_tidak_valid");
        exit();
    }
}

// Ambil data produk dengan error handling
try {
    $query = "SELECT * FROM produk ORDER BY nama";
    $stmt = $db->prepare($query);
    $stmt->execute();
    $produk = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(PDOException $e) {
    error_log("Error ambil data produk: " . $e->getMessage());
    $produk = []; // Set array kosong jika error
    $_SESSION['error'] = 'Gagal memuat data produk';
}
?>


<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    <?php include '../navbar.php'; ?>
    
    <div class="container mt-4">
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h2>Manajemen Produk</h2>
            <a href="tambah.php" class="btn btn-primary">Tambah Produk</a>
        </div>

        <?php if(isset($_GET['pesan'])): ?>
            <div class="alert alert-success">
                <?php 
                if($_GET['pesan'] == 'tambah') echo "Produk berhasil ditambahkan!";
                if($_GET['pesan'] == 'edit') echo "Produk berhasil diupdate!";
                if($_GET['pesan'] == 'hapus') echo "Produk berhasil dihapus!";
                ?>
            </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Produk</th>
                            <th>Harga</th>
                            <th>Stok</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($produk as $p): ?>
                        <tr>
                            <td><?php echo $p['kode']; ?></td>
                            <td><?php echo $p['nama']; ?></td>
                            <td>Rp <?php echo number_format($p['harga'], 0, ',', '.'); ?></td>
                            <td><?php echo $p['stok']; ?></td>
                            <td>
                                <a href="edit.php?id=<?php echo $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="?hapus=<?php echo $row['id']; ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Yakin hapus produk <?php echo htmlspecialchars($row['nama']); ?>?')">
                                   Hapus
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>

