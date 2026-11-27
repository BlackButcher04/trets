<?php

declare(strict_types=1);

namespace App\Support;

/**
 * SpreadsheetML 2003 workbook (.xls) - opens in Excel/LibreOffice without a
 * spreadsheet library dependency.
 */
final class Spreadsheet
{
    /**
     * @param  list<string>  $headers
     * @param  list<array<int, mixed>>  $rows
     */
    public static function download(string $filename, array $headers, array $rows): never
    {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        echo self::xml($headers, $rows);

        exit;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<int, mixed>>  $rows
     */
    private static function xml(array $headers, array $rows): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<?mso-application progid="Excel.Sheet"?>' . "\n";
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet"'
            . ' xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">';
        $xml .= '<Worksheet ss:Name="Export"><Table>';

        $xml .= self::row($headers, true);

        foreach ($rows as $row) {
            $xml .= self::row($row, false);
        }

        $xml .= '</Table></Worksheet></Workbook>';

        return $xml;
    }

    /**
     * @param  array<int, mixed>  $cells
     */
    private static function row(array $cells, bool $header): string
    {
        $xml = '<Row>';

        foreach ($cells as $cell) {
            $type = ! $header && is_numeric($cell) ? 'Number' : 'String';
            $value = htmlspecialchars((string) $cell, ENT_QUOTES | ENT_XML1, 'UTF-8');
            $xml .= '<Cell><Data ss:Type="' . $type . '">' . $value . '</Data></Cell>';
        }

        return $xml . '</Row>';
    }
}
