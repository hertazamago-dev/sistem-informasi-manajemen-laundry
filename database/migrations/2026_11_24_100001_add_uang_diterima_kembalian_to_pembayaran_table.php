<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * jumlah_bayar  : bagian yang masuk ke tagihan (tidak pernah melebihi sisa tagihan)
     * uang_diterima : uang yang diserahkan pelanggan
     * kembalian     : uang_diterima - jumlah_bayar
     */
    public function up(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->unsignedBigInteger('uang_diterima')->default(0)->after('jumlah_bayar');
            $table->unsignedBigInteger('kembalian')->default(0)->after('uang_diterima');
        });

        // Data lama: uang diterima = jumlah bayar (dulu belum ada kembalian)
        DB::table('pembayaran')->update(['uang_diterima' => DB::raw('jumlah_bayar')]);
    }

    public function down(): void
    {
        Schema::table('pembayaran', function (Blueprint $table) {
            $table->dropColumn(['uang_diterima', 'kembalian']);
        });
    }
};