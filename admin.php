<?php
require __DIR__ . '/config.php';
require_login();
$pdo = db();

// Ensure new columns exist (simple migrations)
try {
  $col = $pdo->query("SHOW COLUMNS FROM products LIKE 'image'")->fetch();
  if (!$col) { $pdo->exec("ALTER TABLE products ADD COLUMN image VARCHAR(255) NULL AFTER is_hot"); }
  $col2 = $pdo->query("SHOW COLUMNS FROM products LIKE 'stock'")->fetch();
  if (!$col2) { $pdo->exec("ALTER TABLE products ADD COLUMN stock INT NOT NULL DEFAULT 0 AFTER image"); }
  $col3 = $pdo->query("SHOW COLUMNS FROM products LIKE 'cost'")->fetch();
  if (!$col3) { $pdo->exec("ALTER TABLE products ADD COLUMN cost INT NOT NULL DEFAULT 0 AFTER stock"); }
  $col4 = $pdo->query("SHOW COLUMNS FROM products LIKE 'is_active'")->fetch();
  if (!$col4) { $pdo->exec("ALTER TABLE products ADD COLUMN is_active TINYINT NOT NULL DEFAULT 1 AFTER cost"); }
} catch (Throwable $e) {
  // ignore if cannot migrate automatically
}

// Ensure uploads directory exists
$uploadDir = __DIR__ . '/assets/uploads';
if (!is_dir($uploadDir)) { @mkdir($uploadDir, 0777, true); }

// Actions: add category, add/update product, stock adjust, delete category/product
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    if ($type === 'cat.add') {
        $name = trim($_POST['name'] ?? '');
        if ($name !== '') {
            $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
            $stmt->execute([$name]);
        }
        redirect('admin.php');
    }
    if ($type === 'prod.add') {
        $name = trim($_POST['name'] ?? '');
        $price = (int)($_POST['price'] ?? 0);
      $cost = (int)($_POST['cost'] ?? 0);
      $stock = (int)($_POST['stock'] ?? 0);
        $cat = (int)($_POST['category_id'] ?? 0);
        $isHot = isset($_POST['is_hot']) ? 1 : 0;
      // Handle optional image upload
      $imageFile = null;
      if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
        $tmp = $_FILES['image']['tmp_name'];
        $finfo = @finfo_open(FILEINFO_MIME_TYPE);
        $mime = $finfo ? finfo_file($finfo, $tmp) : null;
        if ($finfo) { finfo_close($finfo); }
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (isset($allowed[$mime])) {
          $ext = $allowed[$mime];
          $basename = 'p_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
          $dest = $uploadDir . '/' . $basename;
          if (@move_uploaded_file($tmp, $dest)) {
            $imageFile = $basename;
          }
        }
      }
      if ($name !== '' && $price > 0 && $cat > 0) {
        try {
          $stmt = $pdo->prepare('INSERT INTO products (category_id, name, price, cost, stock, is_hot, image) VALUES (?, ?, ?, ?, ?, ?, ?)');
          $stmt->execute([$cat, $name, $price, $cost, $stock, $isHot, $imageFile]);
          set_flash('success', 'Produk berhasil ditambahkan');
        } catch (Throwable $e) {
          set_flash('error', 'Gagal menambah produk: ' . $e->getMessage());
        }
      } else {
        set_flash('error', 'Form tidak valid. Pastikan nama, kategori, dan harga diisi.');
      }
      redirect('admin.php');
    }
    if ($type === 'prod.edit') {
      $id = (int)($_POST['id'] ?? 0);
      $name = trim($_POST['name'] ?? '');
      $price = (int)($_POST['price'] ?? 0);
      $cost = (int)($_POST['cost'] ?? 0);
      $stock = (int)($_POST['stock'] ?? 0);
      $cat = (int)($_POST['category_id'] ?? 0);
      $isHot = isset($_POST['is_hot']) ? 1 : 0;
      if ($id > 0 && $name !== '' && $price >= 0 && $cat > 0) {
        $imageSql = '';
        $params = [$cat, $name, $price, $cost, $stock, $isHot, $id];
        if (!empty($_FILES['image']['name']) && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
          $tmp = $_FILES['image']['tmp_name'];
          $finfo = @finfo_open(FILEINFO_MIME_TYPE);
          $mime = $finfo ? finfo_file($finfo, $tmp) : null;
          if ($finfo) { finfo_close($finfo); }
          $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
          if (isset($allowed[$mime])) {
            $ext = $allowed[$mime];
            $basename = 'p_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            $dest = $uploadDir . '/' . $basename;
            if (@move_uploaded_file($tmp, $dest)) {
              $imageSql = ', image = ?';
              $params = [$cat, $name, $price, $cost, $stock, $isHot, $basename, $id];
            }
          }
        }
        try {
          $sql = 'UPDATE products SET category_id=?, name=?, price=?, cost=?, stock=?, is_hot=?' . $imageSql . ' WHERE id=?';
          $stmt = $pdo->prepare($sql);
          $stmt->execute($params);
          set_flash('success', 'Produk berhasil diperbarui');
        } catch (Throwable $e) {
          set_flash('error', 'Gagal memperbarui produk: ' . $e->getMessage());
        }
      } else {
        set_flash('error', 'Form tidak valid untuk edit produk.');
      }
      redirect('admin.php');
    }
    if ($type === 'prod.stock') {
      $id = (int)($_POST['id'] ?? 0);
      $amount = max(1, (int)($_POST['amount'] ?? 1));
      if ($id > 0 && $amount > 0) {
        try {
          $pdo->prepare('UPDATE products SET stock = stock + ? WHERE id = ?')->execute([$amount, $id]);
          set_flash('success', 'Stok berhasil ditambah');
        } catch (Throwable $e) {
          set_flash('error', 'Gagal menambah stok: ' . $e->getMessage());
        }
      } else {
        set_flash('error', 'Permintaan tambah stok tidak valid.');
      }
      redirect('admin.php');
    }
}

