<?php
require_once 'config/database.php';
checkRole(['admin', 'kasir']);

// Get today's sales
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total, COUNT(*) as count FROM transactions WHERE DATE(transaction_date) = ?");
$stmt->execute([$today]);
$todayStats = $stmt->fetch();

// Get current month sales
$stmt = $pdo->prepare("SELECT SUM(total_amount) as total FROM transactions WHERE MONTH(transaction_date) = MONTH(CURRENT_DATE()) AND YEAR(transaction_date) = YEAR(CURRENT_DATE())");
$stmt->execute();
$monthTotal = $stmt->fetch()['total'] ?? 0;

// Get low stock ingredients
$stmt = $pdo->prepare("SELECT * FROM ingredients WHERE stock_quantity <= min_stock AND min_stock > 0");
$stmt->execute();
$lowStocks = $stmt->fetchAll();

// Chart data (last 7 days)
$stmt = $pdo->prepare("SELECT DATE(transaction_date) as date, SUM(total_amount) as total FROM transactions WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 7 DAY) GROUP BY DATE(transaction_date) ORDER BY date");
$stmt->execute();
$chartData = $stmt->fetchAll();
$dates = [];
$sales = [];
foreach ($chartData as $row) {
    $dates[] = date('d/m', strtotime($row['date']));
    $sales[] = $row['total'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar {
            background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%);
            min-height: 100vh;
            box-shadow: 2px 0 10px rgba(0,0,0,0.1);
        }
        .sidebar .nav-link {
            color: rgba(255,255,255,0.8);
            padding: 12px 20px;
            margin: 4px 0;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar .nav-link:hover, .sidebar .nav-link.active {
            background: rgba(255,255,255,0.15);
            color: white;
            transform: translateX(5px);
        }
        .card-stats {
            border: none;
            border-radius: 20px;
            background: white;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .card-stats:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .icon-circle {
            width: 50px;
            height: 50px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        .top-navbar {
            background: white;
            border-radius: 20px;
            padding: 10px 20px;
            margin-bottom: 25px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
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
                    <a href="dashboard.php" class="nav-link active"><i class="fas fa-tachometer-alt me-2"></i> Dashboard</a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="products.php" class="nav-link"><i class="fas fa-coffee me-2"></i> Manajemen Menu</a>
                        <a href="ingredients.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
                        <a href="recipe.php" class="nav-link"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                    <?php endif; ?>
                    <a href="pos.php" class="nav-link"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                    <a href="transactions.php" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        <a href="reports.php" class="nav-link"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                    <?php endif; ?>
                    <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="top-navbar d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0">Selamat datang, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h5>
                        <small class="text-muted"><?= ucfirst($_SESSION['role']) ?></small>
                    </div>
                    <div class="text-muted">
                        <i class="far fa-calendar-alt me-1"></i> <?= date('d F Y') ?>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row g-4 mb-4">
                    <div class="col-md-4">
                        <div class="card card-stats p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Penjualan Hari Ini</h6>
                                    <h3 class="mb-0 fw-bold">Rp <?= number_format($todayStats['total'] ?? 0, 0, ',', '.') ?></h3>
                                    <small><?= $todayStats['count'] ?? 0 ?> transaksi</small>
                                </div>
                                <div class="icon-circle bg-primary bg-opacity-10 text-primary">
                                    <i class="fas fa-chart-line"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-stats p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Penjualan Bulan Ini</h6>
                                    <h3 class="mb-0 fw-bold">Rp <?= number_format($monthTotal, 0, ',', '.') ?></h3>
                                </div>
                                <div class="icon-circle bg-success bg-opacity-10 text-success">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card card-stats p-3">
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    <h6 class="text-muted mb-1">Stok Menipis</h6>
                                    <h3 class="mb-0 fw-bold"><?= count($lowStocks) ?></h3>
                                    <small>bahan perlu restock</small>
                                </div>
                                <div class="icon-circle bg-warning bg-opacity-10 text-warning">
                                    <i class="fas fa-exclamation-triangle"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Chart & Low Stock Alert -->
                <div class="row">
                    <div class="col-md-8">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white border-0 pt-3">
                                <h6 class="fw-bold">Grafik Penjualan 7 Hari Terakhir</h6>
                            </div>
                            <div class="card-body">
                                <canvas id="salesChart" height="250"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card border-0 shadow-sm rounded-4">
                            <div class="card-header bg-white border-0 pt-3">
                                <h6 class="fw-bold"><i class="fas fa-bell me-2"></i>Peringatan Stok</h6>
                            </div>
                            <div class="card-body">
                                <?php if(count($lowStocks) > 0): ?>
                                    <ul class="list-unstyled">
                                        <?php foreach($lowStocks as $stock): ?>
                                            <li class="mb-2">
                                                <i class="fas fa-box me-2 text-warning"></i>
                                                <strong><?= htmlspecialchars($stock['name']) ?></strong><br>
                                                <small>Sisa: <?= $stock['stock_quantity'] ?> <?= $stock['unit'] ?> (Min: <?= $stock['min_stock'] ?>)</small>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <div class="text-center text-muted py-4">
                                        <i class="fas fa-check-circle fa-2x mb-2"></i>
                                        <p>Semua stok aman</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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
                plugins: { legend: { position: 'top' } }
            }
        });
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>