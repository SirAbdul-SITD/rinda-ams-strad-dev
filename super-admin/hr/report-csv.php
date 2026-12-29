<?php
/*
 * Sends a payroll or penalty report as an Excel file (.xlsx): amounts can be added up and dates are real dates.
 * $kinds: [column number => 'money', 'whole', 'day' or 'time']; the other columns are text.
 */
require_once __DIR__ . '/../../includes/sheet-excel.php';

function send_sheet_report(string $filename, array $headers, array $rows, ?array $totals = null, array $kinds = []): void
{
    $lines = [];
    foreach ($totals !== null ? array_merge($rows, [$totals]) : $rows as $row) {
        $row = array_values($row);
        foreach ($kinds as $i => $kind) {
            $row[$i] = $kind === 'day' ? sheet_day($row[$i]) : ($kind === 'time' ? sheet_time($row[$i]) : sheet_number($row[$i], $kind === 'whole'));
        }
        $lines[] = $row;
    }
    sheet_excel($filename, $headers, $lines);
}

/** "2025-01" from <input type="month">, or null if it is not a valid month. */
function report_month(?string $month): ?string
{
    return ($month !== null && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) ? $month : null;
}
