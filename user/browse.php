<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$category = is_string($_GET['category'] ?? null) ? $_GET['category'] : '';
$color = is_string($_GET['color'] ?? null) ? $_GET['color'] : '';
$q = is_string($_GET['q'] ?? null) ? substr(trim($_GET['q']), 0, 255) : '';
$categories = db()->query('SELECT DISTINCT Category FROM unclaimed_items_view ORDER BY Category')->fetchAll(PDO::FETCH_COLUMN);
$colors = db()->query('SELECT DISTINCT Color FROM unclaimed_items_view ORDER BY Color')->fetchAll(PDO::FETCH_COLUMN);
$sql = 'SELECT v.*, c.Status AS MyClaimStatus
        FROM unclaimed_items_view v
        LEFT JOIN Claim c ON c.ItemID = v.ItemID AND c.UserID = ?
        WHERE 1=1';
$params = [$user['UserID']];
if ($category !== '') {
    $sql .= ' AND v.Category = ?';
    $params[] = $category;
}
if ($color !== '') {
    $sql .= ' AND v.Color = ?';
    $params[] = $color;
}
if ($q !== '') {
    $sql .= ' AND v.Description LIKE ?';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY v.DateReported DESC, v.ItemID DESC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
$page_title = 'Found items';
require __DIR__ . '/../includes/header.php';
?>
<h1>Found items</h1>
<p>Search items that have been turned in at campus drop-off locations.</p>
<form method="get" class="filters">
    <label>Search <input name="q" value="<?= e($q) ?>" maxlength="255" placeholder="e.g. umbrella"></label>
    <label>Category <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $value): ?>
        <option value="<?= e($value) ?>" <?= $category === $value ? 'selected' : '' ?>><?= e($value) ?></option>
        <?php endforeach; ?>
    </select></label>
    <label>Color <select name="color">
        <option value="">All colors</option>
        <?php foreach ($colors as $value): ?>
        <option value="<?= e($value) ?>" <?= $color === $value ? 'selected' : '' ?>><?= e($value) ?></option>
        <?php endforeach; ?>
    </select></label>
    <button type="submit">Search</button>
    <a href="<?= e(url('user/browse.php')) ?>">Clear</a>
</form>
<p><?= count($items) ?> matching items</p>
<div class="card-grid">
<?php foreach ($items as $item): ?>
    <article class="tile">
        <p class="eyebrow"><?= e($item['Category']) ?> · found</p><h2><?= e($item['Description']) ?></h2>
        <p><?= e($item['Category']) ?> · <?= e($item['Color']) ?></p>
        <p><?= e($item['Building']) ?>, <?= e($item['RoomOrArea']) ?></p>
        <p>Reported <?= e($item['DateReported']) ?></p>
        <?php if ($item['MyClaimStatus'] !== null): ?>
            <p>My claim: <span class="status status-<?= e($item['MyClaimStatus']) ?>"><?= e($item['MyClaimStatus']) ?></span></p>
        <?php else: ?>
            <a class="button" href="<?= e(url('user/claim.php?id=' . $item['ItemID'])) ?>">Claim item</a>
        <?php endif; ?>
    </article>
<?php endforeach; ?>
</div>
<?php if (!$items): ?><p>No matching found items.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
