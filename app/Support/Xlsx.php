<?php

namespace App\Support;

use PharData;
use Phar;

/** Generador mínimo de .xlsx (usa PharData, no requiere la extensión zip). */
class Xlsx
{
    public static function download(string $name, array $headers, iterable $rows)
    {
        $xml = fn ($v) => htmlspecialchars(preg_replace('/[^\P{C}\t\n\r]/u', '', (string) $v), ENT_XML1 | ENT_QUOTES, 'UTF-8');
        $cell = function ($v, int $style = 0) use ($xml) {
            if (is_int($v) || is_float($v)) {
                return '<c s="'.($style ?: (is_float($v) ? 2 : 0)).'"><v>'.$v.'</v></c>';
            }

            // Texto en línea: Excel nunca lo interpreta como fórmula.
            return '<c t="inlineStr" s="'.$style.'"><is><t xml:space="preserve">'.$xml($v).'</t></is></c>';
        };
        $data = '<row>'.implode('', array_map(fn ($h) => $cell($h, 1), $headers)).'</row>';
        foreach ($rows as $row) {
            $data .= '<row>'.implode('', array_map(fn ($v) => $cell($v), array_values($row))).'</row>';
        }
        $ns = 'http://schemas.openxmlformats.org';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $files = [
            '[Content_Types].xml' => "<Types xmlns=\"$ns/package/2006/content-types\"><Default Extension=\"rels\" ContentType=\"application/vnd.openxmlformats-package.relationships+xml\"/><Default Extension=\"xml\" ContentType=\"application/xml\"/><Override PartName=\"/xl/workbook.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml\"/><Override PartName=\"/xl/worksheets/sheet1.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/><Override PartName=\"/xl/styles.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml\"/></Types>",
            '_rels/.rels' => "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/officeDocument\" Target=\"xl/workbook.xml\"/></Relationships>",
            'xl/workbook.xml' => "<workbook xmlns=\"$ns/spreadsheetml/2006/main\" xmlns:r=\"$ns/officeDocument/2006/relationships\"><sheets><sheet name=\"Datos\" sheetId=\"1\" r:id=\"rId1\"/></sheets></workbook>",
            'xl/_rels/workbook.xml.rels' => "<Relationships xmlns=\"$ns/package/2006/relationships\"><Relationship Id=\"rId1\" Type=\"$ns/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet1.xml\"/><Relationship Id=\"rId2\" Type=\"$ns/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/></Relationships>",
            'xl/styles.xml' => "<styleSheet xmlns=\"$ns/spreadsheetml/2006/main\"><fonts count=\"2\"><font><sz val=\"11\"/><name val=\"Calibri\"/></font><font><b/><sz val=\"11\"/><name val=\"Calibri\"/></font></fonts><fills count=\"2\"><fill><patternFill patternType=\"none\"/></fill><fill><patternFill patternType=\"gray125\"/></fill></fills><borders count=\"1\"><border/></borders><cellStyleXfs count=\"1\"><xf/></cellStyleXfs><cellXfs count=\"3\"><xf/><xf fontId=\"1\" applyFont=\"1\"/><xf numFmtId=\"4\" applyNumberFormat=\"1\"/></cellXfs></styleSheet>",
            'xl/worksheets/sheet1.xml' => "<worksheet xmlns=\"$ns/spreadsheetml/2006/main\"><sheetViews><sheetView workbookViewId=\"0\"><pane ySplit=\"1\" topLeftCell=\"A2\" state=\"frozen\"/></sheetView></sheetViews><sheetFormatPr defaultRowHeight=\"15\"/><cols><col min=\"1\" max=\"".count($headers)."\" width=\"22\" customWidth=\"1\"/></cols><sheetData>$data</sheetData></worksheet>",
        ];
        $path = storage_path('app/export-'.bin2hex(random_bytes(8)).'.zip');
        $zip = new PharData($path, 0, null, Phar::ZIP);
        foreach ($files as $file => $content) {
            $zip->addFromString($file, $head.$content);
        }
        unset($zip);

        return response()->download($path, $name.'-'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }
}