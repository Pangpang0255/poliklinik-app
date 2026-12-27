<?php

namespace App\Exports;

use App\Exports\Concerns\FormatsReportSheet;
use App\Models\User;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;

class DokterExport extends DefaultValueBinder implements FromCollection, WithHeadings, WithMapping, WithCustomValueBinder, WithEvents, WithTitle
{
    use FormatsReportSheet;

    private int $rowNumber = 0;

    public function collection(): Enumerable
    {
        return User::where('role', 'dokter')->with('poli')->get();
    }

    public function headings(): array
    {
        return ['No', 'Nama Dokter', 'Email', 'No. HP', 'No. KTP', 'Poli', 'Alamat'];
    }

    public function map(mixed $row): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $row->nama,
            $row->email,
            (string) ($row->no_hp ?? ''),
            (string) ($row->no_ktp ?? ''),
            optional($row->poli)->nama_poli ?? '-',
            $row->alamat,
        ];
    }

    public function title(): string
    {
        return 'Data Dokter';
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (in_array($cell->getColumn(), ['D', 'E'], true) && $cell->getRow() > 1) {
            $cell->setValueExplicit((string) ($value ?? ''), DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event): void {
                $sheet = $event->sheet->getDelegate();
                $lastRow = max(1, $sheet->getHighestRow());
                $this->formatReportSheet($sheet, ['A', 'D', 'E']);

                if ($lastRow > 1) {
                    $sheet->getStyle("D2:E{$lastRow}")->getNumberFormat()->setFormatCode('@');
                }
            },
        ];
    }
}
