<?php
session_start();
if(!isset($_SESSION['loggedin']) || $_SESSION['loggedin'] !== true){
    header("location: ../index.php");
    exit;
}

require_once '../config/database.php';
$database = new Database();
$db = $database->getConnection();

// Ambil produk untuk autocomplete
$stmt = $db->query("SELECT id, kode, nama, harga, stok FROM produk WHERE stok > 0 ORDER BY nama");
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kasir - Suci Outdoor</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.8.1/font/bootstrap-icons.css">
    <style>
        .cart-item {
            border-bottom: 1px solid #dee2e6;
            padding: 10px 0;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .total-box {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-top: 20px;
        }
        .product-search {
            position: relative;
        }
        .search-results {
            position: absolute;
            top: 100%;
            left: 0;
            right: 0;
            background: white;
            border: 1px solid #ddd;
            border-radius: 5px;
            max-height: 300px;
            overflow-y: auto;
            z-index: 1000;
            display: none;
        }
        .search-item {
            padding: 10px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
        }
        .search-item:hover {
            background: #f8f9fa;
        }
        .search-item:last-child {
            border-bottom: none;
        }
    </style>
</head>
<body>
    <?php include '../navbar.php'; ?>
    
    <div class="container-fluid mt-4">
        <div class="row">
            <!-- Left Column: Product Input -->
            <div class="col-md-4">
                <div class="card shadow">
                    <div class="card-header bg-primary text-white">
                        <h4><i class="bi bi-upc-scan"></i> Input Produk</h4>
                    </div>
                    <div class="card-body">
                        <div class="product-search mb-3">
                            <label class="form-label">Scan/Ketik Kode atau Nama Produk</label>
                            <div class="input-group">
                                <input type="text" id="searchInput" class="form-control" 
                                       placeholder="Contoh: BRG001 atau Indomie" autofocus>
                                <button class="btn btn-outline-secondary" type="button" 
                                        onclick="clearSearch()">
                                    <i class="bi bi-x-circle"></i>
                                </button>
                            </div>
                            <div id="searchResults" class="search-results"></div>
                        </div>
                        
                        <div id="productForm" class="card bg-light p-3" style="display: none;">
                            <h5>Detail Produk</h5>
                            <input type="hidden" id="productId">
                            <div class="mb-2">
                                <label>Produk</label>
                                <input type="text" id="productName" class="form-control" readonly>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <label>Harga</label>
                                    <input type="number" id="productPrice" class="form-control" readonly>
                                </div>
                                <div class="col-md-6">
                                    <label>Stok Tersedia</label>
                                    <input type="number" id="productStock" class="form-control" readonly>
                                </div>
                            </div>
                            <div class="mt-2">
                                <label>Jumlah (Qty)</label>
                                <input type="number" id="productQty" class="form-control" value="1" min="1">
                            </div>
                            <button class="btn btn-success mt-3 w-100" onclick="addToCart()">
                                <i class="bi bi-cart-plus"></i> Tambah ke Keranjang
                            </button>
                        </div>
                        
                        <!-- Quick Product List -->
                        <div class="mt-4">
                            <h6><i class="bi bi-lightning"></i> Produk Cepat</h6>
                            <div class="row">
                                <?php 
                                $quickProducts = array_slice($products, 0, 6);
                                foreach($quickProducts as $p): 
                                ?>
                                <div class="col-md-6 mb-2">
                                    <button class="btn btn-outline-primary w-100 text-start" 
                                            onclick="quickAddProduct(<?php echo $p['id']; ?>)">
                                        <small>
                                            <strong><?php echo $p['kode']; ?></strong><br>
                                            <?php echo substr($p['nama'], 0, 15); ?><br>
                                            Rp <?php echo number_format($p['harga'], 0, ',', '.'); ?>
                                        </small>
                                    </button>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Right Column: Shopping Cart -->
            <div class="col-md-8">
                <div class="card shadow">
                    <div class="card-header bg-success text-white">
                        <h4><i class="bi bi-cart"></i> Keranjang Belanja</h4>
                    </div>
                    <div class="card-body">
                        <!-- Cart Items -->
                        <div id="cartContainer">
                            <div class="text-center text-muted py-5">
                                <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                                <h5 class="mt-3">Keranjang Kosong</h5>
                                <p>Tambahkan produk terlebih dahulu</p>
                            </div>
                        </div>
                        
                        <!-- Total & Payment -->
                        <div class="total-box">
                            <div class="row">
                                <div class="col-md-6">
                                    <h3>Total: Rp <span id="totalAmount">0</span></h3>
                                    <p class="text-muted" id="itemCount">0 item</p>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-3">
                                        <label>Uang Diterima (Bayar)</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" id="paymentAmount" class="form-control" 
                                                   placeholder="0" oninput="calculateChange()">
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label>Kembalian</label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" id="changeAmount" class="form-control" readonly>
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button class="btn btn-primary btn-lg" onclick="processTransaction()">
                                            <i class="bi bi-check-circle"></i> PROSES TRANSAKSI
                                        </button>
                                        <button class="btn btn-danger" onclick="clearCart()">
                                            <i class="bi bi-trash"></i> Kosongkan Keranjang
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- JavaScript -->
    <script>
        // Data produk untuk JavaScript
        const products = <?php echo json_encode($products); ?>;
        let cart = [];
        
        // Search functionality
        document.getElementById('searchInput').addEventListener('input', function() {
            const query = this.value.toLowerCase();
            const results = document.getElementById('searchResults');
            
            if (query.length < 2) {
                results.style.display = 'none';
                return;
            }
            
            const filtered = products.filter(p => 
                p.kode.toLowerCase().includes(query) || 
                p.nama.toLowerCase().includes(query)
            );
            
            if (filtered.length > 0) {
                results.innerHTML = filtered.map(p => `
                    <div class="search-item" onclick="selectProduct(${p.id})">
                        <strong>${p.kode}</strong> - ${p.nama}<br>
                        <small>Rp ${p.harga.toLocaleString()} | Stok: ${p.stok}</small>
                    </div>
                `).join('');
                results.style.display = 'block';
            } else {
                results.innerHTML = '<div class="search-item text-muted">Produk tidak ditemukan</div>';
                results.style.display = 'block';
            }
        });
        
        // Select product from search
        function selectProduct(productId) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            document.getElementById('productId').value = product.id;
            document.getElementById('productName').value = product.nama;
            document.getElementById('productPrice').value = product.harga;
            document.getElementById('productStock').value = product.stok;
            document.getElementById('productQty').value = 1;
            document.getElementById('productQty').max = product.stok;
            
            document.getElementById('productForm').style.display = 'block';
            document.getElementById('searchInput').value = '';
            document.getElementById('searchResults').style.display = 'none';
            
            // Auto focus on quantity
            document.getElementById('productQty').focus();
        }
        
        // Quick add product
        function quickAddProduct(productId) {
            const product = products.find(p => p.id == productId);
            if (!product) return;
            
            // Add directly to cart with quantity 1
            const existingItem = cart.find(item => item.id == productId);
            
            if (existingItem) {
                if (existingItem.qty < product.stok) {
                    existingItem.qty++;
                    existingItem.subtotal = existingItem.qty * existingItem.harga;
                } else {
                    alert('Stok tidak mencukupi!');
                    return;
                }
            } else {
                cart.push({
                    id: product.id,
                    kode: product.kode,
                    nama: product.nama,
                    harga: product.harga,
                    qty: 1,
                    subtotal: product.harga
                });
            }
            
            updateCartDisplay();
        }
        
        // Add to cart
        function addToCart() {
            const productId = document.getElementById('productId').value;
            const qty = parseInt(document.getElementById('productQty').value);
            const product = products.find(p => p.id == productId);
            
            if (!product || qty < 1) {
                alert('Jumlah tidak valid!');
                return;
            }
            
            if (qty > product.stok) {
                alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                return;
            }
            
            const existingItem = cart.find(item => item.id == productId);
            
            if (existingItem) {
                const newQty = existingItem.qty + qty;
                if (newQty > product.stok) {
                    alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                    return;
                }
                existingItem.qty = newQty;
                existingItem.subtotal = existingItem.qty * existingItem.harga;
            } else {
                cart.push({
                    id: product.id,
                    kode: product.kode,
                    nama: product.nama,
                    harga: product.harga,
                    qty: qty,
                    subtotal: product.harga * qty
                });
            }
            
            updateCartDisplay();
            clearProductForm();
            document.getElementById('searchInput').focus();
        }
        
        // Update cart display
        function updateCartDisplay() {
            const container = document.getElementById('cartContainer');
            const total = cart.reduce((sum, item) => sum + item.subtotal, 0);
            const itemCount = cart.reduce((sum, item) => sum + item.qty, 0);
            
            if (cart.length === 0) {
                container.innerHTML = `
                    <div class="text-center text-muted py-5">
                        <i class="bi bi-cart-x" style="font-size: 3rem;"></i>
                        <h5 class="mt-3">Keranjang Kosong</h5>
                        <p>Tambahkan produk terlebih dahulu</p>
                    </div>
                `;
                document.getElementById('totalAmount').textContent = '0';
                document.getElementById('itemCount').textContent = '0 item';
                return;
            }
            
            let html = `
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="table-light">
                            <tr>
                                <th width="5%">#</th>
                                <th width="35%">Produk</th>
                                <th width="15%">Harga</th>
                                <th width="15%">Qty</th>
                                <th width="20%">Subtotal</th>
                                <th width="10%">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
            `;
            
            cart.forEach((item, index) => {
                html += `
                    <tr>
                        <td>${index + 1}</td>
                        <td>
                            <strong>${item.kode}</strong><br>
                            <small>${item.nama}</small>
                        </td>
                        <td>Rp ${item.harga.toLocaleString()}</td>
                        <td>
                            <div class="input-group input-group-sm">
                                <button class="btn btn-outline-secondary" onclick="updateQty(${index}, -1)">-</button>
                                <input type="number" class="form-control text-center" 
                                       value="${item.qty}" min="1" 
                                       onchange="updateQtyManual(${index}, this.value)" style="width: 60px;">
                                <button class="btn btn-outline-secondary" onclick="updateQty(${index}, 1)">+</button>
                            </div>
                        </td>
                        <td>Rp ${item.subtotal.toLocaleString()}</td>
                        <td>
                            <button class="btn btn-danger btn-sm" onclick="removeFromCart(${index})">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            
            html += `
                        </tbody>
                    </table>
                </div>
            `;
            
            container.innerHTML = html;
            document.getElementById('totalAmount').textContent = total.toLocaleString();
            document.getElementById('itemCount').textContent = `${itemCount} item`;
            calculateChange();
        }
        
        // Update quantity
        function updateQty(index, change) {
            const item = cart[index];
            const product = products.find(p => p.id == item.id);
            
            const newQty = item.qty + change;
            if (newQty < 1) {
                removeFromCart(index);
                return;
            }
            
            if (newQty > product.stok) {
                alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                return;
            }
            
            item.qty = newQty;
            item.subtotal = item.qty * item.harga;
            updateCartDisplay();
        }
        
        function updateQtyManual(index, value) {
            const newQty = parseInt(value);
            if (isNaN(newQty) || newQty < 1) {
                updateCartDisplay(); // Reset to original value
                return;
            }
            
            const item = cart[index];
            const product = products.find(p => p.id == item.id);
            
            if (newQty > product.stok) {
                alert(`Stok tidak mencukupi! Stok tersedia: ${product.stok}`);
                updateCartDisplay(); // Reset to original value
                return;
            }
            
            item.qty = newQty;
            item.subtotal = item.qty * item.harga;
            updateCartDisplay();
        }
        
        // Remove from cart
        function removeFromCart(index) {
            if (confirm('Hapus produk dari keranjang?')) {
                cart.splice(index, 1);
                updateCartDisplay();
            }
        }
        
        // Clear cart
        function clearCart() {
            if (cart.length === 0) return;
            
            if (confirm('Kosongkan seluruh keranjang?')) {
                cart = [];
                updateCartDisplay();
            }
        }
        
        // Clear product form
        function clearProductForm() {
            document.getElementById('productForm').style.display = 'none';
            document.getElementById('productId').value = '';
            document.getElementById('productName').value = '';
            document.getElementById('productPrice').value = '';
            document.getElementById('productStock').value = '';
            document.getElementById('productQty').value = '1';
        }
        
        // Clear search
        function clearSearch() {
            document.getElementById('searchInput').value = '';
            document.getElementById('searchResults').style.display = 'none';
            document.getElementById('productForm').style.display = 'none';
            document.getElementById('searchInput').focus();
        }
        
        // Calculate change
        function calculateChange() {
            const total = cart.reduce((sum, item) => sum + item.subtotal, 0);
            const payment = parseInt(document.getElementById('paymentAmount').value) || 0;
            const change = payment - total;
            
            document.getElementById('changeAmount').value = change > 0 ? change : 0;
        }
        
        // Process transaction
        function processTransaction() {
            if (cart.length === 0) {
                alert('Keranjang masih kosong!');
                return;
            }
            
            const total = cart.reduce((sum, item) => sum + item.subtotal, 0);
            const payment = parseInt(document.getElementById('paymentAmount').value) || 0;
            
            if (payment < total) {
                alert('Uang yang dibayarkan kurang!');
                document.getElementById('paymentAmount').focus();
                return;
            }
            
            if (!confirm(`Proses transaksi sebesar Rp ${total.toLocaleString()}?`)) {
                return;
            }
            
            // Send to server
            fetch('proses_transaksi.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    cart: cart,
                    total: total,
                    bayar: payment,
                    kembali: payment - total
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Transaksi berhasil!\nKode: ' + data.kode_transaksi);
                    
                    // Reset cart
                    cart = [];
                    updateCartDisplay();
                    document.getElementById('paymentAmount').value = '';
                    document.getElementById('changeAmount').value = '';
                    
                    // Ask to print receipt
                    if (confirm('Cetak struk transaksi?')) {
                        window.open(`cetak_struk.php?id=${data.transaksi_id}`, '_blank');
                    }
                    
                    // Back to focus
                    document.getElementById('searchInput').focus();
                } else {
                    alert('Error: ' + data.message);
                }
            })
            .catch(error => {
                alert('Terjadi kesalahan: ' + error);
            });
        }
        
        // Keyboard shortcuts
        document.addEventListener('keydown', function(e) {
            // F1 - Focus search
            if (e.key === 'F1') {
                e.preventDefault();
                document.getElementById('searchInput').focus();
            }
            // F2 - Process transaction
            else if (e.key === 'F2') {
                e.preventDefault();
                processTransaction();
            }
            // F3 - Clear cart
            else if (e.key === 'F3') {
                e.preventDefault();
                clearCart();
            }
            // Enter in search
            else if (e.target.id === 'searchInput' && e.key === 'Enter') {
                e.preventDefault();
                if (products.length > 0) {
                    selectProduct(products[0].id);
                }
            }
            // Enter in qty
            else if (e.target.id === 'productQty' && e.key === 'Enter') {
                e.preventDefault();
                addToCart();
            }
        });
        
        // Initialize
        document.getElementById('searchInput').focus();
    </script>
</body>
</html>