<?php

namespace App\Http\Controllers;

use App\Models\DetailTransaksi;
use App\Models\Transaksi;
use App\Services\StatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class StatusLaundryController extends Controller
{
    /** Memajukan status SATU layanan satu tahap sesuai alur layanan tersebut. */
    public function updateDetail(Request $request, DetailTransaksi $detail, StatusService $service): RedirectResponse
    {
        $request->validate(['catatan' => ['nullable', 'string', 'max:255']]);

        $transaksi = $detail->transaksi;
        $sebelum = $transaksi->status_laundry;

        try {
            $baru = $service->majukanDetail($detail, $request->user(), $request->catatan);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        $transaksi->refresh();
        $respon = back()->with('success', "{$detail->nama_layanan}: status diubah menjadi {$baru->label()}.");

        // Tombol "Kirim WA" hanya ditawarkan bila status keseluruhan transaksi ikut berubah
        if ($transaksi->status_laundry !== $sebelum) {
            $respon->with('wa_status', $transaksi->status_laundry->value);
        }

        return $respon;
    }

    /** Menandai seluruh laundry sudah diambil (semua layanan siap dan pembayaran lunas). */
    public function diambil(Request $request, Transaksi $transaksi, StatusService $service): RedirectResponse
    {
        try {
            $service->tandaiDiambil($transaksi, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Laundry ditandai sudah diambil pelanggan.')->with('wa_status', 'sudah_diambil');
    }
}