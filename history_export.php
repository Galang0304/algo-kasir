<?php
require __DIR__ . '/config.php';
require_login();

$pdo = db();

$normalize = function($s) {
  $s = trim((string)$s);
  if ($s === '') return '';
  if (strpos($s, '/') !== false) {
    $dt = DateTime::createFromFormat('d/m/Y', $s);
    if ($dt) return $dt->format('Y-m-d');
  }
  return $s;
};

$from = isset($_GET['from']) ? $normalize($_GET['from']) : '';
$to = isset($_GET['to']) ? $normalize($_GET['to']) : '';
$all = (!$from && !$to) || isset($_GET['all']);

$params = [];
$where = '1=1';
if ($from) { $where .= ' AND DATE(o.created_at) >= ?'; $params[] = $from; }
if ($to) { $where .= ' AND DATE(o.created_at) <= ?'; $params[] = $to; }

$sql = "SELECT o.id, o.total, o.created_at, COUNT(oi.id) AS items
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        WHERE $where
        GROUP BY o.id
        ORDER BY o.created_at DESC, o.id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$label = $all ? 'all' : trim(($from ?: 'start') . '_to_' . ($to ?: 'end'));
$filename = 'sales_' . $label . '.csv';
$delimiter = (isset($_GET['delim']) && $_GET['delim'] === 'comma') ? ',' : ';';
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
// UTF-8 BOM for Excel
echo "\xEF\xBB\xBF";

$out = fopen('php://output', 'w');
fputcsv($out, ['Order ID', 'Date Time', 'Items', 'Total (Rp)'], $delimiter);
foreach ($rows as $r) {
  fputcsv($out, [
    '#' . $r['id'],
    $r['created_at'],
    (int)$r['items'],
    (int)$r['total'],
  ], $delimiter);
}
fclose($out);
exit;
?>
