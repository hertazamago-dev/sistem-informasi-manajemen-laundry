<?php

namespace App\Http\Controllers;

use App\Http\Requests\PembayaranRequest;
use App\Models\Pembayaran;
use App\Models\Transaksi;
use App\Services\PembayaranService;
use Illuminate\Http\RedirectResponse;
use RuntimeException;

class PembayaranController extends Controller
{
    public function store(PembayaranRequest $request, Transaksi $transaksi, PembayaranService $service): RedirectResponse
    {
        try {
            $pembayaran = $service->catat(
                $transaksi,
                (int) $request->uang_diterima,
                $request->user(),
                $request->catatan
            );
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        $pesan = "Pembayaran {$pembayaran->kode} berhasil dicatat.";
        if ($pembayaran->kembalian > 0) {
            $pesan .= ' Kembalian untuk pelanggan: Rp ' . number_format($pembayaran->kembalian, 0, ',', '.') . '.';
        }

        // 'kembalian' memunculkan banner besar di halaman detail agar petugas tidak lupa mengembalikan uang
        return back()->with('success', $pesan)->with('kembalian', $pembayaran->kembalian);
    }

    public function bukti(Pembayaran $pembayaran)
    {
        $pembayaran->load(['transaksi.pelanggan', 'transaksi.details', 'petugas']);

        return view('pembayaran.bukti', compact('pembayaran'));
    }
}