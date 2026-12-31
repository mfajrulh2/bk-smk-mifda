<?php

namespace App\Services;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class XlsxReader
{
    /**
     * Read rows from the first worksheet of an OOXML (.xlsx) file.
     * Uses only PHP's built-in ZipArchive and SimpleXML (no external Composer packages).
     *
     * @return array<int, array<int, string>>
     */
    public static function readRows(string $filePath): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk membaca file Excel (.xlsx).');
        }

        $zip = new ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel (.xlsx) tidak valid atau rusak.');
        }

        try {
            $sharedStrings = self::readSharedStrings($zip);
            $sheetPath = self::resolveFirstSheetPath($zip);
            $sheetXmlString = $zip->getFromName($sheetPath);

            if ($sheetXmlString === false) {
                throw new RuntimeException('Sheet pertama tidak ditemukan di dalam file Excel (.xlsx).');
            }

            $sheetXml = @simplexml_load_string($sheetXmlString);
            if ($sheetXml === false) {
                throw new RuntimeException('Gagal membaca struktur XML pada file Excel (.xlsx).');
            }

            $rows = [];
            if (!isset($sheetXml->sheetData->row)) {
                return [];
            }

            foreach ($sheetXml->sheetData->row as $row) {
                $rowData = [];
                $maxCol = -1;

                if (isset($row->c)) {
                    foreach ($row->c as $cell) {
                        $ref = (string) ($cell['r'] ?? '');
                        $colIndex = self::colIndexFromRef($ref, $maxCol + 1);
                        if ($colIndex > $maxCol) {
                            $maxCol = $colIndex;
                        }
                        $rowData[$colIndex] = self::extractCellValue($cell, $sharedStrings);
                    }
                }

                if ($maxCol >= 0) {
                    $normalized = [];
                    for ($i = 0; $i <= $maxCol; $i++) {
                        $normalized[] = $rowData[$i] ?? '';
                    }
                    $rows[] = $normalized;
                }
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    /**
     * @return array<int, string>
     */
    protected static function readSharedStrings(ZipArchive $zip): array
    {
        $xmlString = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlString === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlString);
        if ($xml === false) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
            } elseif (isset($si->r)) {
                $text = '';
                foreach ($si->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                $strings[] = $text;
            } else {
                $strings[] = '';
            }
        }

        return $strings;
    }

    protected static function resolveFirstSheetPath(ZipArchive $zip): string
    {
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXml !== false && $relsXml !== false) {
            $wb = @simplexml_load_string($workbookXml);
            $rels = @simplexml_load_string($relsXml);

            if ($wb !== false && $rels !== false && isset($wb->sheets->sheet[0])) {
                $rAttrs = $wb->sheets->sheet[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                $rId = (string) ($rAttrs['id'] ?? '');

                if ($rId !== '') {
                    foreach ($rels->Relationship as $rel) {
                        if ((string) ($rel['Id'] ?? '') === $rId) {
                            $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                            if (!str_starts_with($target, 'xl/')) {
                                $target = 'xl/' . $target;
                            }
                            if ($zip->locateName($target) !== false) {
                                return $target;
                            }
                        }
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /**
     * @param  array<int, string>  $sharedStrings
     */
    protected static function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) ($cell['t'] ?? '');

        if ($type === 's') {
            $idx = (int) ($cell->v ?? -1);
            return $sharedStrings[$idx] ?? '';
        }

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return (string) $cell->is->t;
            }
            if (isset($cell->is->r)) {
                $text = '';
                foreach ($cell->is->r as $run) {
                    $text .= (string) ($run->t ?? '');
                }
                return $text;
            }
            return '';
        }

        if ($type === 'str' || $type === 'b') {
            return (string) ($cell->v ?? '');
        }

        $raw = (string) ($cell->v ?? '');
        if ($raw === '') {
            return '';
        }

        // Convert numeric values stored by Excel in scientific notation (e.g. 6.9895347E+11)
        // back to full integer strings when they represent exact whole numbers.
        if (preg_match('/^\d+(\.\d+)?[eE]\+(\d+)$/', $raw, $m)) {
            $exp = (int) $m[2];
            $digits = isset($m[1]) ? strlen(ltrim($m[1], '.')) : 0;
            if ($digits <= $exp && $exp <= 20) {
                return self::expandScientificInteger($raw);
            }
        }

        return $raw;
    }

    protected static function expandScientificInteger(string $value): string
    {
        $parts = preg_split('/[eE]/', $value);
        if (!$parts || count($parts) !== 2) {
            return $value;
        }

        $mantissa = $parts[0];
        $exp = (int) $parts[1];

        $dotPos = strpos($mantissa, '.');
        if ($dotPos === false) {
            return $mantissa . str_repeat('0', max(0, $exp));
        }

        $decimals = substr($mantissa, $dotPos + 1);
        $intPart = substr($mantissa, 0, $dotPos);
        $needed = $exp - strlen($decimals);

        if ($needed >= 0) {
            return $intPart . $decimals . str_repeat('0', $needed);
        }

        return $value;
    }

    protected static function colIndexFromRef(string $ref, int $fallback): int
    {
        if (!preg_match('/^([A-Za-z]+)/', $ref, $matches)) {
            return $fallback;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $index = $index * 26 + (ord($letters[$i]) - 64);
        }

        return $index - 1;
    }
}
