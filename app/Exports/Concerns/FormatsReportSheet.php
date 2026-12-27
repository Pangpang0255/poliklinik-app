<?php

namespace App\Exports\Concerns;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

trait FormatsReportSheet
{
    /**
     * Format report cells as a printable range, without creating an Excel table or filters.
     *
     * @param array<int, string> $centerColumns
     * @param array<int, string> $rightColumns
     */
    protected function formatReportSheet(Worksheet $sheet, array $centerColumns = [], array $rightColumns = []): void
    {
        $lastColumn = $sheet->getHighestColumn();
        $lastRow = max(1, $sheet->getHighestRow());
        $tableRange = "A1:{$lastColumn}{$lastRow}";
        $columnCount = Coordinate::columnIndexFromString($lastColumn);

        for ($column = 1; $column <= $columnCount; $column++) {
            $columnLetter = Coordinate::stringFromColumnIndex($column);
            $longestLine = 0;

            for ($row = 1; $row <= $lastRow; $row++) {
                $value = (string) $sheet->getCell($columnLetter . $row)->getFormattedValue();
                foreach (preg_split('/\r\n|\r|\n/', $value) ?: [''] as $line) {
                    $length = function_exists('mb_strlen') ? mb_strlen($line) : strlen($line);
                    $longestLine = max($longestLine, $length);
                }
            }

            $width = min(42, max(10, (int) ceil($longestLine * 1.1 + 2)));
            $dimension = $sheet->getColumnDimension($columnLetter);
            $dimension->setAutoSize(false);
            $dimension->setWidth($width);
        }

        $sheet->freezePane('A2');
        $sheet->getStyle($tableRange)->applyFromArray([
            'alignment' => [
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'D1D5DB'],
                ],
            ],
        ]);
        $sheet->getStyle("A1:{$lastColumn}1")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '2D4499']],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        if ($lastRow > 1) {
            foreach ($centerColumns as $column) {
                $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
            foreach ($rightColumns as $column) {
                $sheet->getStyle("{$column}2:{$column}{$lastRow}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            }
            for ($row = 2; $row <= $lastRow; $row++) {
                $sheet->getRowDimension($row)->setRowHeight(-1);
            }
        }

        $pageSetup = $sheet->getPageSetup();
        $pageSetup->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $pageSetup->setPaperSize(PageSetup::PAPERSIZE_A4);
        $pageSetup->setFitToPage(true);
        $pageSetup->setFitToWidth(1);
        $pageSetup->setFitToHeight(0);
        $pageSetup->setPrintArea($tableRange);
        $pageSetup->setRowsToRepeatAtTopByStartAndEnd(1, 1);
        $pageSetup->setHorizontalCentered(true);

        $margins = $sheet->getPageMargins();
        $margins->setTop(0.4);
        $margins->setRight(0.35);
        $margins->setBottom(0.4);
        $margins->setLeft(0.35);
    }
}