if (($_GET['action'] ?? '') === 'delete' && isset($_GET['what'], $_GET['id'])) {
    $what = $_GET['what'];
    $id = (int)$_GET['id'];
    try {
      if ($what === 'cat') {
        $pdo->prepare('DELETE FROM categories WHERE id=?')->execute([$id]);
        set_flash('success', 'Kategori berhasil dihapus');
      } elseif ($what === 'prod') {
        $ref = $pdo->prepare('SELECT COUNT(*) FROM order_items WHERE product_id=?');
        $ref->execute([$id]);
        $cnt = (int)$ref->fetchColumn();
        if ($cnt > 0) {
          $pdo->prepare('UPDATE products SET is_active=0 WHERE id=?')->execute([$id]);
          set_flash('success', 'Produk diarsipkan (ada ' . $cnt . ' transaksi, tidak dihapus).');
        } else {
          $pdo->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
          set_flash('success', 'Produk berhasil dihapus');
        }
      }
    } catch (Throwable $e) {
      if (strpos($e->getMessage(), 'Integrity constraint violation') !== false) {
        set_flash('error', 'Tidak bisa hapus: produk sudah dipakai di transaksi.');
      } else {
        set_flash('error', 'Gagal menghapus: ' . $e->getMessage());
      }
    }
    redirect('admin.php');
}

$cats = $pdo->query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
$prods = $pdo->query('SELECT p.id, p.name, p.price, p.cost, p.stock, p.is_hot, p.image, p.is_active, c.name AS category, p.category_id FROM products p JOIN categories c ON c.id=p.category_id WHERE p.is_active=1 ORDER BY c.name, p.name')->fetchAll();
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin - ALGOCOFFEE</title>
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
      <a class="active" href="<?= page_url('admin.php') ?>">Admin</a>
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
    <div class="muted">Kasir • Admin</div>
  </div>
  <?php if ($flash = get_flash()): ?>
    <div class="card" style="margin:10px 0;border-left:4px solid <?= $flash['type']==='success'?'#06d6a0':'#ff6b6b' ?>">
      <div style="padding:8px 10px;"><?= htmlspecialchars($flash['message']) ?></div>
    </div>
  <?php endif; ?>
