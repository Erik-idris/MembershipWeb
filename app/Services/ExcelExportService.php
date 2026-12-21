<?php

namespace App\Services;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

class ExcelExportService
{
    public static function download(string $filename, array $headers, array $dataRows)
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'xlsx_');
        $writer  = new Writer();
        $writer->openToFile($tmpPath);

        $headerStyle = (new Style())->setFontBold();
        $writer->addRow(Row::fromValues($headers, $headerStyle));

        foreach ($dataRows as $r) {
            $writer->addRow(Row::fromValues(array_values((array) $r)));
        }
        $writer->close();

        return response()->download($tmpPath, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend(true);
    }
}
