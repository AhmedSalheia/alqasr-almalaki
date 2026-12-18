<?php

namespace App\Support\Export;

/**
 * A small Excel (.xlsx) writer: sheets of rows with text and numbers, bold headers,
 * money format, column widths, right-to-left sheets and a frozen header row.
 *
 * Pure PHP (it writes the zip itself), so it needs no extension on the phone.
 */
class Xlsx
{
    public const PLAIN = 0;

    public const HEADER = 1;

    public const MONEY = 2;

    public const TOTAL_LABEL = 3;

    public const TOTAL_MONEY = 4;

    public const TITLE = 5;

    /** @var array<int, array{name:string, rows:array, widths:array, rtl:bool, freeze:int}> */
    protected array $sheets = [];

    /**
     * @param  array<int, array<int, mixed>>  $rows  each cell: string|int|float|null, or [value, style]
     * @param  array<int, float>  $widths  column widths in characters
     * @param  int  $freezeRows  rows to keep visible at the top
     */
    public function addSheet(string $name, array $rows, array $widths = [], bool $rtl = true, int $freezeRows = 0): static
    {
        $name = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $name), 0, 31) ?: 'Sheet'.(count($this->sheets) + 1);
        $this->sheets[] = ['name' => $name, 'rows' => $rows, 'widths' => $widths, 'rtl' => $rtl, 'freeze' => $freezeRows];

        return $this;
    }

    public function output(): string
    {
        $files = [
            '[Content_Types].xml' => $this->contentTypes(),
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>',
            'xl/workbook.xml' => $this->workbook(),
            'xl/_rels/workbook.xml.rels' => $this->workbookRels(),
            'xl/styles.xml' => $this->styles(),
        ];
        foreach ($this->sheets as $i => $sheet) {
            $files['xl/worksheets/sheet'.($i + 1).'.xml'] = $this->sheet($sheet);
        }

        return static::zip($files);
    }

    protected function contentTypes(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>';
        foreach ($this->sheets as $i => $_) {
            $x .= '<Override PartName="/xl/worksheets/sheet'.($i + 1).'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return $x.'</Types>';
    }

    protected function workbook(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>';
        foreach ($this->sheets as $i => $s) {
            $x .= '<sheet name="'.static::esc($s['name']).'" sheetId="'.($i + 1).'" r:id="rId'.($i + 1).'"/>';
        }

        return $x.'</sheets></workbook>';
    }

    protected function workbookRels(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
        foreach ($this->sheets as $i => $_) {
            $x .= '<Relationship Id="rId'.($i + 1).'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.($i + 1).'.xml"/>';
        }
        $n = count($this->sheets) + 1;

        return $x.'<Relationship Id="rId'.$n.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>';
    }

    /** Navy/gold header, ₪ money format, bold totals, big title. */
    protected function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0.00 &quot;₪&quot;"/></numFmts>'
            .'<fonts count="4"><font><sz val="11"/><name val="Arial"/></font><font><b/><sz val="11"/><color rgb="FFF3D88F"/><name val="Arial"/></font><font><b/><sz val="11"/><name val="Arial"/></font><font><b/><sz val="14"/><color rgb="FF0C1A2D"/><name val="Arial"/></font></fonts>'
            .'<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0C1A2D"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFBF3E0"/></patternFill></fill></fills>'
            .'<borders count="2"><border/><border><top style="thin"><color rgb="FFC07C0C"/></top><bottom style="thin"><color rgb="FFC07C0C"/></bottom></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="6">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="164" fontId="2" fillId="3" borderId="1" xfId="0" applyNumberFormat="1" applyFont="1" applyFill="1" applyBorder="1"/>'
            .'<xf numFmtId="0" fontId="3" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'</cellXfs></styleSheet>';
    }

    protected function sheet(array $s): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">';
        $x .= '<sheetViews><sheetView workbookViewId="0"'.($s['rtl'] ? ' rightToLeft="1"' : '').'>';
        if ($s['freeze'] > 0) {
            $x .= '<pane ySplit="'.$s['freeze'].'" topLeftCell="A'.($s['freeze'] + 1).'" activePane="bottomLeft" state="frozen"/>';
        }
        $x .= '</sheetView></sheetViews>';
        if ($s['widths']) {
            $x .= '<cols>';
            foreach (array_values($s['widths']) as $i => $w) {
                $x .= '<col min="'.($i + 1).'" max="'.($i + 1).'" width="'.(float) $w.'" customWidth="1"/>';
            }
            $x .= '</cols>';
        }
        $x .= '<sheetData>';
        foreach (array_values($s['rows']) as $r => $row) {
            $x .= '<row r="'.($r + 1).'">';
            foreach (array_values($row) as $c => $cell) {
                [$value, $style] = is_array($cell) ? [$cell[0] ?? null, (int) ($cell[1] ?? 0)] : [$cell, 0];
                if ($value === null || $value === '') {
                    $x .= $style ? '<c r="'.static::ref($c, $r).'" s="'.$style.'"/>' : '';

                    continue;
                }
                $attr = 'r="'.static::ref($c, $r).'"'.($style ? ' s="'.$style.'"' : '');
                if (is_int($value) || is_float($value)) {
                    $x .= '<c '.$attr.'><v>'.(is_float($value) ? rtrim(rtrim(sprintf('%.6F', $value), '0'), '.') : $value).'</v></c>';
                } else {
                    $x .= '<c '.$attr.' t="inlineStr"><is><t xml:space="preserve">'.static::esc((string) $value).'</t></is></c>';
                }
            }
            $x .= '</row>';
        }

        return $x.'</sheetData></worksheet>';
    }

    protected static function ref(int $col, int $row): string
    {
        $letters = '';
        for ($n = $col + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $letters = chr(65 + ($n - 1) % 26).$letters;
        }

        return $letters.($row + 1);
    }

    protected static function esc(string $s): string
    {
        // Drop characters XML does not allow, then escape.
        $s = (string) preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $s);

        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    /**
     * A zip archive with "stored" (uncompressed) entries — valid for .xlsx and needs no zlib/zip extension.
     *
     * @param  array<string, string>  $files
     */
    public static function zip(array $files): string
    {
        $data = '';
        $central = '';
        [$time, $date] = static::dosTime(time());
        foreach ($files as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $offset = strlen($data);
            $header = pack('vvvvvVVVvv', 20, 0x0800, 0, $time, $date, $crc, $len, $len, strlen($name), 0);
            $data .= pack('V', 0x04034B50).$header.$name.$content;
            $central .= pack('V', 0x02014B50).pack('vvvvvvVVVvvvvvVV', 20, 20, 0x0800, 0, $time, $date, $crc, $len, $len, strlen($name), 0, 0, 0, 0, 0, $offset).$name;
        }
        $end = pack('V', 0x06054B50).pack('vvvvVVv', 0, 0, count($files), count($files), strlen($central), strlen($data), 0);

        return $data.$central.$end;
    }

    /** @return array{0:int, 1:int} */
    protected static function dosTime(int $ts): array
    {
        $d = getdate($ts);

        return [
            ($d['hours'] << 11) | ($d['minutes'] << 5) | intdiv($d['seconds'], 2),
            (($d['year'] - 1980) << 9) | ($d['mon'] << 5) | $d['mday'],
        ];
    }
}
