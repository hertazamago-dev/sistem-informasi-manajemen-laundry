<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Status laundry kini dicatat per layanan (baris detail transaksi), karena tiap layanan
     * bisa punya alur berbeda. Status di tabel transaksi menjadi ringkasan dari seluruh layanan.
     * Riwayat status dapat menunjuk ke layanan yang berubah (detail_transaksi_id, boleh kosong).
     */
    public function up(): void
    {
        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->string('status_laundry', 20)->default('menunggu')->after('subtotal')->index();
        });

        Schema::table('riwayat_status', function (Blueprint $table) {
            $table->foreignId('detail_transaksi_id')->nullable()->after('transaksi_id')
                ->constrained('detail_transaksi')->restrictOnDelete();
        });

        // Data lama: status tiap layanan mengikuti status transaksi, disesuaikan dengan alur layanannya.
        // "Sudah Diambil" tetap di level transaksi; di level layanan menjadi "Siap Diambil".
        $urutan = ['menunggu' => 0, 'dicuci' => 1, 'dikeringkan' => 2, 'disetrika' => 3, 'siap_diambil' => 4, 'sudah_diambil' => 5];

        $baris = DB::table('detail_transaksi as d')
            ->join('layanan as l', 'l.id', '=', 'd.layanan_id')
            ->join('transaksi as t', 't.id', '=', 'd.transaksi_id')
            ->select('d.id', 't.status_laundry as status', 'l.ada_cuci', 'l.ada_pengeringan', 'l.ada_setrika')
            ->get();

        foreach ($baris as $r) {
            $alur = ['menunggu'];
            if ($r->ada_cuci) {
                $alur[] = 'dicuci';
            }
            if ($r->ada_pengeringan) {
                $alur[] = 'dikeringkan';
            }
            if ($r->ada_setrika) {
                $alur[] = 'disetrika';
            }
            $alur[] = 'siap_diambil';

            $target = $urutan[$r->status === 'sudah_diambil' ? 'siap_diambil' : $r->status] ?? 0;
            $pilih = 'siap_diambil';
            foreach ($alur as $s) {
                if ($urutan[$s] >= $target) {
                    $pilih = $s;
                    break;
                }
            }

            DB::table('detail_transaksi')->where('id', $r->id)->update(['status_laundry' => $pilih]);
        }
    }

    public function down(): void
    {
        Schema::table('riwayat_status', function (Blueprint $table) {
            $table->dropConstrainedForeignId('detail_transaksi_id');
        });

        Schema::table('detail_transaksi', function (Blueprint $table) {
            $table->dropIndex(['status_laundry']);
            $table->dropColumn('status_laundry');
        });
    }
};