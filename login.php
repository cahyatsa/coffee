<?php
session_start();

// Jika sudah login, langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $role = $_POST['role'] ?? '';
    
    if ($role === 'admin') {
        $_SESSION['user_id'] = 1;
        $_SESSION['username'] = 'admin';
        $_SESSION['full_name'] = 'Administrator';
        $_SESSION['role'] = 'admin';
        header("Location: dashboard.php");
        exit();
    } 
    elseif ($role === 'kasir') {
        $_SESSION['user_id'] = 2;
        $_SESSION['username'] = 'kasir';
        $_SESSION['full_name'] = 'Kasir Utama';
        $_SESSION['role'] = 'kasir';
        header("Location: dashboard.php");
        exit();
    }
    else {
        $error = 'Silakan pilih peran terlebih dahulu!';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CoffeePOS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            font-family: 'Poppins', sans-serif;
        }
        .login-card {
            background: rgba(255,255,255,0.95);
            border-radius: 25px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            backdrop-filter: blur(10px);
            transition: transform 0.3s;
        }
        .login-card:hover { transform: translateY(-5px); }
        .btn-login {
            background: linear-gradient(135deg, #667eea, #764ba2);
            border: none;
            transition: 0.3s;
        }
        .btn-login:hover { transform: scale(1.02); opacity: 0.9; }
        .role-card {
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s;
            border-radius: 15px;
        }
        .role-card:hover {
            border-color: #764ba2;
            background: #f8f9fa;
            transform: translateY(-3px);
        }
        .role-card.selected {
            border-color: #764ba2;
            background: linear-gradient(135deg, rgba(102,126,234,0.1), rgba(118,75,162,0.1));
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-5">
                <div class="card login-card p-4">
                    <div class="text-center mb-4">
                        <i class="fas fa-mug-hot fa-3x" style="color: #764ba2;"></i>
                        <h2 class="mt-2 fw-bold">CoffeePOS</h2>
                        <p class="text-muted">Sistem Kasir Kedai Kopi</p>
                    </div>

                    <?php if($error): ?>
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <?= htmlspecialchars($error) ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    <?php endif; ?>

                    <form method="POST" id="loginForm">
                        <div class="mb-4">
                            <label class="form-label fw-bold">Pilih Peran Anda</label>
                            <div class="row g-3 mt-2">
                                <div class="col-6">
                                    <div class="role-card text-center p-3" data-role="admin" onclick="selectRole('admin')">
                                        <i class="fas fa-user-shield fa-3x" style="color: #667eea;"></i>
                                        <h5 class="mt-2 mb-0">Admin</h5>
                                        <small class="text-muted">Manajemen penuh</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="role-card text-center p-3" data-role="kasir" onclick="selectRole('kasir')">
                                        <i class="fas fa-user-tie fa-3x" style="color: #764ba2;"></i>
                                        <h5 class="mt-2 mb-0">Kasir</h5>
                                        <small class="text-muted">Transaksi & laporan</small>
                                    </div>
                                </div>
                            </div>
                            <input type="hidden" name="role" id="selectedRole" required>
                        </div>

                        <button type="submit" class="btn btn-login w-100 text-white py-2" id="loginBtn" disabled>
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </button>
                    </form>

                    <hr class="my-3">
                    <div class="text-center text-muted small">
                        <p>✨ Demo tanpa password - Pilih role dan klik Login ✨</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function selectRole(role) {
            // Hapus class selected dari semua role-card
            document.querySelectorAll('.role-card').forEach(card => {
                card.classList.remove('selected');
            });
            // Tambah class selected ke yang dipilih
            const selectedCard = document.querySelector(`.role-card[data-role="${role}"]`);
            if (selectedCard) selectedCard.classList.add('selected');
            
            // Set value hidden input
            document.getElementById('selectedRole').value = role;
            
            // Enable tombol login
            document.getElementById('loginBtn').disabled = false;
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>