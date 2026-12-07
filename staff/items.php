<?php
require_once __DIR__ . '/../includes/auth.php';
require_staff();
$statuses = ['lost', 'found', 'claimed', 'returned'];
$status = in_array($_GET['status'] ?? '', $statuses, true) ? $_GET['status'] : '';
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$q = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 255) : '';
$categories = db()->query('SELECT DISTINCT Category FROM item_details_view ORDER BY Category')->fetchAll(PDO::FETCH_COLUMN);

$sql = 'SELECT * FROM item_details_view WHERE 1=1';
$params = [];
if ($status !== '') {
    $sql .= ' AND Status = ?';
    $params[] = $status;
}
if ($category !== '') {
    $sql .= ' AND Category = ?';
    $params[] = $category;
}
if ($q !== '') {
    $sql .= ' AND (Description LIKE ? OR ReportedByName LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY DateReported DESC, ItemID DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$page_title = 'Items';
require __DIR__ . '/../includes/header.php';
?>
<h1>Items</h1>
<p>Every lost report and found item. Only items without claims can be deleted.</p>
<p><a class="button" href="<?= e(url('staff/add_item.php')) ?>">Log a found item</a></p>
<form method="get" class="filters">
    <label>Search <input name="q" value="<?= e($q) ?>" maxlength="255" placeholder="Description or reporter"></label>
    <label>Status <select name="status">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $value): ?>
        <option value="<?= e($value) ?>" <?= $status === $value ? 'selected' : '' ?>><?= e(ucfirst($value)) ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Category <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $value): ?>
        <option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($value) ?></option>
        <?php endforeach; ?>
    </select></label>
    <button type="submit">Filter</button>
    <a href="<?= e(url('staff/items.php')) ?>">Clear</a>
</form>
<p><?= count($items) ?> items</p>
<div class="table-scroll"><table>
<thead><tr><th>ID</th><th>Item</th><th>Category</th><th>Color</th><th>Status</th><th>Reported</th><th>Reported by</th><th>Location</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
    <td><?= e($item['ItemID']) ?></td>
    <td><?= e($item['Description']) ?></td>
    <td><?= e($item['Category']) ?></td>
    <td><?= e($item['Color']) ?></td>
    <td><span class="status status-<?= e($item['Status']) ?>"><?= e($item['Status']) ?></span></td>
    <td><?= e($item['DateReported']) ?></td>
    <td><?= e($item['ReportedByName']) ?><br><small><?= e($item['ReporterEmail']) ?></small></td>
    <td><?= $item['Building'] !== null ? e($item['Building'] . ', ' . $item['RoomOrArea']) : '—' ?></td>
    <td>
        <a href="<?= e(url('staff/edit_item.php?id=' . $item['ItemID'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('staff/delete_item.php')) ?>" class="inline-form" data-confirm="Delete this item? This cannot be undone.">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($item['ItemID']) ?>">
            <button class="danger" type="submit">Delete</button>
        </form>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$items): ?><p>No matching items.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
