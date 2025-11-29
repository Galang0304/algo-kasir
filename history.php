<?php
require __DIR__ . '/config.php';
require_login();

$pdo = db();

// Normalize date helper (supports dd/mm/YYYY or YYYY-mm-dd)
$normalize = function($s) {
  $s = trim((string)$s);
  if ($s === '') return '';
  if (strpos($s, '/') !== false) {
    $dt = DateTime::createFromFormat('d/m/Y', $s);
    if ($dt) return $dt->format('Y-m-d');
  }
  // Assume YYYY-mm-dd
  return $s;
};

$defaultFrom = '';
$defaultTo = '';

$from = isset($_GET['from']) ? $normalize($_GET['from']) : $defaultFrom;
$to = isset($_GET['to']) ? $normalize($_GET['to']) : $defaultTo;
$all = ((!isset($_GET['from']) && !isset($_GET['to'])) && !$from && !$to) || (isset($_GET['all']) && $_GET['all']==1) ? 1 : 0;

$params = [];
$where = '1=1';
// Apply filters only when dates provided; otherwise show all
if ($from) { $where .= ' AND DATE(o.created_at) >= ?'; $params[] = $from; }
if ($to) { $where .= ' AND DATE(o.created_at) <= ?'; $params[] = $to; }

$sql = "SELECT o.id, o.total, o.created_at, COUNT(oi.id) AS items
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE $where
        GROUP BY o.id
        ORDER BY o.created_at DESC, o.id DESC
        LIMIT 500";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

$sumStmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) AS sum_total, COUNT(*) AS count_orders FROM orders o WHERE $where");
$sumStmt->execute($params);
$aggr = $sumStmt->fetch() ?: ['sum_total'=>0,'count_orders'=>0];
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Histori Penjualan - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <script defer src="<?= asset_url('app.js') ?>"></script>
  </head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><img src="<?= asset_url('img/logo.png') ?>" alt="Logo" onerror="this.style.display='none'"></div>
    <nav class="nav">
      <a href="<?= page_url('index.php') ?>">POS</a>
      <a class="active" href="<?= page_url('history.php') ?>">Histori Penjualan</a>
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
    <div class="muted">Kasir • Histori</div>
  </div>
<div class="wrap" style="grid-template-columns:1fr">
  <section class="card" style="margin-bottom:12px">
    <div class="row" style="justify-content:space-between;align-items:flex-end;gap:12px;flex-wrap:wrap">
      <div>
        <h3 style="margin:0">Histori Penjualan</h3>
        <div class="muted">
          Range: <?= $all ? 'Semua data' : htmlspecialchars($from) . ' s/d ' . htmlspecialchars($to) ?>
        </div>
      </div>
      <form method="get" class="row" style="gap:8px;flex-wrap:wrap">
        <div>
          <label class="muted">From</label>
          <input type="date" name="from" value="<?= htmlspecialchars($from) ?>">
        </div>
        <div>
          <label class="muted">To</label>
          <input type="date" name="to" value="<?= htmlspecialchars($to) ?>">
        </div>
        <button class="primary" type="submit">Filter</button>
        <?php
          $exportParams = [];
          if ($from) $exportParams['from'] = $from;
          if ($to) $exportParams['to'] = $to;
          $qs = http_build_query($exportParams);
          $exportHref = page_url('history_export.php') . ($qs ? ('?' . $qs) : '');
        ?>
        <a class="chip" href="<?= $exportHref ?>">Export CSV</a>
      </form>
    </div>

    <div class="row" style="gap:16px;flex-wrap:wrap;margin-top:10px">
      <div class="card" style="min-width:200px"><div class="muted">Total Orders</div><div style="font-size:22px;font-weight:700"><?= (int)$aggr['count_orders'] ?></div></div>
      <div class="card" style="min-width:200px"><div class="muted">Total Revenue</div><div style="font-size:22px;font-weight:700"><?= rupiah($aggr['sum_total']) ?></div></div>
    </div>

    <div class="table-scroll" style="margin-top:12px;border-radius:10px;overflow:auto">
      <table class="table">
        <thead>
          <tr><th style="width:80px">ID</th><th>Tanggal</th><th class="num">Items</th><th class="num">Total</th><th style="width:120px"></th></tr>
        </thead>
        <tbody>
          <?php if ($orders): ?>
            <?php foreach ($orders as $o) { ?>
              <tr>
                <td>#<?= (int)$o['id'] ?></td>
                <td><?= htmlspecialchars($o['created_at']) ?></td>
                <td class="num"><?= (int)$o['items'] ?></td>
                <td class="num"><?= rupiah($o['total']) ?></td>
                <td><a href="<?= page_url('receipt.php') ?>?id=<?= (int)$o['id'] ?>&cash=0" target="_blank">Lihat Struk</a></td>
              </tr>
            <?php } ?>
          <?php else: ?>
            <tr><td colspan="5" class="muted">No orders in this range.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
  </main>
</div>

</body>
</html>
