<?php

namespace App\Services;

/**
 * Pure-PHP .xlsx (Office Open XML) generator using uncompressed ZIP (method 0).
 * Works without ext-zip or external spreadsheet dependencies.
 */
class SimpleXlsxWriter
{
    /**
     * @param  list<array{name: string, rows: list<list<int|float|string|null>>}>  $sheets
     */
    public static function build(array $sheets): string
    {
        $entries = [];

        $sheetFiles = [];
        $workbookSheets = [];
        $workbookRels = [];

        foreach (array_values($sheets) as $idx => $sheet) {
            $sheetNo = $idx + 1;
            $sheetPath = "xl/worksheets/sheet{$sheetNo}.xml";
            $sheetName = self::xml(mb_substr($sheet['name'], 0, 31));
            $sheetFiles[$sheetPath] = self::buildSheetXml($sheet['rows']);
            $workbookSheets[] = "<sheet name=\"{$sheetName}\" sheetId=\"{$sheetNo}\" r:id=\"rId{$sheetNo}\"/>";
            $workbookRels[] = "<Relationship Id=\"rId{$sheetNo}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$sheetNo}.xml\"/>";
        }

        $styleId = count($sheets) + 1;
        $workbookRels[] = "<Relationship Id=\"rId{$styleId}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles\" Target=\"styles.xml\"/>";

        $entries['[Content_Types].xml'] = self::buildContentTypesXml(count($sheets));
        $entries['_rels/.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
        $entries['xl/workbook.xml'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . implode('', $workbookSheets) . '</sheets></workbook>';
        $entries['xl/_rels/workbook.xml.rels'] = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . implode('', $workbookRels)
            . '</Relationships>';
        $entries['xl/styles.xml'] = self::buildStylesXml();

        foreach ($sheetFiles as $path => $xml) {
            $entries[$path] = $xml;
        }

        return self::buildZip($entries);
    }

    private static function buildContentTypesXml(int $sheetCount): string
    {
        $overrides = [
            '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>',
            '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>',
        ];
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides[] = "<Override PartName=\"/xl/worksheets/sheet{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . implode('', $overrides)
            . '</Types>';
    }

    private static function buildStylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF007774"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param  list<list<int|float|string|null>>  $rows
     */
    private static function buildSheetXml(array $rows): string
    {
        $rowXml = [];
        foreach (array_values($rows) as $rIdx => $row) {
            $rNum = $rIdx + 1;
            $style = $rIdx === 0 ? ' s="1"' : '';
            $cells = [];
            foreach (array_values($row) as $cIdx => $val) {
                $ref = self::colLetter($cIdx) . $rNum;
                if (is_int($val) || is_float($val)) {
                    $cells[] = "<c r=\"{$ref}\"{$style}><v>{$val}</v></c>";
                } else {
                    $str = self::xml((string) ($val ?? ''));
                    $cells[] = "<c r=\"{$ref}\" t=\"inlineStr\"{$style}><is><t>{$str}</t></is></c>";
                }
            }
            $rowXml[] = "<row r=\"{$rNum}\">" . implode('', $cells) . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . implode('', $rowXml) . '</sheetData>'
            . '</worksheet>';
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

    private static function xml(string $value): string
    {
        $clean = preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', $value) ?? '';

        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * @param  array<string, string>  $entries
     */
    private static function buildZip(array $entries): string
    {
        $data = '';
        $central = '';
        $offset = 0;
        $count = 0;

        foreach ($entries as $name => $content) {
            $crc = crc32($content);
            $len = strlen($content);
            $nameLen = strlen($name);

            $localHeader = pack('VvvvvvVVVvv', 0x04034b50, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0);
            $data .= $localHeader . $name . $content;

            $centralHeader = pack('VvvvvvvVVVvvvvvVV', 0x02014b50, 20, 20, 0, 0, 0, 0, $crc, $len, $len, $nameLen, 0, 0, 0, 0, 0, $offset);
            $central .= $centralHeader . $name;

            $offset += strlen($localHeader) + $nameLen + $len;
            $count++;
        }

        $eocd = pack('VvvvvVVv', 0x06054b50, 0, 0, $count, $count, strlen($central), $offset, 0);

        return $data . $central . $eocd;
    }
}
