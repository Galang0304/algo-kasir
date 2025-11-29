<?php
require __DIR__ . '/config.php';

$ok = true; $errors = [];

try {
    $pdo = db();
} catch (Throwable $e) {
    $ok = false;
    $errors[] = 'DB connect failed: ' . $e->getMessage();
}

$tables = ['categories','products','orders','order_items','users'];
$exists = [];
$counts = [];
if ($ok) {
    foreach ($tables as $t) {
        try {
            $pdo->query("SELECT 1 FROM `$t` LIMIT 1");
            $exists[$t] = true;
            $counts[$t] = (int)($pdo->query("SELECT COUNT(*) AS c FROM `$t`")->fetch()['c'] ?? 0);
        } catch (Throwable $e) {
            $exists[$t] = false;
            $counts[$t] = 0;
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Status - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <style>.ok{color:#06d6a0}.bad{color:#ff9b9b}.kv{display:flex;justify-content:space-between;border-bottom:1px solid #2b2c35;padding:6px 0}</style>
</head>
<body>
<header>
  <div class="brand">Status - <span>ALGOCOFFEE</span></div>
  <nav><a href="<?= page_url('index.php') ?>">Back</a></nav>
</header>

<div class="wrap" style="grid-template-columns:1fr">
  <section class="card">
    <h3>Diagnostics</h3>
    <?php if (!$ok): ?>
      <div class="bad">Database connection failed.</div>
      <pre class="muted"><?= htmlspecialchars(implode("\n", $errors)) ?></pre>
      <p>Ensure database <code>kasir_db</code> exists and credentials in <code>config.php</code> are correct. Then import <code>schema.sql</code>.</p>
    <?php else: ?>
      <div class="ok">Database connected.</div>
      <div class="row" style="gap:20px;flex-wrap:wrap;margin-top:10px">
        <?php foreach ($tables as $t): ?>
          <div class="card" style="min-width:220px">
            <div class="kv"><strong>Table</strong><span><?= htmlspecialchars($t) ?></span></div>
            <div class="kv"><strong>Status</strong><span class="<?= $exists[$t]?'ok':'bad' ?>"><?= $exists[$t]?'OK':'Missing' ?></span></div>
            <div class="kv"><strong>Rows</strong><span><?= (int)$counts[$t] ?></span></div>
          </div>
        <?php endforeach; ?>
      </div>
      <div class="right" style="margin-top:10px">
        <a class="chip" href="<?= page_url('init_db.php') ?>">Seed Data</a>
      </div>
    <?php endif; ?>
  </section>
</div>

</body>
</html>
