<?php
/**
 * Reading uploaded spreadsheets (CSV or Excel .xlsx) and sending lists as
 * downloads that open in Excel.
 *
 *   $rows = sheet_read($_FILES['file']['tmp_name'], $_FILES['file']['name']);   // [[cell, ...], ...]
 *   sheet_download('students.csv', ['Name', 'Class'], [['Ada', 'Grade 1'], ...]);
 */

if (!function_exists('sheet_read')) {
    /** @return array<int, array<int, string>> rows of trimmed strings, blank rows dropped */
    function sheet_read(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'xlsx') {
            $rows = sheet_read_xlsx($path);
        } elseif ($ext === 'csv' || $ext === 'txt' || $ext === 'dat') {
            $rows = sheet_read_csv($path);
        } else {
            throw new RuntimeException('Upload a .csv or .xlsx file. (In Excel: File > Save As > CSV or Excel Workbook.)');
        }
        $out = [];
        foreach ($rows as $r) {
            $r = array_map(static fn($v) => trim((string) $v), $r);
            if (implode('', $r) !== '') {
                $out[] = $r;
            }
        }
        return $out;
    }

    function sheet_read_csv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        if (strncmp($raw, "\xEF\xBB\xBF", 3) === 0) {
            $raw = substr($raw, 3);
        }
        if (!mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');
        }
        $first = strtok($raw, "\n") ?: '';
        $counts = [',' => substr_count($first, ','), ';' => substr_count($first, ';'), "\t" => substr_count($first, "\t")];
        arsort($counts);
        $delim = (string) array_key_first($counts);   // comma, semicolon or tab (fingerprint device logs)
        $fh = fopen('php://temp', 'r+');
        fwrite($fh, $raw);
        rewind($fh);
        $rows = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            $rows[] = $r;
        }
        fclose($fh);
        return $rows;
    }

    /** Minimal reader for the first worksheet of an .xlsx file. */
    function sheet_read_xlsx(string $path): array
    {
        if (!class_exists('ZipArchive')) {
            throw new RuntimeException('This server cannot read Excel files. Save the sheet as CSV and upload that.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The Excel file could not be opened. Save it again or upload a CSV.');
        }
        $strings = [];
        $ss = $zip->getFromName('xl/sharedStrings.xml');
        if ($ss !== false) {
            $x = @simplexml_load_string($ss, 'SimpleXMLElement', LIBXML_NONET);
            if ($x) {
                foreach ($x->si as $si) {
                    if (isset($si->t)) {
                        $strings[] = (string) $si->t;
                    } else {
                        $t = '';
                        foreach ($si->r as $run) {
                            $t .= (string) $run->t;
                        }
                        $strings[] = $t;
                    }
                }
            }
        }
        // First sheet in workbook order.
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false) {
            $w = @simplexml_load_string($wb, 'SimpleXMLElement', LIBXML_NONET);
            $rl = @simplexml_load_string($rels, 'SimpleXMLElement', LIBXML_NONET);
            if ($w && $rl && isset($w->sheets->sheet[0])) {
                $rid = (string) $w->sheets->sheet[0]->attributes('r', true)->id;
                foreach ($rl->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');
                        $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }
        $sheet = $zip->getFromName($sheetPath);
        $zip->close();
        if ($sheet === false) {
            throw new RuntimeException('The Excel file has no worksheet.');
        }
        $x = @simplexml_load_string($sheet, 'SimpleXMLElement', LIBXML_NONET);
        if (!$x) {
            throw new RuntimeException('The Excel file could not be read. Upload a CSV instead.');
        }
        $rows = [];
        foreach ($x->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = 0;
                if (preg_match('/^([A-Z]+)/', $ref, $m)) {
                    foreach (str_split($m[1]) as $ch) {
                        $col = $col * 26 + (ord($ch) - 64);
                    }
                    $col--;
                } else {
                    $col = count($cells);
                }
                $type = (string) $c['t'];
                if ($type === 's') {
                    $v = $strings[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $v = (string) $c->is->t;
                } else {
                    $v = (string) $c->v; // dates arrive as serial numbers; sheet_date() converts them
                }
                $cells[$col] = $v;
            }
            if ($cells) {
                $max = max(array_keys($cells));
                $line = [];
                for ($i = 0; $i <= $max; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $rows[] = $line;
            }
        }
        return $rows;
    }

    /** "2015-03-07", "07/03/2015", "7-3-2015" or an Excel serial number -> Y-m-d, '' if blank, null if invalid. */
    function sheet_date(string $v): ?string
    {
        $v = trim($v);
        if ($v === '') {
            return '';
        }
        if (preg_match('/^\d{4,5}(\.\d+)?$/', $v) && (int) $v > 20000 && (int) $v < 80000) {
            return gmdate('Y-m-d', ((int) $v - 25569) * 86400);
        }
        if (preg_match('#^(\d{4})[-/.](\d{1,2})[-/.](\d{1,2})$#', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        }
        if (preg_match('#^(\d{1,2})[-/.](\d{1,2})[-/.](\d{4})$#', $v, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]); // day first, as written in Nigeria
        }
        return null;
    }

    /** Neutralise cells Excel would run as formulas. */
    function sheet_cell($v): string
    {
        $v = (string) ($v ?? '');
        if ($v !== '' && strpbrk($v[0], "=+-@\t\r") !== false && !is_numeric($v)) {
            $v = "'" . $v;
        }
        return $v;
    }

    /** Sends a CSV with a UTF-8 BOM (so Excel shows ₦ and accents correctly) and exits. */
    function sheet_download(string $filename, array $header, iterable $rows): void
    {
        $filename = preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: no-store');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array_map('sheet_cell', $header), ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($out, array_map('sheet_cell', array_values($r)), ',', '"', '');
        }
        fclose($out);
        exit;
    }
}
