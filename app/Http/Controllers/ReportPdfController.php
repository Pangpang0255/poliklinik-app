<?php

namespace App\Http\Controllers;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;

class ReportPdfController extends Controller
{
    public function dokter(): Response
    {
        return $this->download(new DokterExport(), 'Data Dokter', 'data-dokter.pdf');
    }

    public function pasien(): Response
    {
        return $this->download(new PasienExport(), 'Data Pasien', 'data-pasien.pdf');
    }

    public function obat(): Response
    {
        return $this->download(new ObatExport(), 'Data Obat', 'data-obat.pdf');
    }

    private function download(object $export, string $title, string $filename): Response
    {
        $rows = collect($export->collection())
            ->map(fn ($record): array => $export->map($record))
            ->all();

        $options = new Options();
        $options->set('isRemoteEnabled', false);

        $pdf = new Dompdf($options);
        $pdf->loadHtml(view('exports.pdf', [
            'title' => $title,
            'headings' => $export->headings(),
            'rows' => $rows,
            'exportedAt' => now()->format('d/m/Y H:i'),
        ])->render(), 'UTF-8');
        $pdf->setPaper('A4', 'landscape');
        $pdf->render();

        return response($pdf->output(), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}