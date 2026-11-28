<?php

namespace App\Support\Exports;

use RuntimeException;
use Throwable;
use XMLWriter;
use ZipArchive;

final class XlsxWriter
{
    private const STYLE_DEFAULT = 0;

    private const STYLE_TITLE = 1;

    private const STYLE_HEADER = 2;

    private const STYLE_LABEL = 3;

    private const STYLE_NUMBER = 4;

    public function write(array $sheets): string
    {
        if ($sheets === []) {
            $sheets = [['name' => 'Datos', 'rows' => [], 'widths' => [24]]];
        }

        $usedNames = [];

        foreach ($sheets as &$sheet) {
            $sheet['name'] = $this->sheetName((string) ($sheet['name'] ?? 'Hoja'), $usedNames);
        }
        unset($sheet);

        $zipPath = tempnam(sys_get_temp_dir(), 'mb-lg-xlsx-');

        if ($zipPath === false) {
            throw new RuntimeException('No se pudo generar el archivo Excel.');
        }

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($zipPath);

            throw new RuntimeException('No se pudo generar el archivo Excel.');
        }

        $sheetFiles = [];

        try {
            $this->addPackageFiles($zip, $sheets);

            foreach ($sheets as $index => $sheet) {
                $sheetFile = $this->writeSheet($sheet['rows'] ?? [], (array) ($sheet['widths'] ?? []));
                $sheetFiles[] = $sheetFile;

                if (! $zip->addFile($sheetFile, 'xl/worksheets/sheet'.($index + 1).'.xml')) {
                    throw new RuntimeException('No se pudo agregar una hoja al archivo Excel.');
                }
            }

            if (! $zip->close()) {
                throw new RuntimeException('No se pudo finalizar el archivo Excel.');
            }

            return $zipPath;
        } catch (Throwable $exception) {
            @$zip->close();
            @unlink($zipPath);

            throw new RuntimeException('No se pudo generar el archivo Excel.', 0, $exception);
        } finally {
            foreach ($sheetFiles as $sheetFile) {
                @unlink($sheetFile);
            }
        }
    }

    private function addPackageFiles(ZipArchive $zip, array $sheets): void
    {
        $sheetOverrides = '';
        $sheetRelationships = '';
        $workbookSheets = '';

        foreach ($sheets as $index => $sheet) {
            $number = $index + 1;
            $name = htmlspecialchars((string) $sheet['name'], ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetOverrides .= '<Override PartName="/xl/worksheets/sheet'.$number.'.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetRelationships .= '<Relationship Id="rId'.$number.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet'.$number.'.xml"/>';
            $workbookSheets .= '<sheet name="'.$name.'" sheetId="'.$number.'" r:id="rId'.$number.'"/>';
        }

        $stylesId = count($sheets) + 1;
        $contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            .$sheetOverrides
            .'</Types>';

        $rootRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>';

        $workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets>'.$workbookSheets.'</sheets>'
            .'</workbook>';

        $workbookRelationships = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .$sheetRelationships
            .'<Relationship Id="rId'.$stylesId.'" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            .'</Relationships>';

        $files = [
            '[Content_Types].xml' => $contentTypes,
            '_rels/.rels' => $rootRelationships,
            'xl/workbook.xml' => $workbook,
            'xl/_rels/workbook.xml.rels' => $workbookRelationships,
            'xl/styles.xml' => $this->stylesXml(),
        ];

        foreach ($files as $path => $contents) {
            if (! $zip->addFromString($path, $contents)) {
                throw new RuntimeException('No se pudo agregar información al archivo Excel.');
            }
        }
    }

    private function writeSheet(iterable $rows, array $widths): string
    {
        $path = tempnam(sys_get_temp_dir(), 'mb-lg-sheet-');

        if ($path === false) {
            throw new RuntimeException('No se pudo generar una hoja del archivo Excel.');
        }

        $writer = new XMLWriter;

        if (! $writer->openURI($path)) {
            @unlink($path);

            throw new RuntimeException('No se pudo generar una hoja del archivo Excel.');
        }

        $writer->startDocument('1.0', 'UTF-8', 'yes');
        $writer->startElement('worksheet');
        $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        $writer->startElement('sheetViews');
        $writer->startElement('sheetView');
        $writer->writeAttribute('showGridLines', '0');
        $writer->writeAttribute('workbookViewId', '0');
        $writer->endElement();
        $writer->endElement();

        $writer->startElement('sheetFormatPr');
        $writer->writeAttribute('defaultRowHeight', '15');
        $writer->endElement();

        if ($widths !== []) {
            $writer->startElement('cols');

            foreach (array_values($widths) as $index => $width) {
                $writer->startElement('col');
                $writer->writeAttribute('min', (string) ($index + 1));
                $writer->writeAttribute('max', (string) ($index + 1));
                $writer->writeAttribute('width', (string) max(8, min(60, (int) $width)));
                $writer->writeAttribute('customWidth', '1');
                $writer->endElement();
            }

            $writer->endElement();
        }

        $writer->startElement('sheetData');

        $rowNumber = 0;

        foreach ($rows as $row) {
            $rowNumber++;
            $normalized = $this->normalizeRow($row);
            $style = $normalized['style'];

            $writer->startElement('row');
            $writer->writeAttribute('r', (string) $rowNumber);

            foreach (array_values($normalized['values']) as $columnIndex => $value) {
                $this->writeCell($writer, $rowNumber, $columnIndex + 1, $value, $style);
            }

            $writer->endElement();
        }

        $writer->endElement();
        $writer->endElement();
        $writer->endDocument();
        $writer->flush();

        return $path;
    }

    private function normalizeRow(mixed $row): array
    {
        if (! is_array($row)) {
            return ['values' => [], 'style' => 'default'];
        }

        if (array_key_exists('values', $row)) {
            return [
                'values' => (array) $row['values'],
                'style' => (string) ($row['style'] ?? 'default'),
            ];
        }

        return ['values' => array_values($row), 'style' => 'default'];
    }

    private function writeCell(XMLWriter $writer, int $row, int $column, mixed $value, string $rowStyle): void
    {
        $reference = $this->columnName($column).$row;
        $style = $this->cellStyle($rowStyle, $value);

        $writer->startElement('c');
        $writer->writeAttribute('r', $reference);
        $writer->writeAttribute('s', (string) $style);

        if (is_int($value) || is_float($value)) {
            $writer->writeAttribute('t', 'n');
            $writer->writeElement('v', (string) $value);
        } else {
            $writer->writeAttribute('t', 'inlineStr');
            $writer->startElement('is');
            $writer->startElement('t');
            $writer->writeAttribute('xml:space', 'preserve');
            $writer->text(SafeCellValue::text($value));
            $writer->endElement();
            $writer->endElement();
        }

        $writer->endElement();
    }

    private function cellStyle(string $rowStyle, mixed $value): int
    {
        return match ($rowStyle) {
            'title' => self::STYLE_TITLE,
            'header' => self::STYLE_HEADER,
            'label' => self::STYLE_LABEL,
            default => is_int($value) || is_float($value) ? self::STYLE_NUMBER : self::STYLE_DEFAULT,
        };
    }

    private function columnName(int $column): string
    {
        $name = '';

        while ($column > 0) {
            $column--;
            $name = chr(65 + ($column % 26)).$name;
            $column = intdiv($column, 26);
        }

        return $name;
    }

    private function sheetName(string $name, array &$used): string
    {
        $clean = preg_replace('/[\\\\\/?*\[\]:]/', ' ', $name) ?? 'Hoja';
        $clean = trim(substr($clean, 0, 31));

        if ($clean === '') {
            $clean = 'Hoja';
        }

        if (! isset($used[$clean])) {
            $used[$clean] = true;

            return $clean;
        }

        $suffix = 2;

        while (isset($used[$clean.' ('.$suffix.')'])) {
            $suffix++;
        }

        $candidate = substr($clean, 0, 28).' ('.$suffix.')';
        $used[$candidate] = true;

        return $candidate;
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            .'<numFmts count="1"><numFmt numFmtId="164" formatCode="#,##0"/></numFmts>'
            .'<fonts count="3">'
            .'<font><sz val="11"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="14"/><color rgb="FF111827"/><name val="Calibri"/></font>'
            .'<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            .'</fonts>'
            .'<fills count="3">'
            .'<fill><patternFill patternType="none"/></fill>'
            .'<fill><patternFill patternType="gray125"/></fill>'
            .'<fill><patternFill patternType="solid"><fgColor rgb="FF1F2937"/><bgColor indexed="64"/></patternFill></fill>'
            .'</fills>'
            .'<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            .'<cellXfs count="5">'
            .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="0" fontId="2" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/>'
            .'<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            .'<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            .'</cellXfs>'
            .'<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            .'<dxfs count="0"/>'
            .'<tableStyles count="0" defaultTableStyle="TableStyleMedium2" defaultPivotStyle="PivotStyleLight16"/>'
            .'</styleSheet>';
    }
}
