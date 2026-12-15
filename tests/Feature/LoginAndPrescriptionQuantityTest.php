<?php

namespace Tests\Feature;

use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\JadwalPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use App\Models\Poli;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LoginAndPrescriptionQuantityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_distinguishes_unknown_email_from_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'known@example.com',
            'password' => Hash::make('correct-password'),
        ]);

        $this->post(route('login'), [
            'email' => 'missing@example.com',
            'password' => 'any-password',
        ])->assertSessionHasErrors([
            'email' => 'Email tidak ditemukan atau tidak terdaftar.',
        ]);

        $this->post(route('login'), [
            'email' => 'known@example.com',
            'password' => 'incorrect-password',
        ])->assertSessionHasErrors([
            'email' => 'Password yang Anda masukkan salah.',
        ]);
    }

    public function test_prescription_saves_independent_quantities_and_calculates_total(): void
    {
        $poli = Poli::create([
            'nama_poli' => 'Poli Umum',
            'keterangan' => 'Poli Umum',
        ]);
        $dokter = User::factory()->create([
            'role' => 'dokter',
            'id_poli' => $poli->id,
        ]);
        $pasien = User::factory()->create(['role' => 'pasien']);
        $jadwal = JadwalPeriksa::create([
            'id_dokter' => $dokter->id,
            'hari' => 'Senin',
            'jam_mulai' => '08:00:00',
            'jam_selesai' => '12:00:00',
        ]);
        $daftar = DaftarPoli::create([
            'id_pasien' => $pasien->id,
            'id_jadwal' => $jadwal->id,
            'keluhan' => 'Sakit kepala',
            'no_antrian' => 1,
        ]);
        $paracetamol = Obat::create([
            'nama_obat' => 'Paracetamol',
            'kemasan' => 'Tablet',
            'harga' => 1000,
        ]);
        $vitamin = Obat::create([
            'nama_obat' => 'Vitamin',
            'kemasan' => 'Tablet',
            'harga' => 2500,
        ]);

        $this->actingAs($dokter)->post(route('periksa-pasien.store'), [
            'id_daftar_poli' => $daftar->id,
            'obat_json' => json_encode([
                ['id' => $paracetamol->id, 'jumlah' => 2],
                ['id' => $vitamin->id, 'jumlah' => 3],
            ]),
            'biaya_periksa' => 0,
            'catatan' => 'Minum sesuai aturan.',
        ])->assertRedirect(route('periksa-pasien.index'));

        $periksa = Periksa::firstOrFail();
        $this->assertSame(159500, $periksa->biaya_periksa);
        $this->assertSame(2, DetailPeriksa::where('id_periksa', $periksa->id)
            ->where('id_obat', $paracetamol->id)
            ->value('jumlah'));
        $this->assertSame(3, DetailPeriksa::where('id_periksa', $periksa->id)
            ->where('id_obat', $vitamin->id)
            ->value('jumlah'));
    }
}