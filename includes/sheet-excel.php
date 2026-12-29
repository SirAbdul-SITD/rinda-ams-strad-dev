<?php
/**
 * Sends a list as a real Excel file. Text stays text, so a phone number keeps its first 0 and nothing runs as a formula;
 * numbers (int, float) can be added up, and a DateTime is a real date shown as 25 Nov 2026 (see sheet_day), or with its time
 * as well (see sheet_time). Where the server cannot make one, sheet_download() sends a CSV.
 *
 *   sheet_excel('debtors.xlsx', ['Parent', 'Phone', 'Owed'], [['Ada Obi', '08031234567', 45000.0]]);
 *
 * $rows may be a generator, so that a long list does not fill the memory. $above: lines over the heading (a title, a period).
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

    /** A date that is shown with its time. */
    class SheetTime extends DateTimeImmutable
    {
    }

    /** A saved moment (2026-11-25 14:05:00) as a real date and time for the sheet. '' when there is none; anything else stays as it was written. */
    function sheet_time(?string $v)
    {
        $v = trim((string) $v);
        return preg_match('/^\d{4}-\d\d-\d\d[ T]\d\d:\d\d/', $v) && strtotime(substr($v, 0, 16) . ' UTC') !== false
            ? new SheetTime(substr($v, 0, 16), new DateTimeZone('UTC')) : sheet_day($v);
    }

    /** A number kept as text ("12500.00") as a number for the sheet: money by default, or a whole number. Blank and words stay as they are. */
    function sheet_number($v, bool $whole = false)
    {
        return is_numeric($v) ? ($whole && (float) $v === floor((float) $v) ? (int) $v : (float) $v) : (string) $v;
    }

    function sheet_excel(string $filename, array $header, iterable $rows, array $above = []): void
    {
        // Excel counts days from 1900; an older date is written as text.
        $old = static fn($v) => $v instanceof DateTimeInterface && $v->format('Y') < 1901 ? $v->format('j M Y') : $v;
        $file = class_exists('ZipArchive') ? tempnam(sys_get_temp_dir(), 'xls') : false;
        $zip = $file ? new ZipArchive() : null;
        if (!$zip || $zip->open($file, ZipArchive::OVERWRITE) !== true) {
            // A phone number in a CSV loses its 0 in Excel, unless there is a space in it.
            $keep = static fn($v) => $v instanceof SheetTime ? $v->format('j M Y H:i') : ($v instanceof DateTimeInterface ? $v->format('j M Y') : (is_string($v) && preg_match('/^\+?\d{8,}$/D', $v) ? substr($v, 0, 4) . ' ' . substr($v, 4) : $v));
            $lines = (static function () use ($rows, $keep, $header, $above): Generator {
                foreach ($above ? array_merge(array_slice($above, 1), [$header]) : [] as $r) {
                    yield array_map($keep, $r);
                }
                foreach ($rows as $r) {
                    yield array_map($keep, $r);
                }
            })();
            sheet_download((string) preg_replace('/\.xlsx$/', '.csv', $filename), $above[0] ?? $header, $lines);
            return;
        }
        $col = static function (int $i): string {
            for ($s = '', $i++; $i > 0; $i = intdiv($i - 1, 26)) {
                $s = chr(65 + ($i - 1) % 26) . $s;
            }
            return $s;
        };
        $width = array_fill(0, count($header), 8);
        // The lines go to a file of their own first: the widths of the columns are only known at the end.
        $body = $file . '.rows';
        $sheet = $file . '.sheet';
        $out = fopen($body, 'w');
        $head = count($above);
        $lines = (static function () use ($above, $header, $rows): Generator {
            foreach ($above as $r) {
                yield $r;
            }
            yield $header;
            foreach ($rows as $r) {
                yield $r;
            }
        })();
        $n = -1;
        foreach ($lines as $r) {
            $n++;
            $xml = '<row r="' . ($n + 1) . '">';
            foreach (array_values($r) as $i => $v) {
                $v = $old($v);
                $at = $col($i) . ($n + 1);
                if ($v instanceof SheetTime) {
                    $width[$i] = max($width[$i] ?? 8, 19);
                    $xml .= '<c r="' . $at . '" s="5"><v>' . round((strtotime($v->format('Y-m-d H:i:s') . ' UTC') + 2209161600) / 86400, 10) . '</v></c>';
                    continue;
                }
                if ($v instanceof DateTimeInterface) {
                    $width[$i] = max($width[$i] ?? 8, 13);
                    $xml .= '<c r="' . $at . '" s="4"><v>' . (int) round((strtotime($v->format('Y-m-d') . ' UTC') + 2209161600) / 86400) . '</v></c>';
                    continue;
                }
                if ($n >= $head) { // a title above the heading may run over the next columns
                    $width[$i] = max($width[$i] ?? 8, min(60, mb_strlen(is_float($v) ? number_format($v, 2) : (string) $v) + 2));
                }
                if (is_int($v) || is_float($v)) {
                    $xml .= '<c r="' . $at . '" s="' . (is_float($v) ? 2 : 0) . '"><v>' . rtrim(rtrim(number_format((float) $v, 2, '.', ''), '0'), '.') . '</v></c>';
                } elseif ((string) $v !== '') {
                    $text = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', mb_scrub(mb_substr((string) $v, 0, 32000), 'UTF-8')); // a cell holds no more
                    $xml .= '<c r="' . $at . '" t="inlineStr" s="' . ($n === $head || $n === 0 ? 1 : 3) . '"><is><t xml:space="preserve">' . htmlspecialchars($text, ENT_QUOTES | ENT_XML1, 'UTF-8') . '</t></is></c>';
                }
            }
            fwrite($out, $xml . '</row>');
        }
        fclose($out);
        $cols = '';
        ksort($width);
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
        // Styles: 0 plain, 1 heading, 2 money, 3 text, 4 date, 5 date and time
        $zip->addFromString('xl/styles.xml', $top . '<styleSheet xmlns="' . $main . '"><numFmts count="2"><numFmt numFmtId="164" formatCode="d\ mmm\ yyyy"/><numFmt numFmtId="165" formatCode="d\ mmm\ yyyy\ hh:mm"/></numFmts><fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs>'
            . '<cellXfs count="6"><xf xfId="0"/><xf xfId="0" fontId="1" applyFont="1"/><xf xfId="0" numFmtId="4" applyNumberFormat="1"/><xf xfId="0" numFmtId="49" applyNumberFormat="1"/><xf xfId="0" numFmtId="164" applyNumberFormat="1"/><xf xfId="0" numFmtId="165" applyNumberFormat="1"/></cellXfs><cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>');
        $out = fopen($sheet, 'w');
        fwrite($out, $top . '<worksheet xmlns="' . $main . '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="' . ($head + 1) . '" topLeftCell="A' . ($head + 2) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $cols . '</cols><sheetData>');
        $in = fopen($body, 'r');
        stream_copy_to_stream($in, $out);
        fclose($in);
        fwrite($out, '</sheetData></worksheet>');
        fclose($out);
        $zip->addFile($sheet, 'xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($body);
        unlink($sheet);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]+/', '-', $filename) . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-store');
        readfile($file);
        unlink($file);
        exit;
    }
}
