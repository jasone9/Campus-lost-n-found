<?php
require_once __DIR__ . '/../includes/auth.php';
$user = require_regular();
$stmt = db()->prepare('SELECT ItemID, Description, Category, Color, Status, DateReported
                       FROM Item WHERE ReportedBy = ? ORDER BY DateReported DESC, ItemID DESC');
$stmt->execute([$user['UserID']]);
$items = $stmt->fetchAll();
$page_title = 'My reports';
require __DIR__ . '/../includes/header.php';
?>
<h1>My reports</h1>
<p>Manage the lost items you have reported. Only reports still marked lost can be edited or deleted.</p>
<p><a class="button" href="<?= e(url('user/report.php')) ?>">Report another item</a></p>
<div class="table-scroll"><table>
<thead><tr><th>Item</th><th>Category</th><th>Color</th><th>Date</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
    <td><?= e($item['Description']) ?></td>
    <td><?= e($item['Category']) ?></td>
    <td><?= e($item['Color']) ?></td>
    <td><?= e($item['DateReported']) ?></td>
    <td><?= e($item['Status']) ?></td>
    <td>
        <?php if ($item['Status'] === 'lost'): ?>
        <a href="<?= e(url('user/edit_item.php?id=' . $item['ItemID'])) ?>">Edit</a>
        <form method="post" action="<?= e(url('user/delete_item.php')) ?>" class="inline-form" data-confirm="Delete this lost report?">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($item['ItemID']) ?>">
            <button class="danger" type="submit">Delete</button>
        </form>
        <?php else: ?>—<?php endif; ?>
    </td>
</tr>
<?php endforeach; ?>
</tbody></table></div>
<?php if (!$items): ?><p>You have not reported any items.</p><?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
