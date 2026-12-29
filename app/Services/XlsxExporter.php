<?php

namespace App\Services;

use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use ZipArchive;

class XlsxExporter
{
    /**
     * Build a genuine OOXML Microsoft Excel (.xlsx) file and stream it for download.
     * Uses only PHP's built-in ZipArchive so no external Composer packages are required.
     *
     * @param  string  $filename  File name ending with .xlsx
     * @param  string  $sheetName Worksheet tab title
     * @param  array<int, string>  $titleLines  Merged title/header lines placed above the table
     * @param  array<int, string>  $headers     Table column headers
     * @param  array<int, array<int, mixed>>  $rows  Table body rows
     * @param  array<int, int|float>  $colWidths  Optional explicit column widths (1-based or 0-based)
     * @param  string|null  $footerNote  Optional note row below the table
     */
    public static function download(
        string $filename,
        string $sheetName,
        array $titleLines,
        array $headers,
        array $rows,
        array $colWidths = [],
        ?string $footerNote = null
    ): BinaryFileResponse {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive diperlukan untuk ekspor Excel (.xlsx).');
        }

        if (!str_ends_with(strtolower($filename), '.xlsx')) {
            $filename .= '.xlsx';
        }

        $safeSheetName = self::sanitizeSheetName($sheetName);
        $tempFile = tempnam(sys_get_temp_dir(), 'xlsx_');
        if ($tempFile === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk ekspor Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tempFile, ZipArchive::OVERWRITE | ZipArchive::CREATE) !== true) {
            @unlink($tempFile);
            throw new RuntimeException('Gagal membuat arsip Excel (.xlsx).');
        }

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml());
        $zip->addFromString('_rels/.rels', self::relsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($safeSheetName));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml());
        $zip->addFromString('xl/styles.xml', self::stylesXml());
        $zip->addFromString(
            'xl/worksheets/sheet1.xml',
            self::worksheetXml($titleLines, $headers, $rows, $colWidths, $footerNote)
        );
        $zip->close();

        return response()->download($tempFile, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'max-age=0',
        ])->deleteFileAfterSend(true);
    }

    protected static function sanitizeSheetName(string $name): string
    {
        $clean = preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $name) ?? 'Sheet1';
        $clean = trim($clean);
        if ($clean === '') {
            return 'Sheet1';
        }
        return mb_substr($clean, 0, 31);
    }

    protected static function xmlEscape(string $value): string
    {
        // Strip invalid XML 1.0 control characters
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    protected static function columnLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - 1, 26);
        }
        return $letter;
    }

    protected static function contentTypesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    protected static function relsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    protected static function workbookXml(string $sheetName): string
    {
        $escaped = self::xmlEscape($sheetName);
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . "<sheet name=\"{$escaped}\" sheetId=\"1\" r:id=\"rId1\"/>"
            . '</sheets>'
            . '</workbook>';
    }

    protected static function workbookRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    /**
     * Style indices:
     * 0 = Default regular
     * 1 = Title line bold centered 13pt
     * 2 = Subtitle line regular/bold centered 10pt
     * 3 = Table Header (white bold, emerald/slate fill, centered, bordered)
     * 4 = Data cell text (left, bordered, wrap)
     * 5 = Data cell centered (bordered)
     * 6 = Data cell zebra text (left, subtle gray fill, bordered, wrap)
     * 7 = Data cell zebra centered (subtle gray fill, bordered)
     * 8 = Footer note italic 9pt
     */
    protected static function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="5">'
            . '<font><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF475569"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="4">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F172A"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF8FAFC"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="9">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="4" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    protected static function worksheetXml(
        array $titleLines,
        array $headers,
        array $rows,
        array $colWidths,
        ?string $footerNote
    ): string {
        $numCols = max(1, count($headers));
        $lastCol = self::columnLetter($numCols - 1);

        // Compute automatic column widths if not explicitly specified
        $computedWidths = [];
        for ($c = 0; $c < $numCols; $c++) {
            if (isset($colWidths[$c])) {
                $computedWidths[$c] = (float) $colWidths[$c];
                continue;
            }
            $maxLen = mb_strlen((string) ($headers[$c] ?? ''));
            foreach ($rows as $row) {
                $val = (string) ($row[$c] ?? '');
                $len = mb_strlen($val);
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }
            $computedWidths[$c] = max(5.5, min(48, $maxLen + 3.5));
        }

        $colsXml = '<cols>';
        foreach ($computedWidths as $idx => $width) {
            $colNum = $idx + 1;
            $w = number_format($width, 2, '.', '');
            $colsXml .= "<col min=\"{$colNum}\" max=\"{$colNum}\" width=\"{$w}\" customWidth=\"1\"/>";
        }
        $colsXml .= '</cols>';

        $sheetData = '<sheetData>';
        $mergeCells = [];
        $currentRow = 1;

        // Title lines
        foreach ($titleLines as $idx => $line) {
            $style = $idx === 0 ? 1 : 2;
            $height = $idx === 0 ? 24 : 18;
            $escaped = self::xmlEscape((string) $line);
            $sheetData .= "<row r=\"{$currentRow}\" ht=\"{$height}\" customHeight=\"1\">";
            $sheetData .= "<c r=\"A{$currentRow}\" s=\"{$style}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
            $sheetData .= '</row>';
            if ($numCols > 1) {
                $mergeCells[] = "A{$currentRow}:{$lastCol}{$currentRow}";
            }
            $currentRow++;
        }

        // Blank spacer row after title
        if (!empty($titleLines)) {
            $sheetData .= "<row r=\"{$currentRow}\" ht=\"10\" customHeight=\"1\"/>";
            $currentRow++;
        }

        // Header row
        $sheetData .= "<row r=\"{$currentRow}\" ht=\"26\" customHeight=\"1\">";
        foreach ($headers as $cIdx => $header) {
            $ref = self::columnLetter($cIdx) . $currentRow;
            $escaped = self::xmlEscape((string) $header);
            $sheetData .= "<c r=\"{$ref}\" s=\"3\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
        }
        $sheetData .= '</row>';
        $currentRow++;

        // Body rows
        foreach ($rows as $rIdx => $row) {
            $isZebra = ($rIdx % 2) === 1;
            $sheetData .= "<row r=\"{$currentRow}\" ht=\"19\">";
            for ($cIdx = 0; $cIdx < $numCols; $cIdx++) {
                $ref = self::columnLetter($cIdx) . $currentRow;
                $val = $row[$cIdx] ?? '';

                $isNumeric = (is_int($val) || is_float($val));
                if ($isNumeric) {
                    $style = $isZebra ? 7 : 5;
                    $sheetData .= "<c r=\"{$ref}\" s=\"{$style}\"><v>{$val}</v></c>";
                } else {
                    $strVal = (string) $val;
                    // Center short values (like No, L/P, H/S/I/A codes, %)
                    $centerCell = mb_strlen($strVal) <= 5 || str_ends_with($strVal, '%');
                    $style = $isZebra
                        ? ($centerCell ? 7 : 6)
                        : ($centerCell ? 5 : 4);
                    $escaped = self::xmlEscape($strVal);
                    $sheetData .= "<c r=\"{$ref}\" s=\"{$style}\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escaped}</t></is></c>";
                }
            }
            $sheetData .= '</row>';
            $currentRow++;
        }

        // Optional footer note
        if ($footerNote !== null && $footerNote !== '') {
            $sheetData .= "<row r=\"{$currentRow}\" ht=\"8\" customHeight=\"1\"/>";
            $currentRow++;
            $escapedNote = self::xmlEscape($footerNote);
            $sheetData .= "<row r=\"{$currentRow}\" ht=\"18\">";
            $sheetData .= "<c r=\"A{$currentRow}\" s=\"8\" t=\"inlineStr\"><is><t xml:space=\"preserve\">{$escapedNote}</t></is></c>";
            $sheetData .= '</row>';
            if ($numCols > 1) {
                $mergeCells[] = "A{$currentRow}:{$lastCol}{$currentRow}";
            }
        }

        $sheetData .= '</sheetData>';

        $mergeXml = '';
        if (!empty($mergeCells)) {
            $mergeXml = '<mergeCells count="' . count($mergeCells) . '">';
            foreach ($mergeCells as $m) {
                $mergeXml .= "<mergeCell ref=\"{$m}\"/>";
            }
            $mergeXml .= '</mergeCells>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"/></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . $sheetData
            . $mergeXml
            . '<pageSetup orientation="landscape" fitToWidth="1" fitToHeight="0"/>'
            . '</worksheet>';
    }
}
