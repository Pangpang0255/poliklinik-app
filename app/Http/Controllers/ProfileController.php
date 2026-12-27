<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangePasswordRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class ProfileController extends Controller
{
    public function showChangePassword()
    {
        $user = Auth::user()->load('poli');
        $profileFields = [
            ['label' => 'Nama Lengkap', 'value' => $user->nama],
            ['label' => 'Email', 'value' => $user->email],
            ['label' => 'Jenis Akun', 'value' => ucfirst($user->role)],
        ];

        if ($user->role === 'dokter') {
            $profileFields[] = ['label' => 'Poli', 'value' => $user->poli?->nama_poli];
            $profileFields[] = ['label' => 'Nomor KTP', 'value' => $user->no_ktp];
            $profileFields[] = ['label' => 'Nomor HP', 'value' => $user->no_hp];
            $profileFields[] = ['label' => 'Alamat', 'value' => $user->alamat];
        } elseif ($user->role === 'pasien') {
            $profileFields[] = ['label' => 'Nomor Rekam Medis', 'value' => $user->no_rm];
            $profileFields[] = ['label' => 'Nomor KTP', 'value' => $user->no_ktp];
            $profileFields[] = ['label' => 'Nomor HP', 'value' => $user->no_hp];
            $profileFields[] = ['label' => 'Alamat', 'value' => $user->alamat];
        } else {
            $profileFields[] = ['label' => 'Nomor KTP', 'value' => $user->no_ktp];
            $profileFields[] = ['label' => 'Nomor HP', 'value' => $user->no_hp];
            $profileFields[] = ['label' => 'Alamat', 'value' => $user->alamat];
        }

        return view('profile.change-password', compact('user', 'profileFields'));
    }

    public function updatePassword(ChangePasswordRequest $request)
    {
        Auth::user()->update([
            'password' => Hash::make($request->password_baru),
        ]);

        return redirect()
            ->back()
            ->with('success', 'Password berhasil diubah.');
    }
}
