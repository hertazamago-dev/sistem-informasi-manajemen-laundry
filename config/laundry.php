<?php

return [
    // Identitas usaha (tampil di nota, bukti bayar, laporan, dan pesan WhatsApp)
    'nama' => env('LAUNDRY_NAMA', 'Yuhuu Laundry'),
    'alamat' => env('LAUNDRY_ALAMAT', 'Jl. Raya Kresek, Merak, Kec. Sukamulya, Kabupaten Tangerang, Banten 15621'),
    'telepon' => env('LAUNDRY_TELEPON', '0822-3586-2808'),
    'jam_operasional' => env('LAUNDRY_JAM', 'Senin - Sabtu, 08.00 - 21.00 WIB (Minggu Tutup)'),

    // Info tambahan di bagian bawah nota (kosongkan untuk menyembunyikan)
    'info_nota' => env('LAUNDRY_INFO_NOTA', 'Penjemputan di bawah 5 km GRATIS. Minimum berat laundry kiloan 3 kg.'),

    // Jenis tautan saat driver 'link': 'wa' = wa.me (bisa membuka aplikasi/Web), 'web' = langsung ke WhatsApp Web di browser
    'wa_tautan' => env('LAUNDRY_WA_TAUTAN', 'wa'),

    // Driver WhatsApp: saat ini hanya 'link' (tombol wa.me). Driver API dapat ditambah di WhatsAppService.
    'wa_driver' => env('LAUNDRY_WA_DRIVER', 'link'),

    'pesan' => [
        'menunggu' => "Halo {nama} 👋\nLaundry Anda sudah kami terima.\nKode: *{kode}*\n\n{rincian}\n\nTotal: Rp {total}\nEstimasi selesai: {estimasi}\nTerima kasih telah memilih {laundry} 🙏",
        // dipakai untuk status Dicuci, Dikeringkan, dan Disetrika
        'proses' => "Halo {nama} 👋\nBerikut perkembangan laundry Anda *{kode}*:\n\n{rincian}\n\nKami kabari lagi bila semuanya sudah siap diambil.\n— {laundry}",
        'siap_diambil' => "Halo {nama} 👋\nLaundry Anda dengan kode {kode} sudah *SIAP DIAMBIL*.\n\n{rincian}\n\nSisa tagihan: Rp {sisa}\nSilakan datang ke {laundry}, {alamat}.\nJam operasional: {jam}.\nTerima kasih 🙏",
        'sudah_diambil' => "Halo {nama}, terima kasih! Laundry {kode} sudah diambil.\nSampai jumpa lagi di {laundry} 🙏",
    ],
];
