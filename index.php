<?php
require __DIR__ . '/config.php';
require_login();
ensure_session();

$pdo = db();

// Detect if products.image column exists (for backwards compatibility)
$hasImageCol = false;
try {
  $col = $pdo->query("SHOW COLUMNS FROM products LIKE 'image'")->fetch();
  $hasImageCol = (bool)$col;
} catch (Throwable $e) {
  $hasImageCol = false;
}

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $cart = get_cart();

    if ($action === 'add') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(1, (int)($_POST['qty'] ?? 1));
        if ($pid > 0) {
            $cart[$pid] = ($cart[$pid] ?? 0) + $qty;
            save_cart($cart);
        }
        redirect('index.php');
    }
    if ($action === 'update') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $qty = max(0, (int)($_POST['qty'] ?? 0));
        if ($pid > 0) {
            if ($qty <= 0) {
                unset($cart[$pid]);
            } else {
                $cart[$pid] = $qty;
            }
            save_cart($cart);
        }
        redirect('index.php');
    }
    if ($action === 'remove') {
        $pid = (int)($_POST['product_id'] ?? 0);
        if ($pid > 0 && isset($cart[$pid])) { unset($cart[$pid]); save_cart($cart); }
        redirect('index.php');
    }
    if ($action === 'clear') {
        clear_cart();
        redirect('index.php');
    }
}

// Fetch categories
$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$catFilter = (int)($_GET['cat'] ?? 0);

// Fetch products (optionally filtered)
if ($catFilter > 0) {
    $sql = $hasImageCol
      ? 'SELECT p.id, p.name, p.price, p.is_hot, p.image, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 AND p.category_id = ? ORDER BY p.name'
      : 'SELECT p.id, p.name, p.price, p.is_hot, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 AND p.category_id = ? ORDER BY p.name';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$catFilter]);
    $products = $stmt->fetchAll();
} else {
    $sql = $hasImageCol
      ? 'SELECT p.id, p.name, p.price, p.is_hot, p.image, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 ORDER BY c.name, p.name'
      : 'SELECT p.id, p.name, p.price, p.is_hot, c.name AS category FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 ORDER BY c.name, p.name';
    $products = $pdo->query($sql)->fetchAll();
}

