<?php

namespace App\Services;

use App\Enums\StatusLaundry;
use App\Models\NotifikasiWa;
use App\Models\Transaksi;
use App\Models\User;
use App\Support\Format;

/**
 * Menyiapkan pesan WhatsApp untuk pelanggan.
 * Pesan memuat status SETIAP layanan, karena tiap layanan bisa berada di tahap berbeda.
 *
 * Driver "link": membuat tautan wa.me, petugas yang menekan Kirim di WhatsApp.
 * Untuk otomatis penuh, tambahkan driver baru (mis. Cloud API / gateway) di method kirim().
 */
class WhatsAppService
{
    /** Template yang dipakai untuk tiap status keseluruhan transaksi (lihat config/laundry.php). */
    private const TEMPLATE = [
        'menunggu' => 'menunggu',
        'dicuci' => 'proses',
        'dikeringkan' => 'proses',
        'disetrika' => 'proses',
        'siap_diambil' => 'siap_diambil',
        'sudah_diambil' => 'sudah_diambil',
    ];

    /** Pesan berisi kondisi terkini seluruh layanan dalam transaksi. */
    public function pesan(Transaksi $transaksi): string
    {
        $transaksi->loadMissing('pelanggan', 'details');

        $template = config('laundry.pesan.' . self::TEMPLATE[$transaksi->status_laundry->value]);

        return strtr($template, [
            '{nama}' => $transaksi->pelanggan->nama,
            '{kode}' => $transaksi->kode,
            '{rincian}' => $this->rincian($transaksi),
            '{layanan}' => $transaksi->details->pluck('nama_layanan')->implode(', '),
            '{total}' => number_format($transaksi->total, 0, ',', '.'),
            '{sisa}' => number_format($transaksi->sisa, 0, ',', '.'),
            '{estimasi}' => Format::tanggal($transaksi->estimasi_selesai, true),
            '{laundry}' => config('laundry.nama'),
            '{alamat}' => config('laundry.alamat'),
            '{jam}' => config('laundry.jam_operasional'),
        ]);
    }

    /** Satu baris per layanan: "• Cuci Kering (3 kg): *Dikeringkan*" */
    private function rincian(Transaksi $transaksi): string
    {
        return $transaksi->details->map(
            fn($d) => '• ' . $d->nama_layanan . ' (' . Format::jumlah($d->jumlah) . ' ' . $d->satuan . '): *' . $d->status_laundry->label() . '*'
        )->implode("\n");
    }

    /** Mencatat log lalu mengembalikan URL tujuan pengiriman. */
    public function kirim(Transaksi $transaksi, User $petugas): string
    {
        $pesan = $this->pesan($transaksi);
        $nomor = $transaksi->pelanggan->telepon;

        NotifikasiWa::create([
            'transaksi_id' => $transaksi->id,
            'pelanggan_id' => $transaksi->pelanggan_id,
            'user_id' => $petugas->id,
            'status' => $transaksi->status_laundry, // status keseluruhan saat pesan disiapkan
            'nomor_tujuan' => $nomor,
            'pesan' => $pesan,
            'dibuat_pada' => now(),
        ]);

        return match (config('laundry.wa_driver')) {
            // case 'cloud_api': / case 'fonnte': tambahkan di sini
            default => match (config('laundry.wa_tautan')) {
                    'web' => 'https://web.whatsapp.com/send?phone=' . $nomor . '&text=' . rawurlencode($pesan),
                    default => 'https://wa.me/' . $nomor . '?text=' . rawurlencode($pesan),
                },
        };
    }
}