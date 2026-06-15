<?php
require_once 'config/database.php';
checkRole(['admin']);

$upload_dir = 'uploads/';
if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $price = $_POST['price'];
    
    // Proses upload gambar
    $image_url = $_POST['old_image'] ?? '';
    if (isset($_FILES['image_file']) && $_FILES['image_file']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $ext = strtolower(pathinfo($_FILES['image_file']['name'], PATHINFO_EXTENSION));
        if (in_array($ext, $allowed)) {
            $new_name = time() . '_' . uniqid() . '.' . $ext;
            $target = $upload_dir . $new_name;
            if (move_uploaded_file($_FILES['image_file']['tmp_name'], $target)) {
                if (!empty($image_url) && file_exists($image_url) && strpos($image_url, 'default.jpg') === false) {
                    unlink($image_url);
                }
                $image_url = $target;
            }
        }
    }
    
    if ($action === 'add') {
        if (empty($image_url)) {
            // Buat gambar default jika belum ada
            $default = $upload_dir . 'default.jpg';
            if (!file_exists($default)) {
                $img = imagecreatetruecolor(200, 200);
                $bg = imagecolorallocate($img, 118, 75, 162);
                imagefill($img, 0, 0, $bg);
                $white = imagecolorallocate($img, 255, 255, 255);
                imagestring($img, 5, 50, 90, 'Coffee', $white);
                imagejpeg($img, $default);
                imagedestroy($img);
            }
            $image_url = $default;
        }
        $stmt = $pdo->prepare("INSERT INTO products (name, category_id, price, image_url) VALUES (?,?,?,?)");
        $stmt->execute([$name, $category_id, $price, $image_url]);
    } elseif ($action === 'edit') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("UPDATE products SET name=?, category_id=?, price=?, image_url=? WHERE id=?");
        $stmt->execute([$name, $category_id, $price, $image_url, $id]);
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $pdo->prepare("SELECT image_url FROM products WHERE id=?");
        $stmt->execute([$id]);
        $img = $stmt->fetch();
        if ($img && !empty($img['image_url']) && file_exists($img['image_url']) && strpos($img['image_url'], 'default.jpg') === false) {
            unlink($img['image_url']);
        }
        $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
        $stmt->execute([$id]);
    }
    header("Location: products.php");
    exit();
}

$products = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Menu - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Inter', sans-serif; }
        .sidebar { background: linear-gradient(180deg, #2c3e50 0%, #1a2632 100%); min-height: 100vh; }
        .sidebar .nav-link { color: rgba(255,255,255,0.8); padding: 12px 20px; border-radius: 10px; transition: 0.3s; }
        .sidebar .nav-link:hover, .sidebar .nav-link.active { background: rgba(255,255,255,0.15); color: white; transform: translateX(5px); }
        .card-custom { border-radius: 20px; border: none; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .btn-primary-custom { background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; }
        .product-image-preview { width: 60px; height: 60px; object-fit: cover; border-radius: 10px; }
        .current-image { max-width: 100px; max-height: 100px; border-radius: 10px; margin-top: 5px; }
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
                <a href="products.php" class="nav-link active"><i class="fas fa-coffee me-2"></i> Manajemen Menu</a>
                <a href="ingredients.php" class="nav-link"><i class="fas fa-boxes me-2"></i> Manajemen Stok Bahan</a>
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
                <h3><i class="fas fa-coffee me-2"></i> Daftar Menu</h3>
                <button class="btn btn-primary-custom px-4 py-2 rounded-3" data-bs-toggle="modal" data-bs-target="#productModal" onclick="clearForm()">
                    <i class="fas fa-plus me-2"></i>Tambah Menu
                </button>
            </div>

            <div class="card card-custom">
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr><th>Foto</th><th>Nama</th><th>Kategori</th><th>Harga</th><th>Aksi</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach($products as $p): ?>
                                发展
                                    <td>
                                        <?php if(!empty($p['image_url']) && file_exists($p['image_url'])): ?>
                                            <img src="<?= htmlspecialchars($p['image_url']) ?>" class="product-image-preview">
                                        <?php else: ?>
                                            <i class="fas fa-mug-hot fa-2x text-muted"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($p['name']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['category_name'] ?? '-') ?></td>
                                    <td>Rp <?= number_format($p['price'], 0, ',', '.') ?></td>
                                    <td>
                                        <button class="btn btn-sm btn-outline-primary" onclick='editProduct(<?= json_encode($p) ?>)'><i class="fas fa-edit"></i> Edit</button>
                                        <form method="POST" style="display:inline" onsubmit="return confirm('Hapus menu?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?= $p['id'] ?>">
                                            <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i> Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="productModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" enctype="multipart/form-data">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalTitle">Tambah Menu</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="action" id="formAction" value="add">
                    <input type="hidden" name="id" id="productId">
                    <input type="hidden" name="old_image" id="oldImage">
                    <div class="mb-3">
                        <label>Nama Menu</label>
                        <input type="text" name="name" id="productName" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Kategori</label>
                        <select name="category_id" id="productCategory" class="form-control">
                            <option value="">Pilih</option>
                            <?php foreach($categories as $c): ?>
                                <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label>Harga (Rp)</label>
                        <input type="number" name="price" id="productPrice" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label>Foto Menu (Permanen)</label>
                        <input type="file" name="image_file" id="productImage" class="form-control" accept="image/*">
                        <small class="text-muted">Format JPG, PNG, GIF, WEBP. Kosongkan jika tidak ingin mengubah.</small>
                        <div id="imagePreview" class="mt-2"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary-custom">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
    function clearForm() {
        document.getElementById('formAction').value = 'add';
        document.getElementById('productId').value = '';
        document.getElementById('productName').value = '';
        document.getElementById('productCategory').value = '';
        document.getElementById('productPrice').value = '';
        document.getElementById('oldImage').value = '';
        document.getElementById('imagePreview').innerHTML = '';
        document.getElementById('productImage').value = '';
        document.getElementById('modalTitle').innerText = 'Tambah Menu';
    }

    function editProduct(p) {
        document.getElementById('formAction').value = 'edit';
        document.getElementById('productId').value = p.id;
        document.getElementById('productName').value = p.name;
        document.getElementById('productCategory').value = p.category_id || '';
        document.getElementById('productPrice').value = p.price;
        document.getElementById('oldImage').value = p.image_url || '';
        if (p.image_url && p.image_url !== 'uploads/default.jpg') {
            document.getElementById('imagePreview').innerHTML = `<img src="${p.image_url}" class="current-image"><br><small>Gambar saat ini</small>`;
        } else {
            document.getElementById('imagePreview').innerHTML = '<i class="fas fa-image text-muted"></i> Belum ada gambar';
        }
        document.getElementById('modalTitle').innerText = 'Edit Menu';
        new bootstrap.Modal(document.getElementById('productModal')).show();
    }

    document.getElementById('productImage').addEventListener('change', function(e) {
        const preview = document.getElementById('imagePreview');
        if (this.files && this.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) { preview.innerHTML = `<img src="${e.target.result}" class="current-image"><br><small>Gambar baru (permanen)</small>`; }
            reader.readAsDataURL(this.files[0]);
        } else {
            const old = document.getElementById('oldImage').value;
            preview.innerHTML = (old && old !== 'uploads/default.jpg') ? `<img src="${old}" class="current-image"><br><small>Gambar saat ini</small>` : '<i class="fas fa-image text-muted"></i> Belum ada gambar';
        }
    });
</script>
</body>
</html>