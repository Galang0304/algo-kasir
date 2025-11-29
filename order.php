<?php
require __DIR__ . '/config.php';
require_login();
ensure_session();

$pdo = db();
$cart = get_cart();
if (!$cart) {
    redirect('index.php');
}

$rawCash = $_POST['cash'] ?? null;
if ($rawCash === null || $rawCash === '' || !is_numeric($rawCash)) {
    redirect('index.php?err=cash_required');
}
$cash = (int)$rawCash;

// Load products for items in cart
$ids = array_map('intval', array_keys($cart));
$in = implode(',', $ids);
$rows = $pdo->query("SELECT id, name, price FROM products WHERE id IN ($in)");
$proMap = [];
foreach ($rows as $r) { $proMap[$r['id']] = $r; }

$total = 0;
$items = [];
foreach ($cart as $pid => $qty) {
    if (!isset($proMap[$pid])) continue;
    $price = (int)$proMap[$pid]['price'];
    $qty = (int)$qty;
    $total += $price * $qty;
    $items[] = ['product_id'=>$pid, 'qty'=>$qty, 'price'=>$price];
}

if ($total <= 0) {
    redirect('index.php');
}

$pdo->beginTransaction();
try {
    $stmt = $pdo->prepare('INSERT INTO orders (total) VALUES (?)');
    $stmt->execute([$total]);
    $orderId = (int)$pdo->lastInsertId();

    $oi = $pdo->prepare('INSERT INTO order_items (order_id, product_id, qty, price) VALUES (?, ?, ?, ?)');
    foreach ($items as $it) {
        $oi->execute([$orderId, $it['product_id'], $it['qty'], $it['price']]);
    }

    $pdo->commit();
    clear_cart();
    $cashParam = max(0, $cash);
    redirect('success.php?id=' . $orderId . '&cash=' . $cashParam);
} catch (Throwable $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo 'Order failed: ' . htmlspecialchars($e->getMessage());
}
