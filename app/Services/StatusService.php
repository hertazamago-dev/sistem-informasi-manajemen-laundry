<?php

namespace App\Services;

use App\Enums\StatusLaundry;
use App\Enums\StatusPembayaran;
use App\Models\DetailTransaksi;
use App\Models\RiwayatStatus;
use App\Models\Transaksi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Status laundry dicatat PER LAYANAN (baris detail transaksi), karena tiap layanan punya alur sendiri.
 * Status transaksi adalah ringkasan dari seluruh layanan. "Sudah Diambil" adalah tindakan level transaksi.
 */
class StatusService
{
    /** Alur gabungan semua layanan dalam transaksi (dipakai untuk pilihan pesan WhatsApp). */
    public function alur(Transaksi $transaksi): array
    {
        $transaksi->loadMissing('details.layanan');
        $cuci = $kering = $setrika = false;

        foreach ($transaksi->details as $detail) {
            $layanan = $detail->layanan;
            if (!$layanan) {
                continue;
            }
            $cuci = $cuci || $layanan->ada_cuci;
            $kering = $kering || $layanan->ada_pengeringan;
            $setrika = $setrika || $layanan->ada_setrika;
        }

        return StatusLaundry::susun($cuci, $kering, $setrika);
    }

    /**
     * Alur satu layanan: Menunggu ... Siap Diambil.
     * (Tahap "Sudah Diambil" dilakukan sekali untuk seluruh transaksi.)
     *
     * @return array<int, StatusLaundry>
     */
    public function alurDetail(DetailTransaksi $detail): array
    {
        $detail->loadMissing('layanan');
        $l = $detail->layanan;

        $alur = $l
            ? StatusLaundry::susun((bool) $l->ada_cuci, (bool) $l->ada_pengeringan, (bool) $l->ada_setrika)
            : StatusLaundry::susun(false, false, false);

        return array_slice($alur, 0, -1); // buang "Sudah Diambil"
    }

    /** Status berikutnya untuk satu layanan, atau null bila sudah Siap Diambil. */
    public function berikutnyaDetail(DetailTransaksi $detail): ?StatusLaundry
    {
        $alur = $this->alurDetail($detail);

        foreach ($alur as $i => $status) {
            if ($status === $detail->status_laundry) {
                return $alur[$i + 1] ?? null;
            }
        }

        return null;
    }

    /**
     * Status keseluruhan transaksi dari status tiap layanan:
     * - semua layanan Siap Diambil  => Siap Diambil
     * - ada layanan yang sedang diproses => tahap paling awal di antara yang sedang diproses
     * - selain itu (masih antre)    => Menunggu
     *
     * @param  array<int, StatusLaundry>  $statuses
     */
    public function gabungan(array $statuses): StatusLaundry
    {
        if ($statuses === []) {
            return StatusLaundry::Menunggu;
        }

        $semuaSiap = true;
        $proses = [];
        foreach ($statuses as $s) {
            if ($s !== StatusLaundry::SiapDiambil) {
                $semuaSiap = false;
            }
            if (in_array($s, StatusLaundry::diproses(), true)) {
                $proses[] = $s;
            }
        }

        if ($semuaSiap) {
            return StatusLaundry::SiapDiambil;
        }
        if ($proses !== []) {
            usort($proses, fn($a, $b) => $a->urutan() <=> $b->urutan());

            return $proses[0];
        }

        return StatusLaundry::Menunggu;
    }

    /** Menghitung ulang status transaksi dari status layanannya (kecuali sudah diambil). */
    public function sinkron(Transaksi $transaksi): void
    {
        if ($transaksi->status_laundry === StatusLaundry::SudahDiambil) {
            return;
        }

        $transaksi->load('details');
        $baru = $this->gabungan($transaksi->details->pluck('status_laundry')->all());

        if ($baru !== $transaksi->status_laundry) {
            $transaksi->update(['status_laundry' => $baru]);
        }
    }

    /** Memajukan SATU layanan satu tahap dan mencatatnya di riwayat. Tidak boleh loncat atau mundur. */
    public function majukanDetail(DetailTransaksi $detail, User $user, ?string $catatan = null, ?Carbon $waktu = null): StatusLaundry
    {
        return DB::transaction(function () use ($detail, $user, $catatan, $waktu) {
            $transaksi = Transaksi::lockForUpdate()->findOrFail($detail->transaksi_id);
            $detail = DetailTransaksi::lockForUpdate()->findOrFail($detail->id);

            if ($transaksi->status_laundry === StatusLaundry::SudahDiambil) {
                throw new RuntimeException('Laundry sudah diambil pelanggan, status tidak dapat diubah lagi.');
            }

            $berikutnya = $this->berikutnyaDetail($detail);
            if (!$berikutnya) {
                throw new RuntimeException("Layanan {$detail->nama_layanan} sudah Siap Diambil.");
            }

            $detail->update(['status_laundry' => $berikutnya]);

            RiwayatStatus::create([
                'transaksi_id' => $transaksi->id,
                'detail_transaksi_id' => $detail->id,
                'user_id' => $user->id,
                'status' => $berikutnya,
                'catatan' => $catatan,
                'waktu' => $waktu ?? now(),
            ]);

            $this->sinkron($transaksi);

            return $berikutnya;
        });
    }

    /**
     * Menandai seluruh laundry sudah diambil pelanggan.
     * Syarat: semua layanan Siap Diambil dan pembayaran Lunas.
     */
    public function tandaiDiambil(Transaksi $transaksi, User $user, ?string $catatan = null, ?Carbon $waktu = null): void
    {
        DB::transaction(function () use ($transaksi, $user, $catatan, $waktu) {
            $transaksi = Transaksi::lockForUpdate()->findOrFail($transaksi->id);

            if ($transaksi->status_laundry === StatusLaundry::SudahDiambil) {
                throw new RuntimeException('Laundry ini sudah ditandai diambil.');
            }
            if ($transaksi->status_laundry !== StatusLaundry::SiapDiambil) {
                throw new RuntimeException('Semua layanan harus berstatus Siap Diambil sebelum laundry diambil.');
            }
            if ($transaksi->status_pembayaran !== StatusPembayaran::Lunas) {
                throw new RuntimeException('Pembayaran belum lunas. Selesaikan pembayaran sebelum laundry diambil.');
            }

            $transaksi->update(['status_laundry' => StatusLaundry::SudahDiambil]);

            RiwayatStatus::create([
                'transaksi_id' => $transaksi->id,
                'detail_transaksi_id' => null,
                'user_id' => $user->id,
                'status' => StatusLaundry::SudahDiambil,
                'catatan' => $catatan ?? 'Laundry diambil pelanggan',
                'waktu' => $waktu ?? now(),
            ]);
        });
    }
}