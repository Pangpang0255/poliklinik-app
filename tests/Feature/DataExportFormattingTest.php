<?php

namespace Tests\Feature;

use App\Exports\DokterExport;
use App\Exports\ObatExport;
use App\Exports\PasienExport;
use App\Models\Obat;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class DataExportFormattingTest extends TestCase
{
    use RefreshDatabase;

    public function test_patient_export_preserves_nik_as_text_and_formats_the_table(): void
    {
        User::factory()->create([
            'nama' => 'Pasien Contoh',
            'email' => 'pasien@example.com',
            'role' => 'pasien',
            'no_ktp' => '0012345678901234',
        ]);

        $path = tempnam(sys_get_temp_dir(), 'pasien-export-');
        file_put_contents($path, Excel::raw(new PasienExport(), ExcelFormat::XLSX));

        try {
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('Data Pasien', $sheet->getTitle());
            $this->assertSame('0012345678901234', $sheet->getCell('E2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E2')->getDataType());
            $this->assertSame('@', $sheet->getStyle('E2')->getNumberFormat()->getFormatCode());
            $this->assertSame('', $sheet->getAutoFilter()->getRange());
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertGreaterThan(15, $sheet->getColumnDimension('E')->getWidth());
            $this->assertSame('FFFFFF', $sheet->getStyle('A1')->getFont()->getColor()->getRGB());
        } finally {
            @unlink($path);
        }
    }

    public function test_medicine_export_keeps_prices_numeric_and_formats_rupiah(): void
    {
        Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Tablet',
            'stok' => 60,
            'harga' => 23000,
        ]);
        Obat::create([
            'nama_obat' => 'Vitamin',
            'kemasan' => 'Kapsul',
            'stok' => 25,
            'harga' => 12500,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'obat-export-');
        file_put_contents($path, Excel::raw(new ObatExport(), ExcelFormat::XLSX));

        try {
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('Data Obat', $sheet->getTitle());
            $this->assertSame('Stok', $sheet->getCell('D1')->getValue());
            $this->assertSame(60, $sheet->getCell('D2')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('D2')->getDataType());
            $this->assertSame(23000, $sheet->getCell('E2')->getValue());
            $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('E2')->getDataType());
            $this->assertSame('"Rp" #,##0', $sheet->getStyle('E2')->getNumberFormat()->getFormatCode());
            $this->assertSame('', $sheet->getAutoFilter()->getRange());
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertGreaterThan(10, $sheet->getColumnDimension('E')->getWidth());
            $this->assertSame('Vitamin', $sheet->getCell('B3')->getValue());
            $this->assertSame(25, $sheet->getCell('D3')->getValue());
            $this->assertSame(12500, $sheet->getCell('E3')->getValue());
        } finally {
            @unlink($path);
        }
    }

    public function test_doctor_export_preserves_phone_and_ktp_as_text_and_formats_the_table(): void
    {
        $longAddress = str_repeat('Alamat klinik dengan deskripsi panjang dan lokasi jalan nomor 10, ', 2);
        $poli = Poli::create([
            'nama_poli' => 'Poli Umum',
            'keterangan' => 'Pelayanan umum',
        ]);
        User::factory()->create([
            'nama' => 'Dokter Contoh',
            'email' => 'dokter@example.com',
            'role' => 'dokter',
            'id_poli' => $poli->id,
            'no_hp' => '081234567890',
            'no_ktp' => '0012345678901234',
            'alamat' => $longAddress,
        ]);

        $path = tempnam(sys_get_temp_dir(), 'dokter-export-');
        file_put_contents($path, Excel::raw(new DokterExport(), ExcelFormat::XLSX));

        try {
            $sheet = IOFactory::load($path)->getActiveSheet();

            $this->assertSame('Data Dokter', $sheet->getTitle());
            $this->assertSame(['No', 'Nama Dokter', 'Email', 'No. HP', 'No. KTP', 'Poli', 'Alamat'], [
                $sheet->getCell('A1')->getValue(),
                $sheet->getCell('B1')->getValue(),
                $sheet->getCell('C1')->getValue(),
                $sheet->getCell('D1')->getValue(),
                $sheet->getCell('E1')->getValue(),
                $sheet->getCell('F1')->getValue(),
                $sheet->getCell('G1')->getValue(),
            ]);
            $this->assertSame('081234567890', $sheet->getCell('D2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('D2')->getDataType());
            $this->assertSame('0012345678901234', $sheet->getCell('E2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('E2')->getDataType());
            $this->assertSame('@', $sheet->getStyle('D2')->getNumberFormat()->getFormatCode());
            $this->assertSame('Dokter Contoh', $sheet->getCell('B2')->getValue());
            $this->assertSame('dokter@example.com', $sheet->getCell('C2')->getValue());
            $this->assertSame('Poli Umum', $sheet->getCell('F2')->getValue());
            $this->assertSame($longAddress, $sheet->getCell('G2')->getValue());
            $this->assertLessThanOrEqual(42, $sheet->getColumnDimension('G')->getWidth());
            $this->assertTrue($sheet->getStyle('G2')->getAlignment()->getWrapText());
            $this->assertSame('', $sheet->getAutoFilter()->getRange());
            $this->assertSame('A2', $sheet->getFreezePane());
            $this->assertGreaterThan(15, $sheet->getColumnDimension('E')->getWidth());
            $this->assertSame(-1.0, $sheet->getRowDimension(2)->getRowHeight());
            $this->assertTrue($sheet->getStyle('A1')->getFont()->getBold());
            $this->assertSame('FFFFFF', $sheet->getStyle('A1')->getFont()->getColor()->getRGB());
            $this->assertSame('thin', $sheet->getStyle('A1')->getBorders()->getTop()->getBorderStyle());
        } finally {
            @unlink($path);
        }
    }

    public function test_pdf_export_routes_return_downloadable_pdf_reports(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        foreach ([
            'admin.dokter.export.pdf',
            'admin.pasien.export.pdf',
            'admin.obat.export.pdf',
        ] as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));
            $response->assertOk()->assertHeader('content-type', 'application/pdf');
            $this->assertStringStartsWith('%PDF-', $response->getContent());
        }
    }
}