<div class="row" style="justify-content:space-between;margin-bottom:12px">
  <h2 style="margin:0">Produk</h2>
  <div class="row" style="gap:8px">
    <button id="btnAddProduct" class="primary" type="button">Tambah Produk</button>
    <a class="chip" href="<?= page_url('categories.php') ?>">Kelola Kategori</a>
  </div>
</div>
<div class="cards">
  <?php foreach ($prods as $p): ?>
    <div class="prod-card" 
      data-id="<?= $p['id'] ?>"
      data-category_id="<?= $p['category_id'] ?>"
      data-name="<?= htmlspecialchars($p['name']) ?>"
      data-price="<?= (int)$p['price'] ?>"
      data-cost="<?= (int)$p['cost'] ?>"
      data-stock="<?= (int)$p['stock'] ?>"
      data-hot="<?= (int)$p['is_hot'] ?>"
      data-image="<?= htmlspecialchars($p['image'] ?? '') ?>">
      <div class="thumb"><?php if (!empty($p['image'])): ?><img src="<?= asset_url('uploads/' . htmlspecialchars($p['image'])) ?>" alt=""><?php else: ?><div class="muted" style="font-size:12px;padding:20px;text-align:center;border:1px dashed #2b2c35;border-radius:8px">No Image</div><?php endif; ?></div>
      <div class="title"><?= htmlspecialchars($p['name']) ?> <?= (int)$p['is_hot']===1?'<span class="pill">HOT</span>':'' ?></div>
      <div class="meta muted">Kategori: <?= htmlspecialchars($p['category']) ?></div>
      <div class="meta">Harga Jual: <strong><?= rupiah($p['price']) ?></strong></div>
      <div class="meta">Harga Beli: <strong><?= rupiah($p['cost']) ?></strong></div>
      <div class="meta">Stok: <strong><?= (int)$p['stock'] ?></strong></div>
      <div class="actions row" style="justify-content:space-between">
        <button type="button" class="chip btnEditProduct">Edit</button>
        <form method="post" class="row" style="gap:6px">
          <input type="hidden" name="type" value="prod.stock">
          <input type="hidden" name="id" value="<?= $p['id'] ?>">
          <input type="number" name="amount" value="1" min="1" style="width:70px;padding:6px 8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
          <button type="submit">+ Stok</button>
        </form>
        <a class="chip" data-confirm="Delete product?" href="?action=delete&what=prod&id=<?= $p['id'] ?>">Delete</a>
      </div>
    </div>
  <?php endforeach; ?>
</div>

<!-- Product Modal -->
<div id="modalOverlay" class="modal-overlay" hidden>
  <div class="modal">
    <form id="productForm" method="post" enctype="multipart/form-data" style="display:flex;flex-direction:column;gap:10px">
      <input type="hidden" name="type" value="prod.add" id="formType">
      <input type="hidden" name="id" id="prodId">
      <div class="row" style="gap:10px;flex-wrap:wrap">
        <select name="category_id" id="prodCategory" required style="padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2;min-width:160px">
          <option value="">Kategori</option>
          <?php foreach ($cats as $c): ?>
            <option value="<?= $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="name" id="prodName" placeholder="Nama Produk" required style="flex:1;min-width:180px;padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
        <input type="number" name="price" id="prodPrice" placeholder="Harga Jual (Rp)" min="0" required style="width:160px;padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
        <input type="number" name="cost" id="prodCost" placeholder="Harga Beli (Rp)" min="0" style="width:160px;padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
        <input type="number" name="stock" id="prodStock" placeholder="Stok" min="0" style="width:120px;padding:8px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
        <label class="row" style="gap:6px"><input type="checkbox" name="is_hot" id="prodHot"> HOT</label>
      </div>
      <div class="row" style="gap:10px;align-items:center;flex-wrap:wrap">
        <div id="imgPreview" style="width:70px;height:70px;border:1px solid #2b2c35;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:11px;color:#666;background:#101018">IMG</div>
        <input type="file" name="image" id="prodImage" accept="image/*" style="min-width:220px;padding:6px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2">
      </div>
      <div class="row" style="justify-content:space-between;gap:8px">
        <button type="submit" class="primary" id="submitProductBtn">Simpan</button>
        <button type="button" id="closeModalBtn">Tutup</button>
      </div>
    </form>
  </div>
