<?php
declare(strict_types=1);
/*
 * Report queries shared by reports/index.php (web page) and reports/export.php (PDF).
 * Every query takes the date range as bound parameters and filters on Item.DateReported
 * (or Claim.ClaimDate for the claim table).
 */
require_once __DIR__ . '/../includes/auth.php';

/** Reads and checks ?start= and ?end= . Returns [start, end]. Throws InvalidArgumentException. */
function report_range(array $query): array {
    $first = db()->query('SELECT MIN(DateReported) FROM Item')->fetchColumn();
    $start = $query['start'] ?? ($first ?: date('Y-m-01'));
    $end   = $query['end'] ?? date('Y-m-d');
    foreach (['start' => $start, 'end' => $end] as $name => $value) {
        $date = is_string($value) ? DateTime::createFromFormat('!Y-m-d', $value) : false;
        if (!$date || $date->format('Y-m-d') !== $value || $value > date('Y-m-d')) {
            throw new InvalidArgumentException('Enter a valid ' . $name . ' date.');
        }
    }
    if ($start > $end) {
        throw new InvalidArgumentException('The start date cannot be after the end date.');
    }
    return [$start, $end];
}

/** Runs a query with positional parameters and returns all rows. */
function report_rows(string $sql, array $params): array {
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/** Collects every report section for the date range. */
function report_data(string $start, string $end): array {
    $range = [$start, $end];

    // Stored procedure item_stats returns three result sets.
    $stmt = db()->prepare('CALL item_stats(?, ?)');
    $stmt->execute($range);
    $sets = [];
    do {
        if ($stmt->columnCount() > 0) {
            $sets[] = $stmt->fetchAll();
        }
    } while ($stmt->nextRowset());
    $stmt->closeCursor();

    $summary = $sets[0][0] ?? ['TotalItemsReported' => 0, 'ItemsWithClaims' => 0, 'ClaimRatePercent' => null];

    return [
        'start'        => $start,
        'end'          => $end,
        'summary'      => $summary,
        'top_category' => $sets[1][0] ?? null,
        'top_location' => $sets[2][0] ?? null,

        // Items per category, split by status (GROUP BY Category).
        'by_category' => report_rows(
            "SELECT Category,
                    COUNT(*) AS Total,
                    SUM(Status = 'lost') AS Lost,
                    SUM(Status = 'found') AS Found,
                    SUM(Status = 'claimed') AS Claimed,
                    SUM(Status = 'returned') AS Returned
             FROM Item
             WHERE DateReported BETWEEN ? AND ?
             GROUP BY Category
             ORDER BY Total DESC, Category",
            $range
        ),

        // Items per status (GROUP BY Status), used for the chart.
        'by_status' => report_rows(
            'SELECT Status, COUNT(*) AS Total
             FROM Item
             WHERE DateReported BETWEEN ? AND ?
             GROUP BY Status
             ORDER BY FIELD(Status, \'lost\', \'found\', \'claimed\', \'returned\')',
            $range
        ),

        // Items held at each drop-off location (Phase 3 query Q6, limited to the date range).
        'by_location' => report_rows(
            "SELECT l.Building, l.RoomOrArea, COUNT(i.ItemID) AS ItemsHeld
             FROM Location l
             JOIN Item i ON i.LocationID = l.LocationID
             WHERE i.Status IN ('found', 'claimed')
               AND i.DateReported BETWEEN ? AND ?
             GROUP BY l.LocationID, l.Building, l.RoomOrArea
             ORDER BY ItemsHeld DESC, l.Building",
            $range
        ),

        // Claims handled by each staff member (Phase 3 query Q9, limited to the date range).
        'by_staff' => report_rows(
            "SELECT CONCAT(u.FirstName, ' ', u.LastName) AS Staff,
                    SUM(c.Status = 'approved') AS Approved,
                    SUM(c.Status = 'denied') AS Denied,
                    COUNT(c.ClaimID) AS Total
             FROM User u
             JOIN Claim c ON c.VerifiedBy = u.UserID
             WHERE c.ClaimDate BETWEEN ? AND ?
             GROUP BY u.UserID, u.FirstName, u.LastName
             ORDER BY Total DESC, u.LastName",
            $range
        ),

        // Items reported per month (GROUP BY month).
        'by_month' => report_rows(
            "SELECT DATE_FORMAT(DateReported, '%Y-%m') AS Month, COUNT(*) AS Total
             FROM Item
             WHERE DateReported BETWEEN ? AND ?
             GROUP BY DATE_FORMAT(DateReported, '%Y-%m')
             ORDER BY Month",
            $range
        ),

        // Claims waiting for a decision, regardless of date.
        'pending_claims' => (int)db()->query('SELECT COUNT(*) FROM pending_claims_view')->fetchColumn(),
    ];
}
