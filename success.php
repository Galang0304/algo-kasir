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

$it = $pdo->prepare('SELECT SUM(qty) AS items FROM order_items WHERE order_id=?');
$it->execute([$id]);
$items = (int)($it->fetch()['items'] ?? 0);

$total = (int)$order['total'];
$change = max(0, $cash - $total);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Checkout Berhasil - #<?= $order['id'] ?></title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <script defer src="<?= asset_url('app.js') ?>"></script>
  <style>
    .box{max-width:640px;margin:40px auto}
    .oktxt{color:#06d6a0;font-weight:800}
    .kv{display:flex;justify-content:space-between;padding:6px 0;border-bottom:1px solid #2b2c35}
  </style>
  </head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><img src="<?= asset_url('img/logo.png') ?>" alt="Logo" onerror="this.style.display='none'"></div>
    <nav class="nav">
      <a href="<?= page_url('index.php') ?>">POS</a>
      <a href="<?= page_url('history.php') ?>">Histori Penjualan</a>
      <a href="<?= page_url('analytics.php') ?>">Analisis</a>
      <a href="<?= page_url('admin.php') ?>">Admin</a>
      <a href="<?= page_url('logout.php') ?>" data-confirm="Logout now?">Logout</a>
    </nav>
  </aside>
  <main class="content">
  <div class="topbar">
    <div class="row" style="gap:8px">
      <button id="toggleSidebar" class="toggle">☰ Menu</button>
      <button id="collapseSidebar" type="button" class="collapse-btn">◀ Sidebar</button>
    </div>
    <div class="muted">Kasir • Selesai</div>
  </div>
<div class="wrap" style="grid-template-columns:1fr">
  <section class="card box">
    <h2 class="oktxt">Checkout Berhasil</h2>
    <div class="muted">Order ID #<?= (int)$order['id'] ?> • <?= htmlspecialchars($order['created_at']) ?></div>

    <div style="margin-top:12px">
      <div class="kv"><strong>Jumlah Item</strong><span><?= $items ?></span></div>
      <div class="kv"><strong>Total</strong><span><?= rupiah($total) ?></span></div>
      <div class="kv"><strong>Cash</strong><span><?= rupiah($cash) ?></span></div>
      <div class="kv"><strong>Kembalian</strong><span><?= rupiah($change) ?></span></div>
    </div>

    <div class="right" style="margin-top:12px;gap:8px">
      <a class="chip" target="_blank" href="<?= page_url('receipt.php') ?>?id=<?= (int)$order['id'] ?>&cash=<?= (int)$cash ?>">Print Struk</a>
      <a class="chip" href="<?= page_url('history.php') ?>">Lewati &amp; Lihat Histori</a>
      <a class="chip" href="<?= page_url('index.php') ?>">Kembali ke POS</a>
    </div>
  </section>
</div>
  </main>
</div>

</body>
</html>
