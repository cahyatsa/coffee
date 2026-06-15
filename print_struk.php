<?php
require_once 'config/database.php';
checkRole(['admin', 'kasir']);

$invoice = $_GET['invoice'] ?? '';
if (!$invoice) {
    die('Invoice tidak ditemukan.');
}

// Ambil data transaksi
$stmt = $pdo->prepare("SELECT t.*, u.full_name as cashier_name FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.invoice_number = ?");
$stmt->execute([$invoice]);
$transaction = $stmt->fetch();

if (!$transaction) {
    // Jika tidak ditemukan, tampilkan daftar transaksi terbaru dan beri pilihan
    $recent = $pdo->query("SELECT invoice_number, total_amount, transaction_date FROM transactions ORDER BY id DESC LIMIT 10")->fetchAll();
    ?>
    <!DOCTYPE html>
    <html>
    <head><title>Struk Tidak Ditemukan</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet"></head>
    <body class="container mt-5">
        <div class="alert alert-danger">
            <h4>Transaksi tidak ditemukan</h4>
            <p>Invoice <strong><?= htmlspecialchars($invoice) ?></strong> tidak ada dalam database.</p>
            <hr>
            <h5>10 Transaksi Terakhir:</h5>
            <ul>
                <?php foreach($recent as $r): ?>
                    <li><?= $r['invoice_number'] ?> - Rp <?= number_format($r['total_amount']) ?> (<?= $r['transaction_date'] ?>) 
                        <a href="?invoice=<?= urlencode($r['invoice_number']) ?>" class="btn btn-sm btn-primary">Coba Cetak</a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <a href="pos.php" class="btn btn-success">Kembali ke Kasir</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Ambil item transaksi
$stmt = $pdo->prepare("SELECT ti.*, p.name as product_name FROM transaction_items ti JOIN products p ON ti.product_id = p.id WHERE ti.transaction_id = ?");
$stmt->execute([$transaction['id']]);
$items = $stmt->fetchAll();

$barcodeUrl = "https://barcode.tec-it.com/barcode.ashx?data=" . urlencode($invoice) . "&code=Code128&dpi=96";
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Struk - CoffeePOS</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Courier New', monospace; background: #f0f2f5; display: flex; justify-content: center; align-items: center; min-height: 100vh; padding: 20px; }
        .struk-container { background: white; width: 350px; margin: auto; padding: 20px; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .struk-header { text-align: center; border-bottom: 1px dashed #ccc; padding-bottom: 10px; margin-bottom: 10px; }
        .struk-header h2 { font-size: 20px; }
        table { width: 100%; font-size: 12px; border-collapse: collapse; }
        td, th { padding: 5px 0; }
        .total-row { border-top: 1px dashed #ccc; margin-top: 10px; padding-top: 10px; }
        .barcode { text-align: center; margin: 15px 0; }
        .barcode img { width: 100%; max-width: 250px; }
        .footer { text-align: center; font-size: 10px; margin-top: 15px; border-top: 1px dashed #ccc; padding-top: 10px; }
        .btn-print { background: linear-gradient(135deg, #667eea, #764ba2); color: white; border: none; padding: 10px; border-radius: 25px; cursor: pointer; font-size: 14px; width: 100%; margin-top: 10px; }
        @media print { .btn-print { display: none; } body { background: white; } .struk-container { box-shadow: none; } }
    </style>
</head>
<body>
<div class="struk-container">
    <div class="struk-header">
        <h2>☕ CoffeePOS</h2>
        <p>Kedai Kopi Kita</p>
        <p><?= date('d/m/Y H:i:s', strtotime($transaction['transaction_date'])) ?></p>
        <p>Invoice: <?= $transaction['invoice_number'] ?></p>
        <p>Kasir: <?= htmlspecialchars($transaction['cashier_name']) ?></p>
    </div>
    <table>
        <thead><tr><th>Item</th><th>Qty</th><th>Harga</th><th>Subtotal</th></tr></thead>
        <tbody>
            <?php foreach($items as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td style="text-align:center"><?= $item['quantity'] ?></td>
                <td style="text-align:right">Rp <?= number_format($item['price'],0,',','.') ?></td>
                <td style="text-align:right">Rp <?= number_format($item['price'] * $item['quantity'],0,',','.') ?></td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
    <div class="total-row">
        <table style="width:100%">
            <tr><td style="text-align:right">Total:</td><td style="text-align:right">Rp <?= number_format($transaction['total_amount'],0,',','.') ?></td></tr>
            <tr><td style="text-align:right">Bayar:</td><td style="text-align:right">Rp <?= number_format($transaction['payment_amount'],0,',','.') ?></td></tr>
            <tr><td style="text-align:right">Kembali:</td><td style="text-align:right">Rp <?= number_format($transaction['change_amount'],0,',','.') ?></td></tr>
        </table>
    </div>
    <div class="barcode">
        <img src="<?= $barcodeUrl ?>" alt="Barcode">
        <p style="font-size:10px"><?= $transaction['invoice_number'] ?></p>
    </div>
    <div class="footer">
        <p>Terima kasih telah berkunjung!</p>
        <p>~ Selamat menikmati ~</p>
    </div>
    <button class="btn-print" onclick="window.print()">🖨️ Cetak Struk</button>
    <button class="btn-print" onclick="window.location.href='pos.php'" style="background:#6c757d">🏠 Kembali ke Kasir</button>
</div>
</body>
</html>