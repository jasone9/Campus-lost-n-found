<?php
require_once __DIR__ . '/../includes/auth.php';
require_staff();
$item_id = null;
if (($_GET['item'] ?? '') !== '') {
    try {
        $item_id = positive_id($_GET['item']);
    } catch (InvalidArgumentException $ex) {
        $item_id = null;
    }
}
// ItemHistory is filled only by the Phase 4 triggers on Item; the app never writes to it.
// Columns are read from the result so this page keeps working if the table changes.
if ($item_id !== null) {
    $stmt = db()->prepare('SELECT * FROM ItemHistory WHERE ItemID = ? ORDER BY 1 DESC');
    $stmt->execute([$item_id]);
} else {
    $stmt = db()->query('SELECT * FROM ItemHistory ORDER BY 1 DESC LIMIT 200');
}
$rows = $stmt->fetchAll();
$columns = $rows ? array_keys($rows[0]) : [];
$page_title = 'Item history';
require __DIR__ . '/../includes/header.php';
?>
<h1>Item history</h1>
<p>An audit trail written automatically by database triggers whenever an item is added, changed or deleted.</p>
<form method="get" class="filters">
    <label>Item ID <input name="item" type="number" min="1" value="<?= e($item_id ?? '') ?>"></label>
    <button type="submit">Filter</button>
    <a href="<?= e(url('staff/history.php')) ?>">Show all</a>
</form>
<?php if ($rows): ?>
<p><?= count($rows) ?> entries<?= $item_id === null ? ' (newest 200)' : '' ?></p>
<div class="table-scroll"><table>
<thead><tr><?php foreach ($columns as $column): ?><th><?= e($column) ?></th><?php endforeach; ?></tr></thead>
<tbody>
<?php foreach ($rows as $row): ?>
<tr><?php foreach ($columns as $column): ?><td><?= e($row[$column] ?? '—') ?></td><?php endforeach; ?></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><p>No history entries found.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
