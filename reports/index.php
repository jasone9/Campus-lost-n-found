<?php
require_once __DIR__ . '/data.php';
$user = require_staff();

$error = '';
$report = null;
try {
    [$start, $end] = report_range($_GET);
    $report = report_data($start, $end);
} catch (InvalidArgumentException $ex) {
    $error = $ex->getMessage();
    $start = is_string($_GET['start'] ?? null) ? $_GET['start'] : '';
    $end = is_string($_GET['end'] ?? null) ? $_GET['end'] : '';
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    $error = 'Unable to build the report right now.';
    $start = $end = '';
}

$page_title = 'Reports';
require __DIR__ . '/../includes/header.php';
$today = date('Y-m-d');
?>
<p class="eyebrow">Staff reports</p>
<h1>Activity report</h1>
<p>Items and claims for a date range. Items are counted by the date they were reported, and claims by the date they were submitted.</p>

<?php if ($error): ?><p class="error" role="alert"><?= e($error) ?></p><?php endif; ?>

<form method="get" class="filters no-print" data-validate>
    <label>Start date <input type="date" id="start" name="start" required max="<?= e($today) ?>" value="<?= e($start) ?>"></label>
    <label>End date <input type="date" id="end" name="end" required max="<?= e($today) ?>" data-not-before="#start" data-label="End date" value="<?= e($end) ?>"></label>
    <button type="submit">Run report</button>
</form>

<?php if ($report): ?>
<?php
    $s = $report['summary'];
    $qs = http_build_query(['start' => $report['start'], 'end' => $report['end']]);
    $rate = $s['ClaimRatePercent'] === null ? 'n/a' : rtrim(rtrim(number_format((float)$s['ClaimRatePercent'], 2), '0'), '.') . '%';
?>
<p class="no-print">
    <button type="button" onclick="window.print()">Print or save as PDF</button>
    <a class="button secondary" href="<?= e(url('reports/export.php?' . $qs)) ?>">Download PDF</a>
</p>

<section class="report-section">
    <h2>Summary for <?= e($report['start']) ?> to <?= e($report['end']) ?></h2>
    <div class="report-summary">
        <div class="stat"><span class="value"><?= (int)$s['TotalItemsReported'] ?></span>Items reported</div>
        <div class="stat"><span class="value"><?= (int)$s['ItemsWithClaims'] ?></span>Items with claims</div>
        <div class="stat"><span class="value"><?= e($rate) ?></span>Claim rate</div>
        <div class="stat"><span class="value"><?= (int)$report['pending_claims'] ?></span>Claims waiting now</div>
    </div>
    <p>
        Most reported category:
        <strong><?= $report['top_category'] ? e($report['top_category']['Category']) . ' (' . (int)$report['top_category']['TimesReported'] . ')' : 'none' ?></strong>.
        Busiest drop-off location:
        <strong><?= $report['top_location'] ? e($report['top_location']['Building'] . ', ' . $report['top_location']['RoomOrArea']) . ' (' . (int)$report['top_location']['ItemsReceived'] . ')' : 'none' ?></strong>.
    </p>
</section>

<?php if ((int)$s['TotalItemsReported'] === 0): ?>
    <p>No items were reported in this date range.</p>
<?php else: ?>

<section class="report-section">
    <h2>Items by category</h2>
    <div class="chart-box"><canvas id="categoryChart" aria-label="Bar chart of items by category" role="img"></canvas></div>
    <div class="table-scroll"><table data-no-filter>
        <thead><tr><th>Category</th><th class="num">Total</th><th class="num">Lost</th><th class="num">Found</th><th class="num">Claimed</th><th class="num">Returned</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_category'] as $row): ?>
            <tr>
                <td><?= e($row['Category']) ?></td>
                <td class="num"><?= (int)$row['Total'] ?></td>
                <td class="num"><?= (int)$row['Lost'] ?></td>
                <td class="num"><?= (int)$row['Found'] ?></td>
                <td class="num"><?= (int)$row['Claimed'] ?></td>
                <td class="num"><?= (int)$row['Returned'] ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<div class="grid-two">
