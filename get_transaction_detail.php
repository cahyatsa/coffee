<?php
require_once 'config/database.php';
header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false]);
    exit();
}

$id = $_GET['id'];

// Ambil data transaksi
$stmt = $pdo->prepare("SELECT t.*, u.full_name as cashier_name FROM transactions t JOIN users u ON t.user_id = u.id WHERE t.id = ?");
$stmt->execute([$id]);
$transaction = $stmt->fetch();

if (!$transaction) {
    echo json_encode(['success' => false]);
    exit();
}

// Ambil item transaksi
$stmt = $pdo->prepare("
    SELECT ti.*, p.name as product_name 
    FROM transaction_items ti 
    JOIN products p ON ti.product_id = p.id 
    WHERE ti.transaction_id = ?
");
$stmt->execute([$id]);
$items = $stmt->fetchAll();

echo json_encode([
    'success' => true,
    'invoice' => $transaction['invoice_number'],
    'total' => (float)$transaction['total_amount'],
    'payment' => (float)$transaction['payment_amount'],
    'change' => (float)$transaction['change_amount'],
    'cashier' => $transaction['cashier_name'],
    'date' => date('d/m/Y H:i:s', strtotime($transaction['transaction_date'])),
    'items' => array_map(function($item) {
        return [
            'product_name' => $item['product_name'],
            'quantity' => $item['quantity'],
            'price' => (float)$item['price']
        ];
    }, $items)
]);
?>