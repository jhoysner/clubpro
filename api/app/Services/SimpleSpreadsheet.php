<?php

namespace App\Services;

use RuntimeException;
use ZipArchive;

/**
 * Generador ligero de archivos Excel (.xlsx) multi-hoja usando solo ZipArchive (sin dependencias externas).
 */
class SimpleSpreadsheet
{
    /** @param array<int, array<int, string|int|float|null>> $rows */
    public static function buildXlsx(array $rows, string $sheetName = 'Reporte'): string
    {
        return self::buildMultiSheetXlsx([
            ['name' => $sheetName, 'rows' => $rows],
        ]);
    }

    /** @param array<int, array{name:string, rows:array<int, array<int, string|int|float|null>>}> $sheets */
    public static function buildMultiSheetXlsx(array $sheets): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'cp_xlsx_');
        if ($tmp === false) {
            throw new RuntimeException('No se pudo crear el archivo temporal para el reporte Excel.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tmp);
            throw new RuntimeException('No se pudo generar el archivo Excel.');
        }

        $sheets = array_values($sheets);
        $contentOverrides = '';
        $workbookSheets = '';
        $workbookRels = '';
        $styleRelId = 'rId' . (count($sheets) + 1);

        foreach ($sheets as $i => $sheet) {
            $num = $i + 1;
            $cleanName = preg_replace('/[\\\\\/\?\*\[\]:]/', '', $sheet['name']) ?: "Hoja{$num}";
            $safeName = htmlspecialchars(mb_substr($cleanName, 0, 31), ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $contentOverrides .= '<Override PartName="/xl/worksheets/sheet' . $num . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $workbookSheets .= '<sheet name="' . $safeName . '" sheetId="' . $num . '" r:id="rId' . $num . '"/>';
            $workbookRels .= '<Relationship Id="rId' . $num . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $num . '.xml"/>';
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . $contentOverrides
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $workbookSheets . '</sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $workbookRels
            . '<Relationship Id="' . $styleRelId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE2E8F0"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>');

        foreach ($sheets as $i => $sheet) {
            $num = $i + 1;
            $sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

            foreach (array_values($sheet['rows']) as $rIdx => $row) {
                $rowNum = $rIdx + 1;
                $styleAttr = $rowNum === 1 ? ' s="1"' : '';
                $sheetXml .= '<row r="' . $rowNum . '">';
                foreach (array_values($row) as $cIdx => $val) {
                    if ($val === null || $val === '') {
                        continue;
                    }
                    $ref = self::colLetter($cIdx) . $rowNum;
                    if ((is_int($val) || is_float($val)) && $rowNum > 1) {
                        $sheetXml .= '<c r="' . $ref . '"' . $styleAttr . '><v>' . $val . '</v></c>';
                    } else {
                        $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        $sheetXml .= '<c r="' . $ref . '" t="inlineStr"' . $styleAttr . '><is><t>' . $escaped . '</t></is></c>';
                    }
                }
                $sheetXml .= '</row>';
            }
            $sheetXml .= '</sheetData></worksheet>';

            $zip->addFromString('xl/worksheets/sheet' . $num . '.xml', $sheetXml);
        }

        $zip->close();

        $binary = (string) file_get_contents($tmp);
        @unlink($tmp);

        return $binary;
    }

    private static function colLetter(int $index): string
    {
        $letter = '';
        $n = $index + 1;
        while ($n > 0) {
            $mod = ($n - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $n = intdiv($n - 1, 26);
        }

        return $letter;
    }
}
