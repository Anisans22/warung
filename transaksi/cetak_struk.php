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
<html>
<head>
    <meta charset="UTF-8">
    <title>Struk #<?php echo $transaksi['kode_transaksi']; ?></title>
    <style>
        /* RESET UNTUK THERMAL PRINTER 80mm */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Courier New', monospace;
        }
        
        /* UKURAN FIXED 80mm untuk preview dan print */
        @media screen {
            body {
                width: 80mm;
                min-height: 100vh;
                margin: 20px auto;
                padding: 0;
                font-size: 12px;
                background: white;
                box-shadow: 0 0 10px rgba(0,0,0,0.1);
                border: 1px dashed #ccc;
            }
        }
        
        @media print {
            @page {
                size: 80mm auto;
                margin: 0;
                padding: 0;
            }
            
            body {
                width: 80mm !important;
                height: auto !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: 12px !important;
                background: white !important;
                box-shadow: none !important;
                border: none !important;
            }
            
            .no-print {
                display: none !important;
            }
        }
        
        /* STRUK CONTENT */
        .struk-content {
            width: 100%;
            padding: 5px;
            line-height: 1;
        }
        
        .text-center {
            text-align: center;
            display: block;
        }
        
        .text-right {
            text-align: right;
            display: block;
        }
        
        .bold {
            font-weight: bold;
        }
        
        .separator {
            border-top: 1px dashed #000;
            margin: 5px 0;
            display: block;
        }
        
        .double-line {
            border-top: 2px solid #000;
            margin: 8px 0;
            display: block;
        }
        
        .header {
            text-align: center;
            margin-bottom: 8px;
        }
        
        .shop-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        
        .shop-info {
            font-size: 10px;
            margin-bottom: 1px;
        }
        
        .transaction-info {
            margin: 6px 0;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 1px;
            font-size: 11px;
        }
        
        .product-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-size: 11px;
        }
        
        .product-name {
            width: 55%;
            overflow: hidden;
        }
        
        .product-qty {
            width: 15%;
            text-align: center;
        }
        
        .product-price {
            width: 30%;
            text-align: right;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-size: 11px;
        }
        
        .footer {
            margin-top: 10px;
            text-align: center;
            font-size: 9px;
        }
        
        /* PRINT CONTROLS */
        .print-controls {
            position: fixed;
            top: 10px;
            right: 10px;
            background: white;
            padding: 10px;
            border-radius: 5px;
            box-shadow: 0 0 10px rgba(0,0,0,0.2);
            z-index: 1000;
        }
        
        .btn-print {
            padding: 8px 15px;
            background: #007bff;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        
        .btn-close {
            padding: 8px 15px;
            background: #6c757d;
            color: white;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            margin: 2px;
        }
        
        /* SCALE FIX untuk preview */
        @media screen and (max-width: 400px) {
            body {
                transform: scale(0.9);
                transform-origin: top center;
            }
        }
    </style>
</head>
<body>
    <!-- STRUK CONTENT -->
    <div class="struk-content">
        <!-- HEADER TOKO -->
        <div class="header">
            <div class="shop-name">SUCI OUTDOOR</div>
            <div class="shop-info">Jl. Contoh No. 123</div>
            <div class="shop-info">Telp: 0812-3456-7890</div>
            <span class="separator"></span>
        </div>
        
        <!-- INFO TRANSAKSI -->
        <div class="transaction-info">
            <div class="info-row">
                <span>No: <?php echo $transaksi['kode_transaksi']; ?></span>
                <span><?php echo date('d/m/Y', strtotime($transaksi['tanggal'])); ?></span>
            </div>
            <div class="info-row">
                <span>Kasir: <?php echo $_SESSION['username']; ?></span>
                <span><?php echo date('H:i:s', strtotime($transaksi['tanggal'])); ?></span>
            </div>
        </div>
        
        <span class="double-line"></span>
        
        <!-- DAFTAR PRODUK -->
        <div style="margin: 5px 0;">
            <?php foreach($detail as $d): ?>
            <div class="product-row">
                <div class="product-name">
                    <?php echo substr($d['nama_produk'], 0, 18); ?>
                    <div style="font-size: 9px;">
                        <?php echo $d['kode']; ?> @<?php echo number_format($d['harga_satuan'], 0, ',', '.'); ?>
                    </div>
                </div>
                <div class="product-qty"><?php echo $d['qty']; ?></div>
                <div class="product-price"><?php echo number_format($d['subtotal'], 0, ',', '.'); ?></div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <span class="double-line"></span>
        
        <!-- TOTAL -->
        <div style="margin-top: 8px;">
            <div class="total-row">
                <span>Total:</span>
                <span class="bold"><?php echo number_format($transaksi['total'], 0, ',', '.'); ?></span>
            </div>
            <div class="total-row">
                <span>Tunai:</span>
                <span><?php echo number_format($transaksi['bayar'], 0, ',', '.'); ?></span>
            </div>
            <div class="total-row">
                <span>Kembali:</span>
                <span><?php echo number_format($transaksi['kembali'], 0, ',', '.'); ?></span>
            </div>
        </div>
        
        <!-- FOOTER -->
        <div class="footer">
            <span class="separator"></span>
            <div style="margin: 5px 0; font-size: 10px;">
                *** TERIMA KASIH ***
            </div>
            <div style="font-size: 8px; margin: 3px 0;">
                Barang sudah dibeli tidak dapat<br>ditukar/dikembalikan
            </div>
            <div style="margin-top: 5px; font-size: 8px;">
                <?php echo date('d/m/Y H:i:s'); ?>
            </div>
        </div>
        
        <!-- SPASI UNTUK CUTTER -->
        <div style="height: 30px;"></div>
    </div>
    
    <!-- PRINT CONTROLS -->
    <div class="no-print print-controls">
        <div style="margin-bottom: 5px; font-size: 10px; color: #666;">
            Thermal 80mm
        </div>
        <button onclick="window.print()" class="btn-print">
            🖨️ CETAK
        </button>
        <button onclick="window.close()" class="btn-close">
            ✕ TUTUP
        </button>
    </div>
    
    <script>
        // Auto print saat halaman terbuka (opsional)
        window.onload = function() {
            // Untuk preview di browser, tidak auto print
            // window.print(); // Uncomment jika mau auto print
            
            // Fokus ke tombol print untuk keyboard shortcut
            document.querySelector('.btn-print').focus();
        };
        
        // Auto close setelah print
        window.onafterprint = function() {
            setTimeout(function() {
                window.close();
            }, 1000);
        };
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // Ctrl+P atau Cmd+P untuk print
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
            // ESC untuk close
            if (e.key === 'Escape') {
                window.close();
            }
        });
    </script>
</body>
</html>