</div>
  </main>
</div>

</body>
<script>
// Modal logic
document.addEventListener('DOMContentLoaded', () => {
  const overlay = document.getElementById('modalOverlay');
  const form = document.getElementById('productForm');
  const addBtn = document.getElementById('btnAddProduct');
  const closeBtn = document.getElementById('closeModalBtn');
  const imgInput = document.getElementById('prodImage');
  const imgPreview = document.getElementById('imgPreview');
  const formType = document.getElementById('formType');
  const prodId = document.getElementById('prodId');
  const prodCategory = document.getElementById('prodCategory');
  const prodName = document.getElementById('prodName');
  const prodPrice = document.getElementById('prodPrice');
  const prodCost = document.getElementById('prodCost');
  const prodStock = document.getElementById('prodStock');
  const prodHot = document.getElementById('prodHot');
  function openModal(mode='add', data=null){
    overlay.hidden = false;
    document.body.style.overflow='hidden';
    if(mode==='add'){
      formType.value='prod.add';
      prodId.value='';
      prodCategory.value='';
      prodName.value='';
      prodPrice.value='';
      prodCost.value='';
      prodStock.value='0';
      prodHot.checked=false;
      imgPreview.textContent='IMG';
      imgPreview.style.background='#101018';
    } else if (mode==='edit' && data){
      formType.value='prod.edit';
      prodId.value=data.id;
      prodCategory.value=data.category_id;
      prodName.value=data.name;
      prodPrice.value=data.price;
      prodCost.value=data.cost;
      prodStock.value=data.stock;
      prodHot.checked = data.hot==='1';
      if(data.image){
        imgPreview.innerHTML='<img src="<?= asset_url('uploads/') ?>'+data.image+'" style="width:100%;height:100%;object-fit:cover;border-radius:6px" />';
      } else {
        imgPreview.textContent='IMG';
      }
    }
  }
  function closeModal(){
    overlay.hidden = true;
    document.body.style.overflow='auto';
  }
  addBtn && addBtn.addEventListener('click', () => openModal('add'));
  closeBtn && closeBtn.addEventListener('click', closeModal);
  overlay && overlay.addEventListener('click', (e) => { if(e.target===overlay) closeModal(); });
  document.querySelectorAll('.btnEditProduct').forEach(btn => {
    btn.addEventListener('click', () => {
      const card = btn.closest('.prod-card');
      if(!card) return;
      const data = {
        id: card.getAttribute('data-id'),
        category_id: card.getAttribute('data-category_id'),
        name: card.getAttribute('data-name'),
        price: card.getAttribute('data-price'),
        cost: card.getAttribute('data-cost'),
        stock: card.getAttribute('data-stock'),
        hot: card.getAttribute('data-hot'),
        image: card.getAttribute('data-image')
      };
      openModal('edit', data);
    });
  });
  imgInput && imgInput.addEventListener('change', () => {
    const f = imgInput.files && imgInput.files[0];
    if(!f){ imgPreview.textContent='IMG'; return; }
    const reader = new FileReader();
    reader.onload = (ev) => {
      imgPreview.innerHTML='<img src="'+ev.target.result+'" style="width:100%;height:100%;object-fit:cover;border-radius:6px"/>';
    };
    reader.readAsDataURL(f);
  });

  // Loading state on submit
  const submitBtn = document.getElementById('submitProductBtn');
  form.addEventListener('submit', () => {
    if (submitBtn) {
      submitBtn.disabled = true;
      submitBtn.textContent = 'Menyimpan…';
    }
  });
});
</script>
</html>
