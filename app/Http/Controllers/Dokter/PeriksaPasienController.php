<?php

namespace App\Http\Controllers\Dokter;

use App\Http\Controllers\Controller;
use App\Models\AppNotification;
use App\Models\DaftarPoli;
use App\Models\DetailPeriksa;
use App\Models\Obat;
use App\Models\Periksa;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class PeriksaPasienController extends Controller
{
    public function index()
    {
        $dokterId = Auth::id();

        $daftarPasien = DaftarPoli::with(['pasien', 'jadwalPeriksa', 'latestPeriksa'])
            ->whereHas('jadwalPeriksa', function ($query) use ($dokterId) {
                $query->where('id_dokter', $dokterId);
            })
            ->orderBy('no_antrian')
            ->get();

        return view('dokter.periksa-pasien.index', compact('daftarPasien'));
    }

    public function stock()
    {
        return response()
            ->json(Obat::query()->orderBy('id')->get(['id', 'stok']))
            ->header('Cache-Control', 'private, no-store');
    }

    public function create($id)
    {
        $obats = Obat::all();
        return view('dokter.periksa-pasien.create', compact('obats', 'id'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'id_daftar_poli' => 'required|exists:daftar_poli,id',
            'obat_json' => 'required|json',
            'catatan' => 'nullable|string',
            'biaya_periksa' => 'required|integer|min:0',
        ]);

        $obatItems = json_decode($request->obat_json, true);
        if (!is_array($obatItems)) {
            throw ValidationException::withMessages(['obat_json' => 'Daftar obat tidak valid.']);
        }

        $obatItems = array_map(function ($item) {
            if (is_array($item)) {
                return [
                    'id' => $item['id'] ?? null,
                    'jumlah' => $item['jumlah'] ?? null,
                ];
            }

            // Support submissions from the previous form format.
            return ['id' => $item, 'jumlah' => 1];
        }, $obatItems);

        Validator::make(['obat' => $obatItems], [
            'obat' => 'array',
            'obat.*.id' => 'required|integer|distinct|exists:obat,id',
            'obat.*.jumlah' => 'required|integer|min:1',
        ])->validate();

        $obatIds = array_column($obatItems, 'id');
        $obatItemsForStock = $obatItems;
        usort($obatItemsForStock, fn (array $first, array $second): int => (int) $first['id'] <=> (int) $second['id']);

        DB::transaction(function () use ($request, $obatItems, $obatItemsForStock, $obatIds) {
            $obatsById = Obat::whereIn('id', $obatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($obatsById->count() !== count(array_unique($obatIds))) {
                throw ValidationException::withMessages([
                    'obat_json' => 'Salah satu obat yang dipilih sudah tidak tersedia. Muat ulang halaman dan coba kembali.',
                ]);
            }

            $totalObat = collect($obatItems)->sum(function ($item) use ($obatsById) {
                return $obatsById->get($item['id'])->harga * $item['jumlah'];
            });

            foreach ($obatItemsForStock as $item) {
                $obat = $obatsById->get($item['id']);
                $jumlah = (int) $item['jumlah'];
                $berhasilDikurangi = Obat::whereKey($obat->id)
                    ->where('stok', '>=', $jumlah)
                    ->decrement('stok', $jumlah);

                if ($berhasilDikurangi !== 1) {
                    $stokTersedia = (int) (Obat::whereKey($obat->id)->value('stok') ?? 0);
                    $satuan = $obat->kemasan ?: 'satuan';

                    throw ValidationException::withMessages([
                        'obat_json' => "Stok {$obat->nama_obat} tidak mencukupi. Tersedia {$stokTersedia} {$satuan}.",
                    ]);
                }
            }

            $periksa = Periksa::create([
                'id_daftar_poli' => $request->id_daftar_poli,
                'tgl_periksa' => now(),
                'catatan' => $request->catatan,
                'biaya_periksa' => $totalObat + 150000,
                'status_pembayaran' => 'belum_bayar',
            ]);

            foreach ($obatItems as $item) {
                DetailPeriksa::create([
                    'id_periksa' => $periksa->id,
                    'id_obat' => $item['id'],
                    'jumlah' => $item['jumlah'],
                ]);
            }
        });

        return redirect()
            ->route('periksa-pasien.index')
            ->with('success', 'Data periksa berhasil disimpan.');
    }

    public function verifyPayment(Periksa $periksa)
    {
        $periksa->load('daftarPoli.jadwalPeriksa', 'daftarPoli.pasien');

        $isOwnedByDoctor = $periksa->daftarPoli
            && $periksa->daftarPoli->jadwalPeriksa
            && (int) $periksa->daftarPoli->jadwalPeriksa->id_dokter === (int) Auth::id();

        if (!$isOwnedByDoctor) {
            abort(403);
        }

        if ($periksa->status_pembayaran !== 'menunggu_verifikasi') {
            return redirect()
                ->back()
                ->with('error', 'Pembayaran belum dikirim pasien atau sudah diverifikasi.');
        }

        $periksa->update([
            'status_pembayaran' => 'terverifikasi',
        ]);

        $pasienId = optional($periksa->daftarPoli)->id_pasien;
        if ($pasienId) {
            $alreadyNotified = AppNotification::where('user_id', $pasienId)
                ->where('type', 'payment_verified')
                ->where('message', 'LIKE', '%periksa #' . $periksa->id . '%')
                ->exists();

            if (!$alreadyNotified) {
                AppNotification::create([
                    'user_id' => $pasienId,
                    'title' => 'Pembayaran Terverifikasi',
                    'message' => 'Pembayaran untuk periksa #' . $periksa->id . ' telah diverifikasi oleh dokter.',
                    'type' => 'payment_verified',
                ]);
            }
        }

        return redirect()
            ->back()
            ->with('success', 'Pembayaran pasien berhasil diverifikasi.');
    }

    public function rejectPayment(Periksa $periksa)
    {
        $periksa->load('daftarPoli.jadwalPeriksa', 'daftarPoli.pasien');

        $isOwnedByDoctor = $periksa->daftarPoli
            && $periksa->daftarPoli->jadwalPeriksa
            && (int) $periksa->daftarPoli->jadwalPeriksa->id_dokter === (int) Auth::id();

        if (!$isOwnedByDoctor) {
            abort(403);
        }

        if ($periksa->status_pembayaran !== 'menunggu_verifikasi') {
            return redirect()->back()->with('error', 'Pembayaran tidak sedang menunggu verifikasi.');
        }

        $periksa->update(['status_pembayaran' => 'ditolak']);

        $pasienId = optional($periksa->daftarPoli)->id_pasien;
        if ($pasienId) {
            AppNotification::create([
                'user_id' => $pasienId,
                'title' => 'Pembayaran Ditolak',
                'message' => 'Bukti pembayaran untuk periksa #' . $periksa->id . ' ditolak oleh dokter. Silakan upload bukti pembayaran yang sesuai.',
                'type' => 'payment_rejected',
            ]);
        }

        return redirect()->back()->with('success', 'Pembayaran pasien ditolak.');
    }
}