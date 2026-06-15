<?php
require_once 'config/database.php';
checkRole(['admin', 'kasir']);

// Ambil semua transaksi
$stmt = $pdo->query("
    SELECT t.*, u.full_name as cashier_name 
    FROM transactions t 
    JOIN users u ON t.user_id = u.id 
    ORDER BY t.transaction_date DESC
");
$transactions = $stmt->fetchAll();

// Ambil total keseluruhan
$stmtTotal = $pdo->query("SELECT SUM(total_amount) as grand_total, COUNT(*) as total_count FROM transactions");
$totals = $stmtTotal->fetch();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Riwayat Transaksi - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); background: white; }
        .stat-card { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-radius: 20px; padding: 20px; }
        .badge-status { background: #28a745; color: white; padding: 5px 10px; border-radius: 20px; font-size: 12px; }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 p-0 sidebar">
                <div class="text-center py-4">
                    <i class="fas fa-mug-hot fa-2x text-white"></i>
                    <h4 class="text-white mt-2">CoffeePOS</h4>
                </div>
                <nav class="nav flex-column px-3">
                    <a href="dashboard.php" class="nav-link"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="products.php" class="nav-link"><i class="fas fa-coffee me-2"></i> Manajemen Menu</a>
                        <a href="ingredients.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
                        <a href="recipe.php" class="nav-link"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                    <?php endif; ?>
                    <a href="pos.php" class="nav-link"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                    <a href="transactions.php" class="nav-link active"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="fas fa-history me-2"></i> Riwayat Transaksi</h3>
                </div>

                <!-- Statistik Ringkas -->
                <div class="row g-4 mb-4">
                    <div class="col-md-6">
                        <div class="stat-card">
                            <h6 class="opacity-75">Total Pendapatan</h6>
                            <h2 class="fw-bold">Rp <?= number_format($totals['grand_total'] ?? 0, 0, ',', '.') ?></h2>
                            <small>Semua transaksi</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="stat-card">
                            <h6 class="opacity-75">Jumlah Transaksi</h6>
                            <h2 class="fw-bold"><?= number_format($totals['total_count'] ?? 0) ?></h2>
                            <small>Total penjualan</small>
                        </div>
                    </div>
                </div>

                <!-- Tabel Riwayat Transaksi -->
                <div class="card card-custom">
                    <div class="card-header bg-white border-0 pt-3">
                        <h5><i class="fas fa-receipt me-2"></i> Daftar Semua Transaksi</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Kasir</th>
                                        <th>Total</th>
                                        <th>Pembayaran</th>
                                        <th>Kembalian</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(count($transactions) > 0): ?>
                                        <?php foreach($transactions as $t): ?>
                                            <tr>
                                                <td><span class="fw-bold"><?= htmlspecialchars($t['invoice_number']) ?></span></td>
                                                <td><?= htmlspecialchars($t['cashier_name']) ?></td>
                                                <td class="fw-bold">Rp <?= number_format($t['total_amount'], 0, ',', '.') ?></td>
                                                <td>Rp <?= number_format($t['payment_amount'], 0, ',', '.') ?></td>
                                                <td>Rp <?= number_format($t['change_amount'], 0, ',', '.') ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($t['transaction_date'])) ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="showDetail(<?= $t['id'] ?>, '<?= addslashes($t['invoice_number']) ?>')">
                                                        <i class="fas fa-eye"></i> Detail
                                                    </button>
                                                 </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="7" class="text-center py-4 text-muted">Belum ada transaksi. Lakukan transaksi di halaman Kasir.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Detail Transaksi -->
    <div class="modal fade" id="detailModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Detail Transaksi - <span id="detailInvoice"></span></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailContent">
                    <div class="text-center py-3">Loading...</div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function showDetail(transactionId, invoiceNumber) {
            document.getElementById('detailInvoice').innerText = invoiceNumber;
            document.getElementById('detailContent').innerHTML = '<div class="text-center py-3">Memuat data...</div>';
            new bootstrap.Modal(document.getElementById('detailModal')).show();
            
            // Fetch detail via AJAX (bisa juga pake fetch, tapi karena sederhana kita buat endpoint di file ini)
            fetch(`get_transaction_detail.php?id=${transactionId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        let html = `
                            <table class="table table-bordered">
                                <thead class="table-light">
                                    <tr><th>Produk</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr>
                                </thead>
                                <tbody>
                        `;
                        data.items.forEach(item => {
                            html += `<tr><td>${item.product_name}</td><td>${item.quantity}</td><td>Rp ${item.price.toLocaleString()}</td><td>Rp ${(item.price * item.quantity).toLocaleString()}</td></tr>`;
                        });
                        html += `
                                </tbody>
                                <tfoot>
                                    <tr><th colspan="3" class="text-end">Total</th><th>Rp ${data.total.toLocaleString()}</th></tr>
                                    <tr><td colspan="3" class="text-end">Pembayaran</td><td>Rp ${data.payment.toLocaleString()}</td></tr>
                                    <tr><td colspan="3" class="text-end">Kembalian</td><td>Rp ${data.change.toLocaleString()}</td></tr>
                                    <tr><td colspan="3" class="text-end">Kasir</td><td>${data.cashier}</td></tr>
                                    <tr><td colspan="3" class="text-end">Tanggal</td><td>${data.date}</td></tr>
                                </tfoot>
                            </table>
                        `;
                        document.getElementById('detailContent').innerHTML = html;
                    } else {
                        document.getElementById('detailContent').innerHTML = '<div class="alert alert-danger">Gagal memuat detail.</div>';
                    }
                })
                .catch(() => {
                    document.getElementById('detailContent').innerHTML = '<div class="alert alert-danger">Terjadi kesalahan.</div>';
                });
        }
    </script>
</body>
</html>