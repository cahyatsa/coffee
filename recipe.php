<?php
require_once 'config/database.php';
checkRole(['admin']);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add_recipe') {
        // Cek apakah sudah ada resep untuk produk ini
        $check = $pdo->prepare("SELECT id FROM product_ingredients WHERE product_id = ? AND ingredient_id = ?");
        $check->execute([$_POST['product_id'], $_POST['ingredient_id']]);
        if ($check->fetch()) {
            $error = "Bahan sudah terdaftar untuk produk ini. Gunakan edit.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO product_ingredients (product_id, ingredient_id, quantity_needed) VALUES (?, ?, ?)");
            $stmt->execute([$_POST['product_id'], $_POST['ingredient_id'], $_POST['quantity_needed']]);
            $success = "Resep berhasil ditambahkan.";
        }
    }
    elseif ($action === 'edit_recipe') {
        $stmt = $pdo->prepare("UPDATE product_ingredients SET quantity_needed = ? WHERE id = ?");
        $stmt->execute([$_POST['quantity_needed'], $_POST['id']]);
        $success = "Resep berhasil diupdate.";
    }
    elseif ($action === 'delete_recipe') {
        $stmt = $pdo->prepare("DELETE FROM product_ingredients WHERE id = ?");
        $stmt->execute([$_POST['id']]);
        $success = "Resep berhasil dihapus.";
    }
}

// Get all products and ingredients
$products = $pdo->query("SELECT id, name FROM products ORDER BY name")->fetchAll();
$ingredients = $pdo->query("SELECT id, name, unit FROM ingredients ORDER BY name")->fetchAll();

// Get all recipes with product and ingredient names
$recipes = $pdo->query("
    SELECT pi.*, p.name as product_name, i.name as ingredient_name, i.unit 
    FROM product_ingredients pi
    JOIN products p ON pi.product_id = p.id
    JOIN ingredients i ON pi.ingredient_id = i.id
    ORDER BY p.name, i.name
")->fetchAll();

// Group recipes by product for display
$grouped = [];
foreach ($recipes as $r) {
    $grouped[$r['product_id']]['product_name'] = $r['product_name'];
    $grouped[$r['product_id']]['ingredients'][] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Resep Produk - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .btn-primary-custom { background: linear-gradient(135deg, #667eea, #764ba2); border: none; }
        .recipe-card { background: white; border-radius: 15px; margin-bottom: 20px; overflow: hidden; transition: 0.2s; }
        .recipe-header { background: #f8f9fa; padding: 15px 20px; border-bottom: 1px solid #e9ecef; }
        .recipe-body { padding: 15px 20px; }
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
                    <a href="recipe.php" class="nav-link active"><i class="fas fa-blender me-2"></i> Resep Produk</a>
                    <a href="pos.php" class="nav-link"><i class="fas fa-cash-register me-2"></i> Transaksi Kasir</a>
                    <a href="transactions.php" class="nav-link"><i class="fas fa-history me-2"></i> Riwayat Transaksi</a>
                    <a href="reports.php" class="nav-link"><i class="fas fa-chart-line me-2"></i> Laporan Penjualan</a>
                    <a href="logout.php" class="nav-link mt-5"><i class="fas fa-sign-out-alt me-2"></i> Logout</a>
                </nav>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h3><i class="fas fa-blender me-2"></i> Resep Produk (Bahan per Porsi)</h3>
                    <button class="btn btn-primary-custom text-white px-4 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#recipeModal" onclick="clearRecipeForm()">
                        <i class="fas fa-plus me-2"></i>Tambah Resep
                    </button>
                </div>

                <?php if(isset($success)): ?>
                    <div class="alert alert-success alert-dismissible fade show"><?= $success ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php elseif(isset($error)): ?>
                    <div class="alert alert-danger alert-dismissible fade show"><?= $error ?><button class="btn-close" data-bs-dismiss="alert"></button></div>
                <?php endif; ?>

                <?php if(empty($grouped)): ?>
                    <div class="alert alert-info">Belum ada resep. Silakan tambahkan resep untuk setiap produk.</div>
                <?php else: ?>
                    <?php foreach($grouped as $productId => $product): ?>
                        <div class="recipe-card">
                            <div class="recipe-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0"><i class="fas fa-coffee me-2"></i> <?= htmlspecialchars($product['product_name']) ?></h5>
                            </div>
                            <div class="recipe-body">
                                <table class="table table-sm table-borderless">
                                    <thead>
                                        <tr><th>Bahan</th><th>Jumlah per porsi</th><th>Aksi</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($product['ingredients'] as $ing): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($ing['ingredient_name']) ?></td>
                                                <td><?= number_format($ing['quantity_needed'], 0, ',', '.') ?> <?= $ing['unit'] ?></td>
                                                <td>
                                                    <button class="btn btn-sm btn-outline-primary" onclick="editRecipe(<?= htmlspecialchars(json_encode($ing)) ?>)"><i class="fas fa-edit"></i></button>
                                                    <button class="btn btn-sm btn-outline-danger" onclick="confirmDeleteRecipe(<?= $ing['id'] ?>)"><i class="fas fa-trash"></i></button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Tambah/Edit Resep -->
    <div class="modal fade" id="recipeModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST">
                    <div class="modal-header">
                        <h5 class="modal-title" id="recipeModalTitle">Tambah Resep</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <input type="hidden" name="action" id="recipeAction" value="add_recipe">
                        <input type="hidden" name="id" id="recipeId">
                        <div class="mb-3">
                            <label>Produk / Menu</label>
                            <select name="product_id" id="recipeProduct" class="form-control" required>
                                <option value="">Pilih Produk</option>
                                <?php foreach($products as $p): ?>
                                    <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Bahan Baku</label>
                            <select name="ingredient_id" id="recipeIngredient" class="form-control" required>
                                <option value="">Pilih Bahan</option>
                                <?php foreach($ingredients as $i): ?>
                                    <option value="<?= $i['id'] ?>"><?= htmlspecialchars($i['name']) ?> (<?= $i['unit'] ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label>Jumlah yang Dibutuhkan (per porsi)</label>
                            <input type="number" name="quantity_needed" id="recipeQuantity" class="form-control" step="any" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="submit" class="btn btn-primary-custom text-white">Simpan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Form Delete Resep -->
    <form id="deleteRecipeForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete_recipe">
        <input type="hidden" name="id" id="deleteRecipeId">
    </form>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function clearRecipeForm() {
            document.getElementById('recipeAction').value = 'add_recipe';
            document.getElementById('recipeId').value = '';
            document.getElementById('recipeProduct').value = '';
            document.getElementById('recipeIngredient').value = '';
            document.getElementById('recipeQuantity').value = '';
            document.getElementById('recipeModalTitle').innerText = 'Tambah Resep';
        }

        function editRecipe(recipe) {
            document.getElementById('recipeAction').value = 'edit_recipe';
            document.getElementById('recipeId').value = recipe.id;
            document.getElementById('recipeProduct').value = recipe.product_id;
            document.getElementById('recipeIngredient').value = recipe.ingredient_id;
            document.getElementById('recipeQuantity').value = recipe.quantity_needed;
            document.getElementById('recipeModalTitle').innerText = 'Edit Resep';
            new bootstrap.Modal(document.getElementById('recipeModal')).show();
        }

        function confirmDeleteRecipe(id) {
            if(confirm('Yakin hapus resep ini?')) {
                document.getElementById('deleteRecipeId').value = id;
                document.getElementById('deleteRecipeForm').submit();
            }
        }
    </script>
</body>
</html>