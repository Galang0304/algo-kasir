<?php
require __DIR__ . '/config.php';
require_login();
$pdo = db();

// Handle add/delete category
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name = trim($_POST['name'] ?? '');
  if ($name !== '') {
    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
    $stmt->execute([$name]);
  }
  redirect('categories.php');
}
if (($_GET['action'] ?? '') === 'delete' && isset($_GET['id'])) {
  $id = (int)$_GET['id'];
  if ($id > 0) { $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]); }
  redirect('categories.php');
}

$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kategori - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <script defer src="<?= asset_url('app.js') ?>"></script>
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
      <a class="active" href="<?= page_url('categories.php') ?>">Kategori</a>
      <span class="muted" style="padding:10px 12px;display:block">User: <strong><?= htmlspecialchars((current_user()['username'] ?? '')) ?></strong></span>
      <a href="<?= page_url('logout.php') ?>" data-confirm="Logout now?">Logout</a>
    </nav>
  </aside>
  <main class="content">
    <div class="topbar">
      <div class="row" style="gap:8px">
        <button id="toggleSidebar" class="toggle">☰ Menu</button>
        <button id="collapseSidebar" type="button" class="collapse-btn">◀ Sidebar</button>
      </div>
      <div class="muted">Kasir • Kategori</div>
    </div>
    <section class="card" style="max-width:640px;margin-bottom:16px">
      <h3>Tambah Kategori</h3>
      <form method="post" class="row" style="gap:8px;flex-wrap:wrap">
        <input type="text" name="name" placeholder="Nama kategori" required style="flex:1;padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
        <button class="primary" type="submit">Tambah</button>
      </form>
    </section>
    <section class="card" style="max-width:640px">
      <h4>Daftar Kategori</h4>
      <ul style="list-style:none;padding:0;margin:0;display:flex;flex-direction:column;gap:6px">
        <?php foreach ($cats as $c): ?>
          <li class="row" style="justify-content:space-between;border:1px solid #2b2c35;padding:8px 10px;border-radius:8px">
            <span><?= htmlspecialchars($c['name']) ?></span>
            <a class="chip" data-confirm="Hapus kategori? Produk akan ikut terhapus." href="?action=delete&id=<?= $c['id'] ?>">Hapus</a>
          </li>
        <?php endforeach; ?>
        <?php if (!$cats): ?>
          <li class="muted">Belum ada kategori.</li>
        <?php endif; ?>
      </ul>
    </section>
  </main>
</div>
</body>
</html>