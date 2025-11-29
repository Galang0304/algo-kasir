<?php
require __DIR__ . '/config.php';
require_login();

$pdo = db();
$id = (int)($_GET['id'] ?? 0);
$cash = (int)($_GET['cash'] ?? 0);

if ($id <= 0) redirect('index.php');

$o = $pdo->prepare('SELECT id, total, created_at FROM orders WHERE id=?');
$o->execute([$id]);
$order = $o->fetch();
if (!$order) redirect('index.php');

$it = $pdo->prepare('SELECT oi.qty, oi.price, p.name FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=? ORDER BY p.name');
$it->execute([$id]);
$items = $it->fetchAll();

$total = (int)$order['total'];
$change = max(0, $cash - $total);
$parts = indo_datetime_parts($order['created_at']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Receipt #<?= $order['id'] ?></title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <style>
    .receipt{max-width:520px;margin:20px auto;background:#fff;color:#111;padding:16px;border-radius:10px}
    .rc-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:10px}
    .rc-items{width:100%;border-collapse:collapse}
    .rc-items th,.rc-items td{border-bottom:1px dashed #ccc;padding:6px 4px;text-align:left}
    .rc-tot{display:flex;justify-content:flex-end;gap:20px;margin-top:8px}
    .print{display:flex;gap:8px;justify-content:center;margin-top:12px}
    .k{color:#666}
  </style>
</head>
<body>
  <div class="receipt">
    <div class="rc-head">
      <div><strong>ALGOCOFFEE</strong><div class="k">Cafe Algo - Receipt</div></div>
      <div>
        #<?= $order['id'] ?>
        <div class="k"><?= htmlspecialchars($parts['time']) ?></div>
        <div class="k"><?= htmlspecialchars($parts['date']) ?></div>
        <div class="k">Waktu di Makassar, Kota Makassar, Sulawesi Selatan</div>
      </div>
    </div>

    <table class="rc-items">
      <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th>Sub</th></tr></thead>
      <tbody>
      <?php foreach ($items as $r): $sub = (int)$r['price']*(int)$r['qty']; ?>
        <tr>
          <td><?= htmlspecialchars($r['name']) ?></td>
          <td><?= (int)$r['qty'] ?></td>
          <td><?= rupiah($r['price']) ?></td>
          <td><?= rupiah($sub) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div class="rc-tot">
      <div>
        <div>Total</div>
        <div>Cash</div>
        <div>Change</div>
      </div>
      <div style="text-align:right">
        <div><?= rupiah($total) ?></div>
        <div><?= rupiah($cash) ?></div>
        <div><?= rupiah($change) ?></div>
      </div>
    </div>

    <div class="print">
      <a href="<?= page_url('index.php') ?>" class="btn">Back</a>
      <button class="primary" onclick="window.print()">Print</button>
    </div>
  </div>
</body>
</html>
