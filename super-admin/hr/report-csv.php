<?php
/*
 * Streams rows as a CSV download (opens directly in Excel / Google Sheets).
 * Used by the HR payroll and penalty reports; needs no extra libraries.
 */
require_once __DIR__ . '/../../includes/spreadsheet.php';

function send_csv_report(string $filename, array $headers, array $rows, ?array $totals = null): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');

    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM so Excel shows ₦ and names correctly
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        // Names and descriptions are typed by people: sheet_cell() stops Excel running one as a formula.
        fputcsv($out, array_map('sheet_cell', array_values($row)));
    }
    if ($totals !== null) {
        fputcsv($out, $totals);
    }
    fclose($out);
    exit;
}

/** "2025-01" from <input type="month">, or null if it is not a valid month. */
function report_month(?string $month): ?string
{
    return ($month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) ? $month : null;
}
