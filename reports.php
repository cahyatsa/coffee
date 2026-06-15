<?php
require_once 'config/database.php';
checkRole(['admin']);

// Filter tanggal
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-d');

// Laporan harian (group by date)
$stmt = $pdo->prepare("
    SELECT DATE(transaction_date) as date, 
           SUM(total_amount) as total, 
           COUNT(*) as count,
           SUM(payment_amount) as payment_total
    FROM transactions 
    WHERE DATE(transaction_date) BETWEEN ? AND ?
    GROUP BY DATE(transaction_date)
    ORDER BY date DESC
");
$stmt->execute([$start_date, $end_date]);
$dailyReports = $stmt->fetchAll();

// Laporan bulanan (group by month)
$stmt = $pdo->prepare("
    SELECT DATE_FORMAT(transaction_date, '%Y-%m') as month,
           DATE_FORMAT(transaction_date, '%M %Y') as month_name,
           SUM(total_amount) as total,
           COUNT(*) as count
    FROM transactions 
    WHERE transaction_date IS NOT NULL
    GROUP BY DATE_FORMAT(transaction_date, '%Y-%m')
    ORDER BY month DESC
    LIMIT 12
");
$stmt->execute();
$monthlyReports = $stmt->fetchAll();

// Total keseluruhan
$stmt = $pdo->query("SELECT SUM(total_amount) as grand_total, COUNT(*) as total_transactions FROM transactions");
$totals = $stmt->fetch();

// Data untuk grafik (7 hari terakhir)
$stmt = $pdo->prepare("
    SELECT DATE(transaction_date) as date, SUM(total_amount) as total
    FROM transactions 
    WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE(transaction_date)
    ORDER BY date
");
$stmt->execute();
$chartData = $stmt->fetchAll();
$dates = [];
$sales = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $dates[] = date('d/m', strtotime($date));
    $found = false;
    foreach ($chartData as $row) {
        if ($row['date'] == $date) {
            $sales[] = $row['total'];
            $found = true;
            break;
        }
    }
    if (!$found) $sales[] = 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Penjualan - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); background: white; }
        .btn-primary-custom { background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; }
        .btn-primary-custom:hover { opacity: 0.9; color: white; }
        .stat-card { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border-radius: 20px; padding: 20px; }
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
                    <a href="products.php" class="nav-link"><i class="fas fa-coffee me-2"></i> Manajemen Menu</a>
                    <a href="ingredients.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
                    <a href="recipe.php" class="nav-link"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                    <a href="pos.php" class="nav-link"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                    <a href="transactions.php" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                    <a href="reports.php" class="nav-link active"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                    <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <h3 class="mb-4"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</h3>

                <!-- Statistik Ringkas -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="opacity-75">Total Pendapatan</h6>
                            <h2 class="fw-bold">Rp <?= number_format($totals['grand_total'] ?? 0, 0, ',', '.') ?></h2>
                            <small>Semua waktu</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="opacity-75">Total Transaksi</h6>
                            <h2 class="fw-bold"><?= number_format($totals['total_transactions'] ?? 0) ?></h2>
                            <small>Semua waktu</small>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="stat-card">
                            <h6 class="opacity-75">Rata-rata per Transaksi</h6>
                            <h2 class="fw-bold">Rp <?= number_format(($totals['total_transactions'] > 0 ? ($totals['grand_total'] / $totals['total_transactions']) : 0), 0, ',', '.') ?></h2>
                            <small>Semua waktu</small>
                        </div>
                    </div>
                </div>

                <!-- Grafik 7 Hari -->
                <div class="card card-custom mb-4">
                    <div class="card-header bg-white border-0 pt-3">
                        <h5><i class="fas fa-chart-bar me-2"></i> Grafik Penjualan 7 Hari Terakhir</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="salesChart" height="200"></canvas>
                    </div>
                </div>

                <!-- Filter Laporan Harian -->
                <div class="card card-custom mb-4">
                    <div class="card-header bg-white border-0 pt-3 d-flex justify-content-between align-items-center">
                        <h5><i class="fas fa-calendar-day me-2"></i> Laporan Harian</h5>
                        <form method="GET" class="d-flex gap-2">
                            <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $start_date ?>" style="width: auto;">
                            <span class="align-self-center">s.d.</span>
                            <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $end_date ?>" style="width: auto;">
                            <button type="submit" class="btn btn-primary-custom btn-sm">Filter</button>
                            <a href="reports.php" class="btn btn-secondary btn-sm">Reset</a>
                        </form>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Tanggal</th><th>Jumlah Transaksi</th><th>Total Penjualan</th><th>Rata-rata per Transaksi</th></tr>
                                </thead>
                                <tbody>
                                    <?php if(count($dailyReports) > 0): ?>
                                        <?php foreach($dailyReports as $row): ?>
                                            <tr>
                                                <td><strong><?= date('d F Y', strtotime($row['date'])) ?></strong></td>
                                                <td><?= number_format($row['count']) ?> transaksi</td>
                                                <td class="fw-bold">Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                                                <td>Rp <?= number_format(($row['count'] > 0 ? $row['total'] / $row['count'] : 0), 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada data transaksi pada periode ini.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if(count($dailyReports) > 0): ?>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th>Total</th>
                                            <th><?= number_format(array_sum(array_column($dailyReports, 'count'))) ?> transaksi</th>
                                            <th>Rp <?= number_format(array_sum(array_column($dailyReports, 'total')), 0, ',', '.') ?></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Laporan Bulanan -->
                <div class="card card-custom">
                    <div class="card-header bg-white border-0 pt-3">
                        <h5><i class="fas fa-calendar-alt me-2"></i> Laporan Bulanan (12 Bulan Terakhir)</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr><th>Bulan</th><th>Jumlah Transaksi</th><th>Total Penjualan</th><th>Rata-rata per Transaksi</th></tr>
                                </thead>
                                <tbody>
                                    <?php if(count($monthlyReports) > 0): ?>
                                        <?php foreach($monthlyReports as $row): ?>
                                            <tr>
                                                <td><strong><?= htmlspecialchars($row['month_name']) ?></strong></td>
                                                <td><?= number_format($row['count']) ?> transaksi</td>
                                                <td class="fw-bold">Rp <?= number_format($row['total'], 0, ',', '.') ?></td>
                                                <td>Rp <?= number_format(($row['count'] > 0 ? $row['total'] / $row['count'] : 0), 0, ',', '.') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="4" class="text-center py-4 text-muted">Belum ada data transaksi bulanan.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                                <?php if(count($monthlyReports) > 0): ?>
                                    <tfoot class="table-light">
                                        <tr>
                                            <th>Total</th>
                                            <th><?= number_format(array_sum(array_column($monthlyReports, 'count'))) ?> transaksi</th>
                                            <th>Rp <?= number_format(array_sum(array_column($monthlyReports, 'total')), 0, ',', '.') ?></th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const ctx = document.getElementById('salesChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?= json_encode($dates) ?>,
                datasets: [{
                    label: 'Penjualan (Rp)',
                    data: <?= json_encode($sales) ?>,
                    borderColor: '#764ba2',
                    backgroundColor: 'rgba(118, 75, 162, 0.1)',
                    borderWidth: 3,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: true,
                plugins: {
                    legend: { position: 'top' },
                    tooltip: { callbacks: { label: (ctx) => `Rp ${ctx.raw.toLocaleString()}` } }
                },
                scales: {
                    y: { ticks: { callback: (val) => `Rp ${val.toLocaleString()}` } }
                }
            }
        });
    </script>
</body>
</html>