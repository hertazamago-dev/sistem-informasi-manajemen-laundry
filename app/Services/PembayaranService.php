<?php

namespace App\Services;

use App\Enums\StatusPembayaran;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PembayaranService
{
    public function catat(Transaksi $transaksi, int $uangDiterima, User $petugas, ?string $catatan = null, ?Carbon $waktu = null): Pembayaran
    {
        return DB::transaction(function () use ($transaksi, $uangDiterima, $petugas, $catatan, $waktu) {
            $transaksi = Transaksi::lockForUpdate()->findOrFail($transaksi->id);
            $sisa = $transaksi->total - $transaksi->total_dibayar;

            if ($sisa <= 0) {
                throw new RuntimeException('Transaksi ini sudah lunas.');
            }
            if ($uangDiterima <= 0) {
                throw new RuntimeException('Uang yang diterima harus lebih dari nol.');
            }

            // Bagian yang masuk ke tagihan paling banyak sebesar sisa; selebihnya dikembalikan
            $dibayarkan = min($uangDiterima, $sisa);
            $kembalian = $uangDiterima - $dibayarkan;

            $waktu = $waktu ?? now();

            $pembayaran = Pembayaran::create([
                'kode' => $this->kodeBaru($waktu),
                'transaksi_id' => $transaksi->id,
                'user_id' => $petugas->id,
                'jumlah_bayar' => $dibayarkan,
                'uang_diterima' => $uangDiterima,
                'kembalian' => $kembalian,
                'metode' => 'tunai',
                'tanggal_bayar' => $waktu,
                'catatan' => $catatan,
            ]);

            $totalDibayar = $transaksi->total_dibayar + $dibayarkan;
            $transaksi->update([
                'total_dibayar' => $totalDibayar,
                'status_pembayaran' => StatusPembayaran::hitung($transaksi->total, $totalDibayar),
            ]);

            return $pembayaran;
        });
    }

    private function kodeBaru(Carbon $waktu): string
    {
        $awalan = 'BYR-' . $waktu->format('Ymd') . '-';
        $terakhir = Pembayaran::where('kode', 'like', $awalan . '%')->lockForUpdate()->orderByDesc('kode')->value('kode');
        $urutan = $terakhir ? ((int) substr($terakhir, -4)) + 1 : 1;

        return $awalan . str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}