<section class="report-section">
    <h2>Items by status</h2>
    <div class="chart-box"><canvas id="statusChart" aria-label="Chart of items by status" role="img"></canvas></div>
    <div class="table-scroll"><table data-no-filter data-no-sort>
        <thead><tr><th>Status</th><th class="num">Items</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_status'] as $row): ?>
            <tr><td><span class="status status-<?= e($row['Status']) ?>"><?= e($row['Status']) ?></span></td><td class="num"><?= (int)$row['Total'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<section class="report-section">
    <h2>Items reported per month</h2>
    <div class="chart-box"><canvas id="monthChart" aria-label="Chart of items reported per month" role="img"></canvas></div>
    <div class="table-scroll"><table data-no-filter data-no-sort>
        <thead><tr><th>Month</th><th class="num">Items</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_month'] as $row): ?>
            <tr><td><?= e($row['Month']) ?></td><td class="num"><?= (int)$row['Total'] ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
</div>

<section class="report-section">
    <h2>Items held at each drop-off location</h2>
    <p class="muted">Items with status found or claimed, which are still at the location.</p>
    <div class="table-scroll"><table data-no-filter>
        <thead><tr><th>Location</th><th class="num">Items held</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_location'] as $row): ?>
            <tr><td><?= e($row['Building'] . ', ' . $row['RoomOrArea']) ?></td><td class="num"><?= (int)$row['ItemsHeld'] ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$report['by_location']): ?><tr><td colspan="2">No items are being held.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<section class="report-section">
    <h2>Claims decided by each staff member</h2>
    <div class="table-scroll"><table data-no-filter>
        <thead><tr><th>Staff member</th><th class="num">Approved</th><th class="num">Denied</th><th class="num">Total</th></tr></thead>
        <tbody>
        <?php foreach ($report['by_staff'] as $row): ?>
            <tr>
                <td><?= e($row['Staff']) ?></td>
                <td class="num"><?= (int)$row['Approved'] ?></td>
                <td class="num"><?= (int)$row['Denied'] ?></td>
                <td class="num"><?= (int)$row['Total'] ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$report['by_staff']): ?><tr><td colspan="4">No claims were decided in this range.</td></tr><?php endif; ?>
        </tbody>
    </table></div>
</section>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
  if (typeof Chart === "undefined") { return; }  // charts are optional, the tables above hold the same data
  var categories = <?= json_encode($report['by_category'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_NUMERIC_CHECK) ?>;
  var statuses = <?= json_encode($report['by_status'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_NUMERIC_CHECK) ?>;
  var months = <?= json_encode($report['by_month'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_NUMERIC_CHECK) ?>;
  var navy = "#001a70", blue = "#0a5cc0", gold = "#ffc72c", gray = "#8a8f9c";

  new Chart(document.getElementById("categoryChart"), {
    type: "bar",
    data: {
      labels: categories.map(function (r) { return r.Category; }),
      datasets: [
        { label: "Lost", data: categories.map(function (r) { return r.Lost; }), backgroundColor: gray },
        { label: "Found", data: categories.map(function (r) { return r.Found; }), backgroundColor: gold },
        { label: "Claimed", data: categories.map(function (r) { return r.Claimed; }), backgroundColor: blue },
        { label: "Returned", data: categories.map(function (r) { return r.Returned; }), backgroundColor: navy }
      ]
    },
    options: {
      scales: { x: { stacked: true }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
      plugins: { legend: { position: "bottom" } }
    }
  });

  var statusColors = { lost: gray, found: gold, claimed: blue, returned: navy };
  new Chart(document.getElementById("statusChart"), {
    type: "doughnut",
    data: {
      labels: statuses.map(function (r) { return r.Status; }),
      datasets: [{
        data: statuses.map(function (r) { return r.Total; }),
        backgroundColor: statuses.map(function (r) { return statusColors[r.Status] || gray; })
      }]
    },
    options: { plugins: { legend: { position: "bottom" } } }
  });

  new Chart(document.getElementById("monthChart"), {
    type: "line",
    data: {
      labels: months.map(function (r) { return r.Month; }),
      datasets: [{ label: "Items reported", data: months.map(function (r) { return r.Total; }), borderColor: blue, backgroundColor: blue, tension: 0.2 }]
    },
    options: { scales: { y: { beginAtZero: true, ticks: { precision: 0 } } }, plugins: { legend: { display: false } } }
  });
})();
</script>
<?php endif; ?>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>
