<?php

namespace App\Exports;

use App\Exports\Concerns\FormatsReportSheet;
use App\Models\Obat;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;

class ObatExport implements FromCollection, WithHeadings, WithMapping, WithEvents, WithTitle
{
    use FormatsReportSheet;

    private int $rowNumber = 0;

    public function collection(): Enumerable
    {
        return Obat::all();
    }

    public function headings(): array
    {
        return ['No', 'Nama Obat', 'Kemasan', 'Stok', 'Harga (Rp)'];
    }

    public function map(mixed $row): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $row->nama_obat,
            $row->kemasan,
            (int) $row->stok,
            (int) $row->harga,
        ];
    }

    public function title(): string
    {
        return 'Data Obat';
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestRow());
                $this->formatReportSheet($sheet, ['A', 'D'], ['E']);
                if ($lastRow > 1) {
                    $sheet->getStyle("E2:E{$lastRow}")->getNumberFormat()->setFormatCode('"Rp" #,##0');
                }
            },
        ];
    }
}
