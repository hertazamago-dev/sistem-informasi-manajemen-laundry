<?php

namespace App\Http\Controllers;

use App\Models\Transaksi;
use App\Services\WhatsAppService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotifikasiWaController extends Controller
{
    /** Mencatat log lalu mengarahkan petugas ke WhatsApp (pesan berisi status semua layanan, sudah terisi). */
    public function store(Request $request, Transaksi $transaksi, WhatsAppService $wa): RedirectResponse
    {
        return redirect()->away($wa->kirim($transaksi, $request->user()));
    }
}