<?php
/*
 * Downloads the activity report as a PDF (FPDF).
 * Same date range and queries as reports/index.php.
 */
require_once __DIR__ . '/data.php';
require_once __DIR__ . '/../lib/fpdf/fpdf.php';
$user = require_staff();

try {
    [$start, $end] = report_range($_GET);
    $report = report_data($start, $end);
} catch (InvalidArgumentException $ex) {
    http_response_code(400);
    exit(e($ex->getMessage()));
} catch (PDOException $ex) {
    error_log($ex->getMessage());
    http_response_code(500);
    exit('Unable to build the report right now.');
}

/** FPDF's built-in fonts only support Latin-1, so convert text from UTF-8. */
function t($value): string {
    $text = iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', (string)$value);
    return $text === false ? '' : $text;
}

class ReportPdf extends FPDF {
    public string $range = '';

    function Header(): void {
        $this->SetFillColor(0, 26, 112);
        $this->Rect(0, 0, $this->GetPageWidth(), 22, 'F');
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 16);
        $this->SetXY(10, 6);
        $this->Cell(0, 8, 'Campus Lost and Found - Activity Report');
        $this->SetTextColor(0, 0, 0);
        $this->SetY(28);
    }

    function Footer(): void {
        $this->SetY(-12);
        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(90, 90, 90);
        $this->Cell(0, 6, t('CMPS 3420-01 Fall 2026  |  ' . $this->range . '  |  Page ' . $this->PageNo() . ' of {nb}'), 0, 0, 'C');
    }

    function Section(string $title): void {
        if ($this->GetY() + 25 > $this->GetPageHeight() - 18) { $this->AddPage(); }
        $this->Ln(3);
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(0, 26, 112);
        $this->Cell(0, 8, t($title), 0, 1);
        $this->SetTextColor(0, 0, 0);
    }

    /** Draws a table. $widths are in mm, $aligns are 'L' or 'R' per column. */
    function Table(array $headers, array $widths, array $aligns, array $rows): void {
        $drawHeader = function () use ($headers, $widths, $aligns): void {
            $this->SetFont('Helvetica', 'B', 10);
            $this->SetFillColor(0, 26, 112);
            $this->SetTextColor(255, 255, 255);
            foreach ($headers as $i => $h) {
                $this->Cell($widths[$i], 7, t($h), 1, 0, $aligns[$i], true);
            }
            $this->Ln();
            $this->SetFont('Helvetica', '', 10);
            $this->SetTextColor(0, 0, 0);
        };
        if ($this->GetY() + 14 > $this->GetPageHeight() - 18) $this->AddPage();
        $drawHeader();
        $fill = false;
        foreach ($rows as $row) {
            if ($this->GetY() + 6.5 > $this->GetPageHeight() - 18) {
                $this->AddPage();
                $drawHeader();
            }
            $this->SetFillColor(240, 242, 247);
            foreach (array_values($row) as $i => $cell) {
                $value = t($cell);
                $fontSize = 10;
                while ($fontSize > 6 && $this->GetStringWidth($value) > $widths[$i] - 3) {
                    $this->SetFontSize(--$fontSize);
                }
                $this->Cell($widths[$i], 6.5, $value, 1, 0, $aligns[$i], $fill);
                $this->SetFontSize(10);
            }
            $this->Ln();
            $fill = !$fill;
        }
        if (!$rows) {
            $this->Cell(array_sum($widths), 7, 'No data.', 1, 1, 'L');
        }
    }
}

$s = $report['summary'];
$rate = $s['ClaimRatePercent'] === null ? 'n/a' : rtrim(rtrim(number_format((float)$s['ClaimRatePercent'], 2), '0'), '.') . '%';

$pdf = new ReportPdf('P', 'mm', 'Letter');
$pdf->range = $start . ' to ' . $end;
$pdf->AliasNbPages();
$pdf->SetTitle('Campus Lost and Found - Activity Report');
$pdf->SetAuthor('Campus Lost and Found');
$pdf->AddPage();

$pdf->SetFont('Helvetica', '', 11);
$pdf->Cell(0, 6, t('Date range: ' . $start . ' to ' . $end), 0, 1);
$pdf->Cell(0, 6, t('Generated ' . date('Y-m-d H:i') . ' by ' . $user['FirstName'] . ' ' . $user['LastName']), 0, 1);

$pdf->Section('Summary');
$pdf->Table(
    ['Measure', 'Value'], [70, 100], ['L', 'L'],
    [
        ['Items reported', (int)$s['TotalItemsReported']],
        ['Items with claims', (int)$s['ItemsWithClaims']],
        ['Claim rate', $rate],
        ['Claims waiting for a decision now', (int)$report['pending_claims']],
        ['Most reported category', $report['top_category'] ? $report['top_category']['Category'] . ' (' . (int)$report['top_category']['TimesReported'] . ')' : 'none'],
        ['Busiest drop-off location', $report['top_location'] ? $report['top_location']['Building'] . ', ' . $report['top_location']['RoomOrArea'] . ' (' . (int)$report['top_location']['ItemsReceived'] . ')' : 'none'],
    ]
);

$pdf->Section('Items by category');
$pdf->Table(
    ['Category', 'Total', 'Lost', 'Found', 'Claimed', 'Returned'],
    [60, 25, 25, 25, 25, 25], ['L', 'R', 'R', 'R', 'R', 'R'],
    array_map(fn($r) => [$r['Category'], (int)$r['Total'], (int)$r['Lost'], (int)$r['Found'], (int)$r['Claimed'], (int)$r['Returned']], $report['by_category'])
);

$pdf->Section('Items by status');
$pdf->Table(['Status', 'Items'], [60, 30], ['L', 'R'],
    array_map(fn($r) => [ucfirst($r['Status']), (int)$r['Total']], $report['by_status']));

$pdf->Section('Items reported per month');
$pdf->Table(['Month', 'Items'], [60, 30], ['L', 'R'],
    array_map(fn($r) => [$r['Month'], (int)$r['Total']], $report['by_month']));

$pdf->Section('Items held at each drop-off location');
$pdf->Table(['Location', 'Items held'], [140, 30], ['L', 'R'],
    array_map(fn($r) => [$r['Building'] . ', ' . $r['RoomOrArea'], (int)$r['ItemsHeld']], $report['by_location']));

$pdf->Section('Claims decided by each staff member');
$pdf->Table(['Staff member', 'Approved', 'Denied', 'Total'], [80, 30, 30, 30], ['L', 'R', 'R', 'R'],
    array_map(fn($r) => [$r['Staff'], (int)$r['Approved'], (int)$r['Denied'], (int)$r['Total']], $report['by_staff']));

$filename = 'activity-report-' . $start . '-to-' . $end . '.pdf';
$pdf->Output('D', $filename);
