<?php

namespace App\Support;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca/penulis XLSX minimal (inline strings) tanpa dependensi eksternal.
 * Cukup untuk file impor/template datar satu header + baris data.
 */
class Xlsx
{
    /**
     * @return array<int, array{number: int, cells: array<int, string>}>
     */
    public static function readFirstSheet(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new RuntimeException('File Excel tidak dapat dibaca (bukan XLSX yang valid).');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $sheetPath = self::firstSheetPath($zip);
            $sheetXml = $zip->getFromName($sheetPath);

            if ($sheetXml === false) {
                throw new RuntimeException('Worksheet pertama tidak ditemukan di dalam file Excel.');
            }

            $sheet = self::loadXml($sheetXml);
            $rows = [];

            foreach ($sheet->xpath('//*[local-name()="sheetData"]/*[local-name()="row"]') ?: [] as $row) {
                $number = isset($row['r']) ? (int) $row['r'] : count($rows) + 1;
                $cells = [];
                $fallbackIndex = 0;

                foreach ($row->xpath('./*[local-name()="c"]') ?: [] as $cell) {
                    $ref = (string) $cell['r'];
                    $index = $ref !== '' ? self::columnIndex($ref) : $fallbackIndex;
                    $cells[$index] = self::cellValue($cell, $sharedStrings);
                    $fallbackIndex = $index + 1;
                }

                if ($cells === []) {
                    $rows[] = ['number' => $number, 'cells' => []];

                    continue;
                }

                ksort($cells);
                $width = max(array_keys($cells)) + 1;
                $rows[] = [
                    'number' => $number,
                    'cells'  => array_replace(array_fill(0, $width, ''), $cells),
                ];
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @param array<int, array{name: string, rows: array<int, array<int, mixed>>}> $sheets
     */
    public static function write(string $path, array $sheets): void
    {
        $zip = new ZipArchive();

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('File Excel sementara tidak dapat dibuat.');
        }

        try {
            $zip->addFromString('[Content_Types].xml', self::contentTypes(count($sheets)));
            $zip->addFromString('_rels/.rels', self::rootRels());
            $zip->addFromString('xl/workbook.xml', self::workbook($sheets));
            $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRels(count($sheets)));
            $zip->addFromString('xl/styles.xml', self::styles());

            foreach (array_values($sheets) as $index => $sheet) {
                $zip->addFromString(
                    'xl/worksheets/sheet' . ($index + 1) . '.xml',
                    self::worksheet($sheet['rows'] ?? [])
                );
            }
        } finally {
            $zip->close();
        }
    }

    private static function readSharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');

        if ($xml === false) {
            return [];
        }

        $shared = self::loadXml($xml);
        $strings = [];

        foreach ($shared->xpath('//*[local-name()="si"]') ?: [] as $si) {
            $strings[] = self::richText($si);
        }

        return $strings;
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relsXml !== false) {
            $workbook = self::loadXml($workbookXml);
            $rels = self::loadXml($relsXml);

            $sheet = ($workbook->xpath('//*[local-name()="sheet"]') ?: [])[0] ?? null;
            $rid = $sheet
                ? (string) $sheet->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id
                : '';

            foreach ($rels->xpath('//*[local-name()="Relationship"]') ?: [] as $rel) {
                if ((string) $rel['Id'] === $rid) {
                    $target = ltrim((string) $rel['Target'], '/');

                    return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function cellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) $cell['t'];

        if ($type === 'inlineStr') {
            return trim(self::richText($cell));
        }

        $raw = (string) $cell->v;

        if ($type === 's') {
            return trim($sharedStrings[(int) $raw] ?? '');
        }

        return trim($raw);
    }

    private static function richText(SimpleXMLElement $node): string
    {
        $text = '';

        foreach ($node->xpath('.//*[local-name()="t"]') ?: [] as $part) {
            $text .= (string) $part;
        }

        return $text;
    }

    private static function columnIndex(string $reference): int
    {
        $letters = preg_replace('/[^A-Z]/', '', strtoupper($reference));
        $index = 0;

        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    private static function columnName(int $index): string
    {
        $name = '';
        $index++;

        while ($index > 0) {
            $remainder = ($index - 1) % 26;
            $name = chr(65 + $remainder) . $name;
            $index = intdiv($index - 1, 26);
        }

        return $name;
    }

    private static function loadXml(string $xml): SimpleXMLElement
    {
        $previous = libxml_use_internal_errors(true);
        $parsed = simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if ($parsed === false) {
            throw new RuntimeException('Struktur XML di dalam file Excel tidak valid.');
        }

        return $parsed;
    }

    private static function contentTypes(int $sheetCount): string
    {
        $overrides = '';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" '
                . 'ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $overrides
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private static function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private static function workbook(array $sheets): string
    {
        $entries = '';

        foreach (array_values($sheets) as $index => $sheet) {
            $entries .= '<sheet name="' . self::attr($sheet['name'] ?? ('Sheet' . ($index + 1))) . '" '
                . 'sheetId="' . ($index + 1) . '" r:id="rId' . ($index + 1) . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $entries . '</sheets>'
            . '</workbook>';
    }

    private static function workbookRels(int $sheetCount): string
    {
        $rels = '';

        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" '
                . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" '
                . 'Target="worksheets/sheet' . $i . '.xml"/>';
        }

        $rels .= '<Relationship Id="rId' . ($sheetCount + 1) . '" '
            . 'Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" '
            . 'Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels . '</Relationships>';
    }

    private static function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    private static function worksheet(array $rows): string
    {
        $sheetData = '';
        $maxColumn = 1;

        foreach (array_values($rows) as $rowIndex => $row) {
            $rowNumber = $rowIndex + 1;
            $cells = '';
            $maxColumn = max($maxColumn, count($row));

            foreach (array_values($row) as $columnIndex => $value) {
                if ($value === null || $value === '') {
                    continue;
                }

                $ref = self::columnName($columnIndex) . $rowNumber;
                $style = $rowIndex === 0 ? ' s="1"' : '';

                if (is_int($value) || is_float($value)) {
                    $cells .= '<c r="' . $ref . '"' . $style . '><v>' . $value . '</v></c>';
                } else {
                    $cells .= '<c r="' . $ref . '"' . $style . ' t="inlineStr"><is><t>'
                        . self::text((string) $value) . '</t></is></c>';
                }
            }

            $sheetData .= '<row r="' . $rowNumber . '">' . $cells . '</row>';
        }

        $dimension = 'A1:' . self::columnName($maxColumn - 1) . max(1, count($rows));

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<dimension ref="' . $dimension . '"/>'
            . '<sheetData>' . $sheetData . '</sheetData>'
            . '</worksheet>';
    }

    private static function text(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function attr(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