// Build cart details
$cart = get_cart();
$cartDetails = [];
$total = 0;
if ($cart) {
    $in = implode(',', array_map('intval', array_keys($cart)));
    $rows = $pdo->query("SELECT id, name, price FROM products WHERE id IN ($in)");
    $proMap = [];
    foreach ($rows as $r) { $proMap[$r['id']] = $r; }
    foreach ($cart as $pid => $qty) {
        if (!isset($proMap[$pid])) continue;
        $name = $proMap[$pid]['name'];
        $price = (int)$proMap[$pid]['price'];
        $sub = $price * (int)$qty;
        $total += $sub;
        $cartDetails[] = ['id'=>$pid, 'name'=>$name, 'qty'=>$qty, 'price'=>$price, 'sub'=>$sub];
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Kasir - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <script defer src="<?= asset_url('app.js') ?>"></script>
  <style> .logo{font-weight:900} .pill{font-size:12px;padding:2px 6px;border-radius:6px;border:1px solid #2b2c35;color:#c3c3c9}</style>
  </head>
<body>
<div class="layout">
  <aside class="sidebar">
    <div class="brand"><img src="<?= asset_url('img/logo.png') ?>" alt="Logo" onerror="this.style.display='none'"></div>
    <nav class="nav">
      <a class="active" href="<?= page_url('index.php') ?>">POS</a>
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
    <div class="muted">Kasir • POS</div>
  </div>
<div class="wrap">
  <section class="card">
    <div class="row" style="justify-content:space-between">
      <div><strong>Products</strong></div>
      <div class="categories">
        <a class="chip <?= $catFilter===0?'active':'' ?>" href="index.php">All</a>
        <?php foreach ($cats as $c): ?>
          <a class="chip <?= $catFilter===$c['id']?'active':'' ?>" href="?cat=<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <?php if (empty($products)): ?>
      <div class="card" style="border-style:dashed;border-color:#2b2c35">
        <div class="row" style="justify-content:space-between">
          <div>
            <strong>No products found.</strong>
            <div class="muted">Import `schema.sql` then visit <code><?= page_url('init_db.php') ?></code> to seed sample data.</div>
          </div>
          <div class="right">
            <a class="chip" href="<?= page_url('init_db.php') ?>">Seed Data</a>
            <a class="chip" href="<?= page_url('status.php') ?>">Check Status</a>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="grid">
        <?php foreach ($products as $p): ?>
        <div class="product">
          <?php if ($hasImageCol && isset($p['image']) && !empty($p['image'])): ?>
            <img class="product-img" src="<?= asset_url('uploads/' . htmlspecialchars($p['image'])) ?>" alt="<?= htmlspecialchars($p['name']) ?>" onerror="this.style.display='none'">
          <?php endif; ?>
          <div class="name"><?= htmlspecialchars($p['name']) ?>
            <?php if ((int)$p['is_hot']===1): ?><span class="pill">HOT</span><?php endif; ?>
          </div>
          <div class="price"><?= rupiah($p['price']) ?></div>
          <form method="post">
            <input type="hidden" name="action" value="add">
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <input type="number" name="qty" value="1" min="1">
            <button class="primary" type="submit">Add</button>
          </form>
        </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <aside class="card cart">
    <div class="row" style="justify-content:space-between">
      <strong>Cart</strong>
      <form method="post" class="right">
        <input type="hidden" name="action" value="clear">
        <button class="danger" type="submit" data-confirm="Clear cart?">Clear</button>
      </form>
    </div>

    <?php if (!$cartDetails): ?>
      <div class="muted">Empty cart</div>
    <?php else: ?>
      <div class="table-scroll">
      <table class="table cart-table">
        <thead>
          <tr><th>Item</th><th>Qty</th><th>Price</th><th>Sub</th><th></th></tr>
        </thead>
        <tbody>
          <?php foreach ($cartDetails as $it): ?>
            <tr>
              <td><?= htmlspecialchars($it['name']) ?></td>
              <td>
                <form method="post" class="row">
                  <input type="hidden" name="action" value="update">
                  <input type="hidden" name="product_id" value="<?= $it['id'] ?>">
                  <input type="number" name="qty" value="<?= (int)$it['qty'] ?>" min="0">
                  <button type="submit">Update</button>
                </form>
              </td>
              <td class="num"><?= rupiah($it['price']) ?></td>
              <td class="num"><?= rupiah($it['sub']) ?></td>
              <td>
                <form method="post">
                  <input type="hidden" name="action" value="remove">
                  <input type="hidden" name="product_id" value="<?= $it['id'] ?>">
                  <button class="danger" data-confirm="Remove this item?">Remove</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      </div>
      <div class="cart-summary">
        <div class="muted">Ringkasan</div>
        <div class="tot" id="orderTotal" data-total="<?= (int)$total ?>">Total: <?= rupiah($total) ?></div>
      </div>
      <?php if (($_GET['err'] ?? '') === 'cash_required'): ?>
        <div style="color:#ff6b6b;margin:6px 0">Masukkan nominal uang bayar (cash) terlebih dahulu.</div>
      <?php endif; ?>
      <form method="post" action="order.php" class="row checkout-row">
        <div>
          <label class="muted">Cash</label>
          <div class="input-group">
            <span class="prefix">Rp</span>
            <input id="cashInput" type="number" name="cash" min="0" step="100" placeholder="0" required inputmode="numeric">
          </div>
          <div class="muted" style="margin-top:4px">Kembalian: <span id="changeOut">Rp 0</span></div>
        </div>
        <div class="right">
          <button class="primary" id="checkoutBtn" type="submit" disabled>Checkout</button>
        </div>
      </form>
    <?php endif; ?>
  </aside>
</div>
  </main>
</div>

</body>
</html>
