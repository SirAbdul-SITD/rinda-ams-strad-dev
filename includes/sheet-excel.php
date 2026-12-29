<?php
/**
 * Sends a list as a real Excel file. Text stays text, so a phone number keeps its first 0 and nothing runs as a formula;
 * numbers (int, float) can be added up, and a DateTime is a real date shown as 25 Nov 2026 (see sheet_day). Where the server cannot make one, sheet_download() sends a CSV.
 *
 *   sheet_excel('debtors.xlsx', ['Parent', 'Phone', 'Owed'], [['Ada Obi', '08031234567', 45000.0]]);
 */
require_once __DIR__ . '/spreadsheet.php';

if (!function_exists('sheet_excel')) {
    /** A saved date (2026-11-25, with or without a time) as a real date for the sheet. '' when there is none; anything else stays as it was written. */
    function sheet_day(?string $v)
    {
        $v = trim((string) $v);
        if ($v === '' || strncmp($v, '0000-00-00', 10) === 0) {
            return '';
        }
        return preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d.*)?$/D', $v, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            ? new DateTimeImmutable(sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]), new DateTimeZone('UTC')) : $v;
    }

    function sheet_excel(string $filename, array $header, array $rows): void
    {
        // Excel counts days from 1900; an older date is written as text.
        $rows = array_map(static fn($r) => array_map(static fn($v) => $v instanceof DateTimeInterface && $v->format('Y') < 1901 ? $v->format('j M Y') : $v, $r), $rows);
        $file = class_exists('ZipArchive') ? tempnam(sys_get_temp_dir(), 'xls') : false;
        $zip = $file ? new ZipArchive() : null;
        if (!$zip || $zip->open($file, ZipArchive::OVERWRITE) !== true) {
            // A phone number in a CSV loses its 0 in Excel, unless there is a space in it.
            $keep = static fn($v) => $v instanceof DateTimeInterface ? $v->format('j M Y') : (is_string($v) && preg_match('/^\+?\d{8,}$/D', $v) ? substr($v, 0, 4) . ' ' . substr($v, 4) : $v);
            sheet_download((string) preg_replace('/\.xlsx$/', '.csv', $filename), $header, array_map(static fn($r) => array_map($keep, $r), $rows));
            return;
        }
        $col = static function (int $i): string {
            for ($s = '', $i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26) . $s;
            }
            return $s;
        };
        $width = array_fill(0, count($header), 8);
        $xml = '';
        foreach (array_merge([$header], $rows) as $n => $r) {
            $xml .= '<row r="' . ($n + 1) . '">';
            foreach (array_values($r) as $i => $v) {
                $at = $col($i) . ($n + 1);
                if ($v instanceof DateTimeInterface) {
                    $width[$i] = max($width[$i] ?? 8, 13);
                    $xml .= '<c r="' . $at . '" s="4"><v>' . (int) round((strtotime($v->format('Y-m-d') . ' UTC') + 2209161600) / 86400) . '</v></c>';
                    continue;
                }
                $width[$i] = max($width[$i] ?? 8, min(60, mb_strlen(is_float($v) ? number_format($v, 2) : (string) $v) + 2));
                if (is_int($v) || is_float($v)) {
                    $xml .= '<c r="' . $at . '" s="' . (is_float($v) ? 2 : 0) . '"><v>' . rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') . '</v></c>';
                } elseif ((string) $v !== '') {
                    $text = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub(mb_substr((string) $v, 0, 32000), 'UTF-8')); // a cell holds no more
                    $xml .= '<c r="' . $at . '" t="inlineStr" s="' . ($n ? 3 : 1) . '"><is><t xml:space="preserve">' . htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
            }
            $xml .= '</row>';
        }
        $cols = '';
        foreach ($width as $i => $w) {
            $cols .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $top = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n";
        $main = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
        $pack = 'http://schemas.openxmlformats.org/package/2006/';
        $kind = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
        $zip->addFromString('[Content_Types].xml', $top . '<Types xmlns="' . $pack . 'content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="' . $kind . 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $kind . 'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="' . $kind . 'styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', $top . '<Relationships xmlns="' . $pack . 'relationships"><Relationship Id="rId1" Type="' . $rel . '/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', $top . '<workbook xmlns="' . $main . '" xmlns:r="' . $rel . '"><sheets><sheet name="List" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $top . '<Relationships xmlns="' . $pack . 'relationships"><Relationship Id="rId1" Type="' . $rel . '/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $rel . '/styles" Target="styles.xml"/></Relationships>');
        // Styles: 0 plain, 1 heading, 2 money, 3 text, 4 date
        $zip->addFromString('xl/styles.xml', $top . '<styleSheet xmlns="' . $main . '"><numFmts count="1"><numFmt numFmtId="164" formatCode="d\ mmm\ yyyy"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="5"><xf xfId="0"/><xf xfId="0" fontId="1" applyFont="1"/><xf xfId="0" numFmtId="4" applyNumberFormat="1"/><xf xfId="0" numFmtId="49" applyNumberFormat="1"/><xf xfId="0" numFmtId="164" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $top . '<worksheet xmlns="' . $main . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>' . $xml . '</sheetData></worksheet>');
        $zip->close();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-store');
        readfile($file);
        unlink($file);
        exit;
    }
}
