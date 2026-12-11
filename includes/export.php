<?php
/**
 * Dependency-free report exporters (no Composer / external libraries needed).
 *  - SimplePDF  : generates a real PDF (A4 landscape/portrait) with a styled table.
 *  - XlsxWriter : generates a real .xlsx workbook (needs PHP's bundled "zip" extension).
 */

class SimplePDF
{
    private array $pages = [];
    private string $buf = '';
    private float $W;
    private float $H;
    private float $m = 36;
    private float $y = 0;
    private string $title;
    private array $meta;
    private int $count = 0;

    // Helvetica glyph widths for ASCII 32..126 (units of 1/1000 em)
    private static array $cw = [278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556,
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556,
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556,
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584];

    public function __construct(string $title, array $meta = [], bool $landscape = true)
    {
        $this->title = $title;
        $this->meta = $meta;
        $this->W = $landscape ? 841.89 : 595.28;
        $this->H = $landscape ? 595.28 : 841.89;
    }

    private function n(float $v): string
    {
        return number_format($v, 2, '.', '');
    }

    private function enc(string $s): string
    {
        $s = str_replace(["\r", "\n", "\t"], ' ', $s);
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }
        return preg_replace('/[^\x20-\x7E]/', '?', $s);
    }

    private function esc(string $s): string
    {
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $s);
    }

    private function width(string $s, float $size, bool $bold = false): float
    {
        $w = 0;
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $o = ord($s[$i]);
            $w += ($o >= 32 && $o <= 126) ? self::$cw[$o - 32] : 556;
        }
        return $w * $size / 1000 * ($bold ? 1.06 : 1);
    }

    private function fit(string $s, float $maxW, float $size, bool $bold = false): string
    {
        if ($this->width($s, $size, $bold) <= $maxW) {
            return $s;
        }
        while ($s !== '' && $this->width($s . '...', $size, $bold) > $maxW) {
            $s = substr($s, 0, -1);
        }
        return rtrim($s) . '...';
    }

    private function rect(float $x, float $yTop, float $w, float $h, array $rgb): void
    {
        $this->buf .= sprintf("%s %s %s rg %s %s %s %s re f\n", $this->n($rgb[0]), $this->n($rgb[1]), $this->n($rgb[2]),
            $this->n($x), $this->n($this->H - $yTop - $h), $this->n($w), $this->n($h));
    }

    private function text(float $x, float $yBase, string $s, float $size, bool $bold, array $rgb): void
    {
        $s = $this->esc($this->enc($s));
        $this->buf .= sprintf("BT /%s %s Tf %s %s %s rg %s %s Td (%s) Tj ET\n", $bold ? 'F2' : 'F1', $this->n($size),
            $this->n($rgb[0]), $this->n($rgb[1]), $this->n($rgb[2]), $this->n($x), $this->n($this->H - $yBase), $s);
    }

    private function newPage(): void
    {
        if ($this->buf !== '') {
            $this->pages[] = $this->buf;
        }
        $this->buf = '';
        // Header band
        $this->rect(0, 0, $this->W, 58, [0.059, 0.09, 0.165]);
        $this->rect(0, 58, $this->W, 3, [0.486, 0.227, 0.929]);
        $this->text($this->m, 28, $this->title, 16, true, [1, 1, 1]);
        $this->text($this->m, 46, implode('   |   ', $this->meta), 8.5, false, [0.8, 0.84, 0.9]);
        $this->y = 78;
    }

    /** Draw a table; column widths adapt to the content. */
    public function table(array $headers, array $rows): void
    {
        $size = 8;
        $pad = 5;
        $avail = $this->W - 2 * $this->m;
        $cols = count($headers);
        $nat = [];
        for ($c = 0; $c < $cols; $c++) {
            $w = $this->width($this->enc((string)$headers[$c]), $size, true);
            foreach ($rows as $r) {
                $w = max($w, min(230, $this->width($this->enc((string)($r[$c] ?? '')), $size)));
            }
            $nat[$c] = $w + 2 * $pad;
        }
        $sum = array_sum($nat);
        $scale = $avail / max($sum, 1);
        $widths = array_map(fn($w) => max(24, $w * $scale), $nat);

        $rowH = 19;
        $drawHeader = function () use ($headers, $widths, $size, $pad, $rowH, $avail) {
            $this->rect($this->m, $this->y, $avail, $rowH, [0.486, 0.227, 0.929]);
            $x = $this->m;
            foreach ($headers as $i => $h) {
                $t = $this->fit($this->enc((string)$h), $widths[$i] - 2 * $pad, $size, true);
                $this->text($x + $pad, $this->y + 12.5, $t, $size, true, [1, 1, 1]);
                $x += $widths[$i];
            }
            $this->y += $rowH;
        };

        if ($this->buf === '') {
            $this->newPage();
        }
        $drawHeader();
        foreach ($rows as $ri => $r) {
            if ($this->y + $rowH > $this->H - $this->m - 14) {
                $this->newPage();
                $drawHeader();
            }
            if ($ri % 2 === 0) {
                $this->rect($this->m, $this->y, $avail, $rowH, [0.955, 0.955, 0.98]);
            }
            $x = $this->m;
            foreach ($headers as $i => $h) {
                $t = $this->fit($this->enc((string)($r[$i] ?? '')), $widths[$i] - 2 * $pad, $size);
                $this->text($x + $pad, $this->y + 12.5, $t, $size, false, [0.12, 0.16, 0.22]);
                $x += $widths[$i];
            }
            $this->y += $rowH;
        }
        $this->count = count($rows);
        if (!$rows) {
            $this->text($this->m, $this->y + 20, 'No records found for the selected filters.', 10, false, [0.4, 0.4, 0.45]);
            $this->y += 30;
        }
        if ($this->y + 24 > $this->H - $this->m) {
            $this->newPage();
        }
        $this->text($this->m, $this->y + 18, 'Total records: ' . $this->count, 9, true, [0.059, 0.09, 0.165]);
    }

    public function output(): string
    {
        if ($this->buf === '') {
            $this->newPage();
        }
        $this->pages[] = $this->buf;
        $this->buf = '';
        $total = count($this->pages);
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $kids = [];
        $id = 5;
        foreach ($this->pages as $i => $content) {
            // footer
            $this->buf = '';
            $this->rect($this->m, $this->H - $this->m + 4, $this->W - 2 * $this->m, 0.6, [0.8, 0.8, 0.85]);
            $this->text($this->m, $this->H - $this->m + 18, 'Generated on ' . date('M d, Y g:i A'), 8, false, [0.45, 0.45, 0.5]);
            $label = 'Page ' . ($i + 1) . ' of ' . $total;
            $this->text($this->W - $this->m - $this->width($label, 8), $this->H - $this->m + 18, $label, 8, false, [0.45, 0.45, 0.5]);
            $content .= $this->buf;
            $pageId = $id++;
            $contId = $id++;
            $objs[$pageId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->n($this->W) . ' ' . $this->n($this->H)
                . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $contId . ' 0 R >>';
            $objs[$contId] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
            $kids[] = $pageId . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        ksort($objs);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objs as $num => $body) {
            $offsets[$num] = strlen($pdf);
            $pdf .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 " . (count($objs) + 1) . "\n0000000000 65535 f \n";
        foreach ($offsets as $o) {
            $pdf .= sprintf("%010d 00000 n \n", $o);
        }
        $pdf .= "trailer\n<< /Size " . (count($objs) + 1) . " /Root 1 0 R >>\nstartxref\n" . $xref . "\n%%EOF";
        return $pdf;
    }
}

class XlsxWriter
{
    private static function col(int $i): string
    {
        $s = '';
        $i++;
        while ($i > 0) {
            $m = ($i - 1) % 26;
            $s = chr(65 + $m) . $s;
            $i = intdiv($i - $m - 1, 26);
        }
        return $s;
    }

    private static function x(string $s): string
    {
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $s);
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function cell(int $c, int $r, $v, int $style): string
    {
        $ref = self::col($c) . $r;
        if (is_int($v) || is_float($v)) {
            return '<c r="' . $ref . '" s="' . $style . '"><v>' . $v . '</v></c>';
        }
        return '<c r="' . $ref . '" s="' . $style . '" t="inlineStr"><is><t xml:space="preserve">' . self::x((string)$v) . '</t></is></c>';
    }

    /** Returns the binary .xlsx file contents, or null when ZipArchive is unavailable. */
    public static function build(string $title, array $meta, array $headers, array $rows): ?string
    {
        if (!class_exists('ZipArchive')) {
            return null;
        }
        $xml = '';
        $r = 1;
        $xml .= '<row r="' . $r . '">' . self::cell(0, $r, $title, 1) . '</row>';
        foreach ($meta as $line) {
            $r++;
            $xml .= '<row r="' . $r . '">' . self::cell(0, $r, $line, 0) . '</row>';
        }
        $r += 2;
        $xml .= '<row r="' . $r . '">';
        foreach ($headers as $c => $h) {
            $xml .= self::cell($c, $r, $h, 2);
        }
        $xml .= '</row>';
        $widths = [];
        foreach ($headers as $c => $h) {
            $widths[$c] = mb_strlen((string)$h) + 4;
        }
        foreach ($rows as $row) {
            $r++;
            $xml .= '<row r="' . $r . '">';
            foreach ($headers as $c => $h) {
                $v = $row[$c] ?? '';
                $xml .= self::cell($c, $r, $v, 0);
                $widths[$c] = max($widths[$c], min(55, mb_strlen((string)$v) + 2));
            }
            $xml .= '</row>';
        }
        $cols = '';
        foreach ($widths as $c => $w) {
            $cols .= '<col min="' . ($c + 1) . '" max="' . ($c + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
        $sheet = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="' . $ns . '"><sheetViews><sheetView workbookViewId="0"/></sheetViews><cols>' . $cols . '</cols><sheetData>' . $xml . '</sheetData></worksheet>';

        $styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="' . $ns . '">'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="14"/><color rgb="FF0F172A"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF7C3AED"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles></styleSheet>';

        $tmp = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            return null;
        }
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="' . $ns . '" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', $styles);
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheet);
        $zip->close();
        $data = file_get_contents($tmp);
        @unlink($tmp);
        return $data === false ? null : $data;
    }

    /** Fallback when the zip extension is missing: an HTML table Excel can open as .xls */
    public static function htmlFallback(string $title, array $meta, array $headers, array $rows): string
    {
        $h = '<html><head><meta charset="utf-8"></head><body><h3>' . self::x($title) . '</h3>';
        foreach ($meta as $m) {
            $h .= '<div>' . self::x($m) . '</div>';
        }
        $h .= '<br><table border="1"><tr>';
        foreach ($headers as $c) {
            $h .= '<th style="background:#7c3aed;color:#fff">' . self::x((string)$c) . '</th>';
        }
        $h .= '</tr>';
        foreach ($rows as $r) {
            $h .= '<tr>';
            foreach ($headers as $i => $c) {
                $h .= '<td>' . self::x((string)($r[$i] ?? '')) . '</td>';
            }
            $h .= '</tr>';
        }
        return $h . '</table></body></html>';
    }
}
