<?php
require_once 'config/database.php';
checkRole(['admin', 'kasir']);

$error = '';

// Proses checkout (sama seperti sebelumnya)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $cart = json_decode($_POST['cart_data'], true);
    $payment_method = $_POST['payment_method'] ?? 'cash';
    $payment = floatval($_POST['payment']);
    $total = floatval($_POST['total']);
    
    if (empty($cart)) {
        $error = "Keranjang kosong!";
    } elseif ($payment_method == 'cash' && $payment < $total) {
        $error = "Pembayaran kurang!";
    } else {
        try {
            $pdo->beginTransaction();
            $date = date('Ymd');
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM transactions WHERE invoice_number LIKE ?");
            $stmt->execute(["INV-$date-%"]);
            $lastCount = $stmt->fetch()['count'];
            $nextNumber = str_pad($lastCount + 1, 4, '0', STR_PAD_LEFT);
            $invoice = "INV-$date-$nextNumber";
            $change = ($payment_method == 'cash') ? ($payment - $total) : 0;
            $user_id = $_SESSION['user_id'];
            
            $stmt = $pdo->prepare("INSERT INTO transactions (invoice_number, user_id, total_amount, payment_amount, change_amount) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$invoice, $user_id, $total, $payment, $change]);
            $transactionId = $pdo->lastInsertId();
            
            foreach ($cart as $item) {
                $stmt = $pdo->prepare("INSERT INTO transaction_items (transaction_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
                $stmt->execute([$transactionId, $item['id'], $item['quantity'], $item['price']]);
                // Kurangi stok
                $stmt2 = $pdo->prepare("SELECT ingredient_id, quantity_needed FROM product_ingredients WHERE product_id = ?");
                $stmt2->execute([$item['id']]);
                $requirements = $stmt2->fetchAll();
                foreach ($requirements as $req) {
                    $used = $req['quantity_needed'] * $item['quantity'];
                    $pdo->prepare("UPDATE ingredients SET stock_quantity = stock_quantity - ? WHERE id = ?")->execute([$used, $req['ingredient_id']]);
                }
            }
            $pdo->commit();
            $_SESSION['cart'] = [];
            header("Location: print_struk.php?invoice=" . urlencode($invoice));
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Transaksi gagal: " . $e->getMessage();
        }
    }
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.is_available = 1 ORDER BY p.name")->fetchAll();
$cart = $_SESSION['cart'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transaksi Kasir - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap');
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .product-card { cursor: pointer; border-radius: 20px; border: none; box-shadow: 0 4px 12px rgba(0,0,0,0.05); transition: all 0.3s ease; overflow: hidden; background: white; }
        .product-card:hover { transform: translateY(-8px); box-shadow: 0 20px 30px -12px rgba(0,0,0,0.2); }
        .product-img { width: 100%; height: 150px; display: flex; align-items: center; justify-content: center; background: #fef9f0; overflow: hidden; }
        .product-img img { width: 100%; height: 100%; object-fit: cover; }
        .cart-card { border-radius: 24px; border: none; background: white; box-shadow: 0 12px 28px rgba(0,0,0,0.08); }
        .cart-item { border-bottom: 1px solid #f0f0f0; padding: 12px 0; }
        .total-box { background: linear-gradient(135deg, #667eea, #764ba2); border-radius: 24px; padding: 20px; color: white; }
        .method-card { cursor: pointer; border: 2px solid transparent; border-radius: 16px; padding: 12px; text-align: center; transition: all 0.2s; background: #f8f9fa; }
        .method-card.active { border-color: #764ba2; background: linear-gradient(135deg, #f3e8ff, #faf5ff); }
        .modal-custom .modal-content { border-radius: 24px; }
    </style>
</head>
<body>
<div class="container-fluid">
    <div class="row">
        <!-- Sidebar (sama seperti sebelumnya) -->
        <div class="col-md-2 p-0 sidebar">
            <div class="text-center py-4"><i class="fas fa-mug-hot fa-2x text-white"></i><h4 class="text-white mt-2">CoffeePOS</h4></div>
            <nav class="nav flex-column px-3">
                <a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                <?php if($_SESSION['role']=='admin'): ?>
                <a href="products.php" class="nav-link"><i class="fas fa-coffee me-2"></i> Manajemen Menu</a>
                <a href="ingredients.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
                <a href="recipe.php" class="nav-link"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                <?php endif; ?>
                <a href="pos.php" class="nav-link active"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                <a href="transactions.php" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                <?php if($_SESSION['role']=='admin'): ?>
                <a href="reports.php" class="nav-link"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                <?php endif; ?>
                <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="col-md-10 p-4">
            <h3 class="mb-4 fw-bold"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</h3>
            <?php if($error): ?>
                <div class="alert alert-danger rounded-4"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <div class="row g-4">
                <!-- Daftar Produk -->
                <div class="col-lg-7">
                    <div class="row g-3">
                        <?php foreach($products as $product): ?>
                        <div class="col-md-4 col-sm-6">
                            <div class="card product-card h-100" onclick="addToCart(<?= $product['id'] ?>, '<?= addslashes($product['name']) ?>', <?= $product['price'] ?>)">
                                <div class="product-img">
                                    <?php if(!empty($product['image_url']) && file_exists($product['image_url'])): ?>
                                        <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>">
                                    <?php else: ?>
                                        <i class="fas fa-mug-hot fa-4x text-muted"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="card-body text-center p-3">
                                    <h6 class="fw-bold mb-1"><?= htmlspecialchars($product['name']) ?></h6>
                                    <small class="text-muted"><?= htmlspecialchars($product['category_name']) ?></small>
                                    <div class="mt-2"><span class="badge bg-primary px-3 py-2 rounded-pill">Rp <?= number_format($product['price'],0,',','.') ?></span></div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Keranjang Belanja (tanpa pilihan metode di sini) -->
                <div class="col-lg-5">
                    <div class="cart-card p-4">
                        <h5 class="mb-3"><i class="fas fa-shopping-cart text-primary me-2"></i> Keranjang Belanja</h5>
                        <div id="cartItems" style="max-height: 350px; overflow-y: auto;" class="mb-3"></div>
                        <div class="total-box mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold">Total Tagihan</span>
                                <span class="fw-bold fs-4" id="totalAmount">Rp 0</span>
                            </div>
                            <button class="btn btn-light w-100 mt-2 fw-bold" id="checkoutBtn" onclick="showPaymentModal()">
                                <i class="fas fa-credit-card me-2"></i> Proses Pembayaran
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal Pilihan Metode Pembayaran (Muncul saat klik proses pembayaran) -->
<div class="modal fade" id="paymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content modal-custom">
            <div class="modal-header border-0">
                <h5 class="modal-title fw-bold"><i class="fas fa-wallet me-2"></i>Pilih Metode Pembayaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="modalTotal" class="text-center mb-4">
                    <span class="text-muted">Total yang harus dibayar</span>
                    <h2 class="fw-bold text-primary" id="modalTotalAmount">Rp 0</h2>
                </div>
                <div class="row g-3" id="methodOptions">
                    <div class="col-4">
                        <div class="method-card" data-method="cash" onclick="selectMethodInModal('cash')">
                            <i class="fas fa-money-bill-wave fa-2x text-success"></i>
                            <div class="mt-1 fw-bold">Cash</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="method-card" data-method="qris" onclick="selectMethodInModal('qris')">
                            <i class="fas fa-qrcode fa-2x text-primary"></i>
                            <div class="mt-1 fw-bold">QRIS</div>
                        </div>
                    </div>
                    <div class="col-4">
                        <div class="method-card" data-method="bank" onclick="selectMethodInModal('bank')">
                            <i class="fas fa-university fa-2x text-info"></i>
                            <div class="mt-1 fw-bold">Bank Transfer</div>
                        </div>
                    </div>
                </div>
                <div id="paymentDetailArea" class="mt-4"></div>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="button" class="btn btn-primary-custom" id="confirmPaymentBtn" style="background: linear-gradient(135deg, #667eea, #764ba2); border: none;" onclick="confirmPayment()">
                    <i class="fas fa-check-circle me-1"></i> Konfirmasi & Cetak Struk
                </button>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    let cart = <?= json_encode($cart) ?>;
    let selectedMethod = 'cash';
    let currentTotal = 0;
    let paymentModal;

    function updateCartDisplay() {
        const container = document.getElementById('cartItems');
        let total = 0;
        container.innerHTML = '';
        if (cart.length === 0) {
            container.innerHTML = '<div class="text-muted text-center py-4">Keranjang kosong</div>';
        } else {
            cart.forEach((item, idx) => {
                total += item.price * item.quantity;
                container.innerHTML += `
                    <div class="cart-item d-flex justify-content-between align-items-center">
                        <div><strong>${item.name}</strong><br>Rp ${item.price.toLocaleString()} x ${item.quantity}</div>
                        <div class="text-end">Rp ${(item.price * item.quantity).toLocaleString()}<br>
                        <button class="btn btn-sm btn-outline-danger mt-1" onclick="removeItem(${idx})"><i class="fas fa-trash-alt"></i> Hapus</button></div>
                    </div>`;
            });
        }
        document.getElementById('totalAmount').innerText = 'Rp ' + total.toLocaleString();
        currentTotal = total;
    }

    function addToCart(id, name, price) {
        let existing = cart.find(i => i.id === id);
        if(existing) existing.quantity++;
        else cart.push({id, name, price, quantity: 1});
        updateCartDisplay();
    }

    function removeItem(idx) { cart.splice(idx,1); updateCartDisplay(); }

    function showPaymentModal() {
        if (cart.length === 0) {
            alert('Keranjang masih kosong!');
            return;
        }
        // Reset pilihan metode
        selectedMethod = 'cash';
        document.querySelectorAll('.method-card').forEach(card => card.classList.remove('active'));
        document.querySelector('.method-card[data-method="cash"]').classList.add('active');
        document.getElementById('modalTotalAmount').innerText = 'Rp ' + currentTotal.toLocaleString();
        document.getElementById('paymentDetailArea').innerHTML = '';
        paymentModal = new bootstrap.Modal(document.getElementById('paymentModal'));
        paymentModal.show();
        // Tampilkan area input cash sebagai default
        updatePaymentDetailInModal();
    }

    function selectMethodInModal(method) {
        selectedMethod = method;
        document.querySelectorAll('.method-card').forEach(card => card.classList.remove('active'));
        document.querySelector(`.method-card[data-method="${method}"]`).classList.add('active');
        updatePaymentDetailInModal();
    }

    function updatePaymentDetailInModal() {
        const detailArea = document.getElementById('paymentDetailArea');
        if (selectedMethod === 'cash') {
            detailArea.innerHTML = `
                <div class="mb-3">
                    <label class="form-label fw-bold">Jumlah Bayar (Cash)</label>
                    <input type="number" id="modalCashPayment" class="form-control" placeholder="Masukkan jumlah uang" oninput="calculateModalChange()">
                    <div class="mt-2 d-flex justify-content-between">
                        <span>Kembalian:</span>
                        <span id="modalChangeAmount" class="fw-bold">Rp 0</span>
                    </div>
                </div>
            `;
        } else if (selectedMethod === 'qris') {
            detailArea.innerHTML = `
                <div class="text-center p-3 bg-light rounded-3">
                    <i class="fas fa-qrcode fa-3x text-primary mb-2"></i>
                    <p>Scan QR Code berikut untuk membayar:</p>
                    <img src="https://quickchart.io/qr?text=CoffeePOS%20Bayar%20Rp${currentTotal.toLocaleString()}&size=180" style="width:180px; margin:0 auto;">
                    <p class="small text-muted mt-2">Total: <strong>Rp ${currentTotal.toLocaleString()}</strong></p>
                    <div class="alert alert-info mt-2 py-1">* Simulasi: setelah scan, klik konfirmasi.</div>
                </div>
            `;
        } else if (selectedMethod === 'bank') {
            detailArea.innerHTML = `
                <div class="p-3 bg-light rounded-3">
                    <p><i class="fas fa-university me-2"></i> Transfer ke rekening berikut:</p>
                    <hr>
                    <p><strong>Bank BCA</strong><br>123-456-7890<br>a.n. CoffeePOS</p>
                    <p><strong>Bank Mandiri</strong><br>987-654-3210<br>a.n. CoffeePOS</p>
                    <p class="small text-muted">Total transfer: <strong>Rp ${currentTotal.toLocaleString()}</strong></p>
                    <div class="alert alert-info mt-2 py-1">* Konfirmasi setelah transfer.</div>
                </div>
            `;
        }
        if (selectedMethod === 'cash') {
            document.getElementById('modalCashPayment')?.focus();
        }
    }

    function calculateModalChange() {
        const payment = parseFloat(document.getElementById('modalCashPayment')?.value) || 0;
        const change = payment - currentTotal;
        const changeSpan = document.getElementById('modalChangeAmount');
        if (changeSpan) changeSpan.innerText = 'Rp ' + (change >= 0 ? change.toLocaleString() : '0');
    }

    function confirmPayment() {
        let paymentAmount = currentTotal;
        if (selectedMethod === 'cash') {
            const paymentInput = document.getElementById('modalCashPayment');
            if (!paymentInput) return;
            const paymentVal = parseFloat(paymentInput.value);
            if (isNaN(paymentVal) || paymentVal < currentTotal) {
                alert('Jumlah pembayaran kurang dari total!');
                return;
            }
            paymentAmount = paymentVal;
        } else if (selectedMethod === 'qris') {
            if (!confirm(`Total Rp ${currentTotal.toLocaleString()}. Lanjutkan dengan pembayaran QRIS?`)) return;
            paymentAmount = currentTotal;
        } else if (selectedMethod === 'bank') {
            if (!confirm(`Total Rp ${currentTotal.toLocaleString()}. Lanjutkan dengan transfer bank?`)) return;
            paymentAmount = currentTotal;
        }

        // Kirim form ke server
        const form = document.createElement('form');
        form.method = 'POST';
        form.innerHTML = `<input name="cart_data" value='${JSON.stringify(cart)}'>
                         <input name="total" value="${currentTotal}">
                         <input name="payment" value="${paymentAmount}">
                         <input name="payment_method" value="${selectedMethod}">
                         <input name="checkout" value="1">`;
        document.body.appendChild(form);
        form.submit();
    }

    updateCartDisplay();
</script>
</body>
</html>