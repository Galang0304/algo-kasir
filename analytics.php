<?php
require __DIR__ . '/config.php';
require_login();

$pdo = db();

// KPIs
$today = $pdo->query("SELECT COALESCE(SUM(total),0) AS s FROM orders WHERE DATE(created_at)=CURDATE()")->fetch()['s'] ?? 0;
$week = $pdo->query("SELECT COALESCE(SUM(total),0) AS s FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetch()['s'] ?? 0;
$month = $pdo->query("SELECT COALESCE(SUM(total),0) AS s FROM orders WHERE DATE_FORMAT(created_at,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetch()['s'] ?? 0;

// Cost / Profit metrics
$profitTodayRow = $pdo->query("SELECT COALESCE(SUM(oi.qty*oi.price),0) rev, COALESCE(SUM(oi.qty*p.cost),0) cog FROM order_items oi JOIN products p ON p.id=oi.product_id JOIN orders o ON o.id=oi.order_id WHERE DATE(o.created_at)=CURDATE()")->fetch();
$profitWeekRow = $pdo->query("SELECT COALESCE(SUM(oi.qty*oi.price),0) rev, COALESCE(SUM(oi.qty*p.cost),0) cog FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)")->fetch();
$profitMonthRow = $pdo->query("SELECT COALESCE(SUM(oi.qty*oi.price),0) rev, COALESCE(SUM(oi.qty*p.cost),0) cog FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE DATE_FORMAT(oi.created_at,'%Y-%m') = DATE_FORMAT(CURDATE(),'%Y-%m')")->fetch();

$revToday = (int)($profitTodayRow['rev'] ?? 0); $cogToday = (int)($profitTodayRow['cog'] ?? 0); $labaToday = $revToday - $cogToday; $marginToday = $revToday>0? round(($labaToday/$revToday)*100,1):0;
$revWeek = (int)($profitWeekRow['rev'] ?? 0); $cogWeek = (int)($profitWeekRow['cog'] ?? 0); $labaWeek = $revWeek - $cogWeek; $marginWeek = $revWeek>0? round(($labaWeek/$revWeek)*100,1):0;
$revMonth = (int)($profitMonthRow['rev'] ?? 0); $cogMonth = (int)($profitMonthRow['cog'] ?? 0); $labaMonth = $revMonth - $cogMonth; $marginMonth = $revMonth>0? round(($labaMonth/$revMonth)*100,1):0;

// Last 7 days series
$rows = $pdo->query("SELECT DATE(created_at) d, SUM(total) s FROM orders WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) GROUP BY DATE(created_at)")->fetchAll();
$map = [];
foreach ($rows as $r) { $map[$r['d']] = (int)$r['s']; }
$series = [];
for ($i=6; $i>=0; $i--) {
  $d = date('Y-m-d', strtotime("-{$i} day"));
  $series[] = ['d'=>$d, 's'=>$map[$d] ?? 0];
}
$max = max(1, ...array_map(fn($x)=>$x['s'], $series));

// Top products by qty and revenue
$top = $pdo->query("SELECT p.name, SUM(oi.qty) qty, SUM(oi.qty*oi.price) rev, SUM(oi.qty*p.cost) cog
                    FROM order_items oi JOIN products p ON p.id=oi.product_id
                    WHERE oi.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                    GROUP BY oi.product_id
                    ORDER BY qty DESC
                    LIMIT 10")->fetchAll();

// Top 5 for bar chart (by profit)
$top5 = $pdo->query("SELECT p.name, SUM(oi.qty*oi.price)-SUM(oi.qty*p.cost) profit
                     FROM order_items oi JOIN products p ON p.id=oi.product_id
                     WHERE oi.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                     GROUP BY oi.product_id
                     ORDER BY profit DESC
                     LIMIT 5")->fetchAll();
$maxProfit = 0; foreach ($top5 as $t) { $maxProfit = max($maxProfit, (int)$t['profit']); }
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Analisis - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <script defer src="<?= asset_url('app.js') ?>"></script>
  <style>
    .bars{display:flex;gap:8px;align-items:flex-end;height:160px}
    .bar{width:28px;background:var(--accent);border-radius:6px 6px 0 0;display:flex;align-items:flex-end;justify-content:center;color:#111;font-size:10px}
    .bar span{transform:translateY(14px)}
    .label{font-size:11px;color:var(--muted);text-align:center}
  </style>
  </head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><img src="<?= asset_url('img/logo.png') ?>" alt="Logo" onerror="this.style.display='none'"></div>
    <nav class="nav">
      <a href="<?= page_url('index.php') ?>">POS</a>
      <a href="<?= page_url('history.php') ?>">Histori Penjualan</a>
      <a class="active" href="<?= page_url('analytics.php') ?>">Analisis</a>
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
    <div class="muted">Kasir • Analisis</div>
  </div>
<div class="wrap" style="grid-template-columns:1fr">
  <section class="card">
    <h3>Ringkasan Penjualan & Laba</h3>
    <div class="row" style="gap:16px;flex-wrap:wrap">
      <div class="card" style="min-width:220px"><div class="muted">Hari Ini (Revenue)</div><div style="font-size:20px;font-weight:700"><?= rupiah($today) ?></div><div style="font-size:12px;color:#06d6a0">Laba: <?= rupiah($labaToday) ?> (<?= $marginToday ?>%)</div></div>
      <div class="card" style="min-width:220px"><div class="muted">7 Hari (Revenue)</div><div style="font-size:20px;font-weight:700"><?= rupiah($week) ?></div><div style="font-size:12px;color:#06d6a0">Laba: <?= rupiah($labaWeek) ?> (<?= $marginWeek ?>%)</div></div>
      <div class="card" style="min-width:220px"><div class="muted">Bulan Ini (Revenue)</div><div style="font-size:20px;font-weight:700"><?= rupiah($month) ?></div><div style="font-size:12px;color:#06d6a0">Laba: <?= rupiah($labaMonth) ?> (<?= $marginMonth ?>%)</div></div>
      <div class="card" style="min-width:220px"><div class="muted">Bulan Ini (COGS)</div><div style="font-size:20px;font-weight:700"><?= rupiah($cogMonth) ?></div><div style="font-size:12px;color:#ff6b6b">Margin: <?= $marginMonth ?>%</div></div>
    </div>
  </section>

  <section class="card">
    <h3>Penjualan 7 Hari</h3>
    <div class="bars">
      <?php foreach ($series as $pt): $h = (int)round(($pt['s']/$max)*140)+8; ?>
        <div class="bar" style="height:<?= $h ?>px" title="<?= htmlspecialchars($pt['d']) ?>: <?= rupiah($pt['s']) ?>">
          <span></span>
        </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:8px;justify-content:space-between">
      <?php foreach ($series as $pt): ?>
        <div class="label"><?= htmlspecialchars(date('d/m', strtotime($pt['d']))) ?></div>
      <?php endforeach; ?>
    </div>
  </section>

  <section class="card">
    <h3>Produk Teratas (30 Hari)</h3>
    <table style="width:100%;border-collapse:collapse">
      <thead><tr><th>Produk</th><th>Qty</th><th>Revenue</th><th>COGS</th><th>Laba</th><th>Margin%</th></tr></thead>
      <tbody>
        <?php foreach ($top as $t): $rev=(int)$t['rev']; $cog=(int)$t['cog']; $laba=$rev-$cog; $m=$rev>0?round(($laba/$rev)*100,1):0; ?>
          <tr>
            <td><?= htmlspecialchars($t['name']) ?></td>
            <td><?= (int)$t['qty'] ?></td>
            <td><?= rupiah($rev) ?></td>
            <td><?= rupiah($cog) ?></td>
            <td style="color:#06d6a0;font-weight:600"><?= rupiah($laba) ?></td>
            <td><?= $m ?>%</td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$top): ?><tr><td colspan="6" class="muted">No data yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </section>

  <section class="card">
    <h3>Top 5 Profit (30 Hari)</h3>
    <div class="bars">
      <?php foreach ($top5 as $tp): $ph = $maxProfit>0 ? (int)round(((int)$tp['profit']/$maxProfit)*140)+8 : 8; ?>
        <div class="bar" style="height:<?= $ph ?>px;background:#06d6a0" title="<?= htmlspecialchars($tp['name']) ?>: <?= rupiah((int)$tp['profit']) ?>">
          <span></span>
        </div>
      <?php endforeach; ?>
    </div>
    <div style="display:flex;gap:8px;justify-content:space-between">
      <?php foreach ($top5 as $tp): ?>
        <div class="label" style="max-width:60px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($tp['name']) ?>"><?= htmlspecialchars(mb_strimwidth($tp['name'],0,7,'…')) ?></div>
      <?php endforeach; ?>
    </div>
  </section>
</div>
  </main>
</div>

</body>
</html>
