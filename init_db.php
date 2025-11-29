<?php
require __DIR__ . '/config.php';

// Seed default categories and products
try {
    $pdo = db();

    // Ensure tables exist by attempting a simple select; if not, instructions in README to import schema.sql
    $pdo->query('SELECT 1 FROM categories LIMIT 1');
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h3>Database not initialized.</h3>';
    echo '<p>Please import <code>schema.sql</code> into MySQL first (see README).</p>';
    exit;
}

// Insert categories if not exist
$categories = [
    'Coffee', 'Non Coffee', 'Snack'
];

$exists = $pdo->query("SELECT COUNT(*) AS c FROM categories")->fetch()['c'] ?? 0;
if ((int)$exists === 0) {
    $stmt = $pdo->prepare('INSERT INTO categories (name) VALUES (?)');
    foreach ($categories as $c) { $stmt->execute([$c]); }
}

// Map category names to IDs
$catMap = [];
foreach ($pdo->query('SELECT id, name FROM categories') as $row) {
    $catMap[$row['name']] = (int)$row['id'];
}

// Insert products if table is empty
$exists = $pdo->query("SELECT COUNT(*) AS c FROM products")->fetch()['c'] ?? 0;
if ((int)$exists === 0) {
    $products = [
        // Non Coffee
        ['Non Coffee', 'Tea', 5000, 0],
        ['Non Coffee', 'Milk Tea', 10000, 1],
        ['Non Coffee', 'Vanilla', 15000, 0],
        ['Non Coffee', 'Red Velvet', 15000, 1],
        // Coffee
        ['Coffee', 'Coffee Milk', 12000, 1],
        ['Coffee', 'Cappuccino', 13000, 0],
        ['Coffee', 'Palm Sugar Milk Coffee', 18000, 1],
        // Snack
        ['Snack', 'French Fries', 13000, 1],
        ['Snack', 'Sausage', 13000, 0],
        ['Snack', 'Nuggets', 13000, 1],
        ['Snack', 'Mix Platter', 25000, 1],
    ];

    $stmt = $pdo->prepare('INSERT INTO products (category_id, name, price, is_hot) VALUES (?, ?, ?, ?)');
    foreach ($products as $p) {
        [$catName, $name, $price, $isHot] = $p;
        if (!isset($catMap[$catName])) continue;
        $stmt->execute([$catMap[$catName], $name, $price, $isHot]);
    }
}

// Ensure users table exists (in case schema wasn't imported fully)
try {
    $pdo->query('SELECT 1 FROM users LIMIT 1');
} catch (Throwable $e) {
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (\n  id INT AUTO_INCREMENT PRIMARY KEY,\n  username VARCHAR(50) NOT NULL UNIQUE,\n  password_hash VARCHAR(255) NOT NULL,\n  role VARCHAR(20) NOT NULL DEFAULT 'admin',\n  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n) ENGINE=InnoDB");
}

// Seed default admin if none
$userCount = 0;
try {
    $userCount = (int)($pdo->query('SELECT COUNT(*) AS c FROM users')->fetch()['c'] ?? 0);
} catch (Throwable $e) {
    $userCount = 0;
}
if ($userCount === 0) {
    $hash = password_hash('admin123', PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)');
    $stmt->execute(['admin', $hash, 'admin']);
}

echo '<h3>Initialization complete.</h3>';
echo '<p><a href="'.page_url('index.php').'">Go to POS</a> | <a href="'.page_url('admin.php').'">Go to Admin</a></p>';

?>
