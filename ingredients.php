<?php
require_once 'config/database.php';
checkRole(['admin']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $stmt = $pdo->prepare("INSERT INTO ingredients (name, unit, stock_quantity, min_stock) VALUES (?, ?, ?, ?)");
        $stmt->execute([$_POST['name'], $_POST['unit'], $_POST['stock_quantity'] ?: 0, $_POST['min_stock'] ?: 0]);
        $success = "Bahan baku berhasil ditambahkan.";
    } 
    elseif ($action === 'edit') {
        $stmt = $pdo->prepare("UPDATE ingredients SET name=?, unit=?, stock_quantity=?, min_stock=? WHERE id=?");
        $stmt->execute([$_POST['name'], $_POST['unit'], $_POST['stock_quantity'], $_POST['min_stock'], $_POST['id']]);
        $success = "Bahan baku berhasil diupdate.";
    }
    elseif ($action === 'delete') {
        $stmt = $pdo->prepare("DELETE FROM ingredients WHERE id=?");
        $stmt->execute([$_POST['id']]);
        $success = "Bahan baku berhasil dihapus.";
    }
    elseif ($action === 'adjust_stock') {
        // Tambah atau kurangi stok
        $adjust = (int)$_POST['adjustment']; // bisa positif atau negatif
        $stmt = $pdo->prepare("UPDATE ingredients SET stock_quantity = stock_quantity + ? WHERE id=?");
        $stmt->execute([$adjust, $_POST['id']]);
        $success = "Stok berhasil disesuaikan.";
    }
}

// Fetch all ingredients
$ingredients = $pdo->query("SELECT * FROM ingredients ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Stok Bahan - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .btn-primary-custom { background: linear-gradient(135deg, #667eea, #764ba2); border: none; }
        .stock-low { background-color: #fff3cd; }
        .stock-critical { background-color: #f8d7da; }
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
                    <a href="ingredients.php" class="nav-link active"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
                    <a href="recipe.php" class="nav-link"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                    <a href="pos.php" class="nav-link"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                    <a href="transactions.php" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                    <a href="reports.php" class="nav-link"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                    <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</h3>
                    <button class="btn btn-primary-custom text-white px-4 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#ingredientModal" onclick="clearForm()">
                        <i class="fas fa-plus me-2"></i>Tambah Bahan
                    </button>
                </div>

                <?php if(isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>

                <div class="card card-custom">
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Nama Bahan</th>
                                        <th>Satuan</th>
                                        <th>Stok Saat Ini</th>
                                        <th>Stok Minimum</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach($ingredients as $ing): ?>
                                        <?php 
                                            $isLow = $ing['stock_quantity'] <= $ing['min_stock'];
                                            $isCritical = $ing['stock_quantity'] <= ($ing['min_stock'] / 2);
                                            $rowClass = $isCritical ? 'stock-critical' : ($isLow ? 'stock-low' : '');
                                        ?>
                                        <tr class="<?= $rowClass ?>">
                                            <td><strong><?= htmlspecialchars($ing['name']) ?></strong></td>
                                            <td><?= htmlspecialchars($ing['unit']) ?></td>
                                            <td><?= number_format($ing['stock_quantity'], 0, ',', '.') ?> <?= $ing['unit'] ?></td>
                                            <td><?= number_format($ing['min_stock'], 0, ',', '.') ?> <?= $ing['unit'] ?></td>
                                            <td>
                                                <?php if($isCritical): ?>
                                                    <span class="badge bg-danger">Kritis</span>
                                                <?php elseif($isLow): ?>
                                                    <span class="badge bg-warning text-dark">Menipis</span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">Aman</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <button class="btn btn-sm btn-outline-primary" onclick="editIngredient(<?= htmlspecialchars(json_encode($ing)) ?>)"><i class="fas fa-edit"></i></button>
                                                <button class="btn btn-sm btn-outline-success" onclick="adjustStock(<?= $ing['id'] ?>, '<?= addslashes($ing['name']) ?>')"><i class="fas fa-plus-circle"></i> Stok</button>
                                                <button class="btn btn-sm btn-outline-danger" onclick="confirmDelete(<?= $ing['id'] ?>)"><i class="fas fa-trash"></i></button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if(count($ingredients) == 0): ?>
                                        <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada data bahan. Klik "Tambah Bahan" untuk memulai.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit Bahan -->
    <div class="modal fade" id="ingredientModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalTitle">Tambah Bahan Baku</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="formAction" value="add">
                        <input type="hidden" name="id" id="ingredientId">
                        <div class="mb-3">
                            <label>Nama Bahan</label>
                            <input type="text" name="name" id="ingName" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Satuan (gram, ml, pcs, dll)</label>
                            <input type="text" name="unit" id="ingUnit" class="form-control" required>
                        </div>
                        <div class="mb-3">
                            <label>Stok Awal</label>
                            <input type="number" name="stock_quantity" id="ingStock" class="form-control" step="any" value="0">
                        </div>
                        <div class="mb-3">
                            <label>Stok Minimum (Peringatan)</label>
                            <input type="number" name="min_stock" id="ingMinStock" class="form-control" step="any" value="0">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary-custom text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal Adjust Stok -->
    <div class="modal fade" id="adjustStockModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title">Sesuaikan Stok</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" value="adjust_stock">
                        <input type="hidden" name="id" id="adjustId">
                        <p>Bahan: <strong id="adjustName"></strong></p>
                        <div class="mb-3">
                            <label>Penyesuaian (+ untuk tambah, - untuk kurangi)</label>
                            <input type="number" name="adjustment" id="adjustValue" class="form-control" step="any" required>
                            <small class="text-muted">Contoh: 100 (tambah), -50 (kurangi)</small>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary-custom text-white">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Delete -->
    <form id="deleteForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function clearForm() {
            document.getElementById('formAction').value = 'add';
            document.getElementById('ingredientId').value = '';
            document.getElementById('ingName').value = '';
            document.getElementById('ingUnit').value = '';
            document.getElementById('ingStock').value = '0';
            document.getElementById('ingMinStock').value = '0';
            document.getElementById('modalTitle').innerText = 'Tambah Bahan Baku';
        }

        function editIngredient(ing) {
            document.getElementById('formAction').value = 'edit';
            document.getElementById('ingredientId').value = ing.id;
            document.getElementById('ingName').value = ing.name;
            document.getElementById('ingUnit').value = ing.unit;
            document.getElementById('ingStock').value = ing.stock_quantity;
            document.getElementById('ingMinStock').value = ing.min_stock;
            document.getElementById('modalTitle').innerText = 'Edit Bahan Baku';
            new bootstrap.Modal(document.getElementById('ingredientModal')).show();
        }

        function adjustStock(id, name) {
            document.getElementById('adjustId').value = id;
            document.getElementById('adjustName').innerText = name;
            document.getElementById('adjustValue').value = '';
            new bootstrap.Modal(document.getElementById('adjustStockModal')).show();
        }

        function confirmDelete(id) {
            if(confirm('Yakin hapus bahan ini? Data resep yang menggunakan bahan ini juga akan terpengaruh.')) {
                document.getElementById('deleteId').value = id;
                document.getElementById('deleteForm').submit();
            }
        }
    </script>
</body>
</html>