<?php
require __DIR__ . '/config.php';
ensure_session();

$error = '';
$next = isset($_GET['next']) ? (string)$_GET['next'] : page_url('index.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = (string)($_POST['password'] ?? '');
    $next = (string)($_POST['next'] ?? page_url('index.php'));
    if ($username !== '' && $password !== '') {
        if (attempt_login($username, $password)) {
            redirect($next ?: 'admin.php');
        } else {
            $error = 'Invalid username or password';
        }
    } else {
        $error = 'Please enter username and password';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login - ALGOCOFFEE</title>
  <link rel="stylesheet" href="<?= asset_url('style.css') ?>">
  <style>
    .login{max-width:380px;margin:60px auto;background:var(--card);padding:18px;border-radius:12px;border:1px solid #25252c}
    .login h2{margin-top:0}
    .field{display:flex;flex-direction:column;gap:6px;margin-bottom:10px}
    .field input{padding:10px;border-radius:8px;border:1px solid #2b2c35;background:#111219;color:#f1f1f2}
    .err{color:#ff9b9b;margin-bottom:8px}
  </style>
  <script defer src="<?= asset_url('app.js') ?>"></script>
  </head>
<body>
  <div class="auth-wrap">
    <div class="auth-center">
      <div class="auth-card">
        <div class="auth-brand">
          <img src="<?= asset_url('img/logo.png') ?>" alt="Logo" onerror="this.style.display='none'">
          <h1>Masuk Admin</h1>
          <div class="muted" style="font-size:12px">ALGOCOFFEE • Sistem Kasir</div>
        </div>
        <?php if ($error): ?><div class="auth-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <form method="post" class="auth-fields" autocomplete="off">
          <input type="hidden" name="next" value="<?= htmlspecialchars($next) ?>">
          <div class="auth-field">
            <label for="username">Username</label>
            <input id="username" type="text" name="username" required autofocus placeholder="admin">
          </div>
          <div class="auth-field">
            <label for="password">Password</label>
            <input id="password" type="password" name="password" required placeholder="••••••">
          </div>
          <div class="auth-actions">
            <button class="primary" type="submit">Login</button>
          </div>
        </form>
        <div class="sep"></div>
        <div class="auth-footer">&copy; <?= date('Y') ?> ALGOCOFFEE • Akses terbatas</div>
      </div>
    </div>
  </div>
</body>
</html>
