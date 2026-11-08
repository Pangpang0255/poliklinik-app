<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE periksa MODIFY status_pembayaran ENUM('belum_bayar', 'menunggu_verifikasi', 'terverifikasi', 'ditolak') NOT NULL DEFAULT 'belum_bayar'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            DB::statement("ALTER TABLE periksa MODIFY status_pembayaran ENUM('belum_bayar', 'menunggu_verifikasi', 'terverifikasi') NOT NULL DEFAULT 'belum_bayar'");
        }
    }
};
