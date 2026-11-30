<?php
/**
 * Reads the first worksheet of an .xlsx file without external libraries (ZipArchive + SimpleXML).
 * Returns rows as associative arrays keyed by the header row.
 */
final class XlsxReader
{
    public static function rows(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException("Cannot open spreadsheet: $path");
        }
        $shared = self::sharedStrings($zip);
        $sheetXml = $zip->getFromName(self::firstSheetPath($zip));
        $zip->close();
        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet not found in ' . basename($path));
        }

        $sheet = simplexml_load_string($sheetXml);
        $grid = [];
        foreach ($sheet->sheetData->row as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string)$c['r'];
                $col = self::columnIndex(preg_replace('/\d+/', '', $ref));
                $type = (string)$c['t'];
                if ($type === 's') {
                    $value = $shared[(int)$c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = self::text($c->is);
                } else {
                    $value = isset($c->v) ? (string)$c->v : null;
                    if ($value !== null && $type !== 'str' && is_numeric($value)) {
                        $value = $value + 0;          // int or float
                    }
                }
                $cells[$col] = $value;
            }
            if ($cells) {
                $grid[] = $cells;
            }
        }
        if (!$grid) {
            return [];
        }
        $header = array_map(fn($h) => trim((string)$h), array_shift($grid));
        $out = [];
        foreach ($grid as $cells) {
            $row = [];
            foreach ($header as $i => $name) {
                if ($name !== '') {
                    $v = $cells[$i] ?? null;
                    $row[$name] = ($v === '' ? null : $v);
                }
            }
            if (array_filter($row, fn($v) => $v !== null)) {
                $out[] = $row;
            }
        }
        return $out;
    }

    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }
        $out = [];
        foreach (simplexml_load_string($xml)->si as $si) {
            $out[] = self::text($si);
        }
        return $out;
    }

    /** Text of a string item (plain <t> or rich text <r><t>). */
    private static function text($node): string
    {
        if (isset($node->t)) {
            return (string)$node->t;
        }
        $s = '';
        foreach ($node->r as $r) {
            $s .= (string)$r->t;
        }
        return $s;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $wb = simplexml_load_string($zip->getFromName('xl/workbook.xml'));
        $rels = simplexml_load_string($zip->getFromName('xl/_rels/workbook.xml.rels'));
        $rid = (string)$wb->sheets->sheet[0]->attributes('r', true)->id;
        foreach ($rels->Relationship as $rel) {
            if ((string)$rel['Id'] === $rid) {
                $target = ltrim((string)$rel['Target'], '/');
                return strpos($target, 'xl/') === 0 ? $target : 'xl/' . $target;
            }
        }
        return 'xl/worksheets/sheet1.xml';
    }

    private static function columnIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }
        return $n - 1;
    }
}
