@extends('layouts.app')
@section('judul', 'Detail Transaksi')

@section('content')
    @php
        $operasional = !auth()->user()->isAdmin(); // hanya Petugas yang mengubah status/pembayaran; Admin hanya melihat
        $lunas = $transaksi->status_pembayaran === \App\Enums\StatusPembayaran::Lunas;
        $sudahDiambil = $transaksi->status_laundry === \App\Enums\StatusLaundry::SudahDiambil;
    @endphp

    {{-- Banner kembalian: muncul setelah pembayaran yang melebihi sisa tagihan --}}
    @if ($operasional && session('kembalian'))
        <div class="alert alert-warning d-flex align-items-center gap-3 no-print">
            <i class="bi bi-cash-coin fs-3"></i>
            <div>
                <div class="fw-bold">Kembalian untuk pelanggan: @rupiah(session('kembalian'))</div>
                <div class="small">Serahkan uang kembalian sebelum pelanggan pergi.</div>
            </div>
        </div>
    @endif

    {{-- Tombol WA muncul langsung setelah status diubah --}}
    @if ($operasional && session('wa_status')), array_map(fn($s) => $s->value, $statusWa), true))
        <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2 no-print">
            <span><i class="bi bi-whatsapp"></i> Beritahu <b>{{ $transaksi->pelanggan->nama }}</b> bahwa laundry kini
                <b>{{ \App\Enums\StatusLaundry::from(session('wa_status'))->label() }}</b>?</span>
            <form method="POST" action="{{ route('transaksi.wa', $transaksi) }}" target="wa_pelanggan">
                @csrf
                <button class="btn btn-success btn-sm"><i class="bi bi-whatsapp"></i> Kirim WA ke Pelanggan</button>
            </form>
        </div>
    @endif

    <div class="cardx mb-3">
        <div class="cardx-body d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <div class="text-muted small">Kode transaksi</div>
                <h4 class="fw-bold mb-1">{{ $transaksi->kode }}</h4>
                <x-badge-status :status="$transaksi->status_laundry" /> <x-badge-status
                    :status="$transaksi->status_pembayaran" />
            </div>
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('transaksi.nota', $transaksi) }}" target="_blank" class="btn btn-primary"><i
                        class="bi bi-printer"></i> Cetak Nota</a>
                <a href="{{ $operasional ? route('transaksi.index') : route('riwayat.index') }}"
                    class="btn btn-light">Kembali</a>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            {{-- Proses laundry: tiap layanan punya alur dan status sendiri --}}
            <div class="cardx mb-3">
                <div class="cardx-head">
                    <h2><i class="bi bi-arrow-repeat text-primary"></i> Proses Laundry</h2>
                    <span class="small text-muted">{{ $jumlahSiap }} dari {{ $proses->count() }} layanan siap diambil</span>
                </div>
                <div class="cardx-body">
                    @foreach ($proses as $p)
                        @php
                            $d = $p['detail'];
                            $alurD = $p['alur'];
                            $next = $p['berikutnya'];
                            $idx = array_search($d->status_laundry, $alurD, true);
                            $selesaiD = $idx === count($alurD) - 1; // layanan ini sudah Siap Diambil
                        @endphp
                        <div class="{{ !$loop->last ? 'pb-3 mb-3 border-bottom' : '' }}">
                            <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                                <div>
                                    <div class="fw-semibold">{{ $d->nama_layanan }}</div>
                                    <div class="small text-muted">{{ \App\Support\Format::jumlah($d->jumlah) }} {{ $d->satuan }}
                                    </div>
                                </div>
                                <x-badge-status :status="$d->status_laundry" />
                            </div>

                            <div class="stepper mb-2">
                                @foreach ($alurD as $i => $s)
                                    <div
                                        class="step {{ $i < $idx || ($selesaiD && $i === $idx) ? 'done' : ($i === $idx ? 'now' : '') }}">
                                        <div class="dot"><i class="bi {{ $i < $idx ? 'bi-check-lg' : $s->ikon() }}"></i></div>
                                        {{ $s->label() }}
                                    </div>
                                @endforeach
                            </div>

                            @php $catatanTerakhir = $transaksi->riwayat->where('detail_transaksi_id', $d->id)->filter(fn($r) => filled($r->catatan))->last(); @endphp
                            @if ($catatanTerakhir)
                                <div class="small text-muted mb-2"><i class="bi bi-chat-left-text"></i> Catatan:
                                    {{ $catatanTerakhir->catatan }}
                                    <span class="opacity-75">({{ $catatanTerakhir->petugas->name }},
                                        {{ $catatanTerakhir->waktu->format('d/m H:i') }})</span>
                                </div>
                            @endif

                            @if ($next && $operasional && !$sudahDiambil)
                                <form method="POST" action="{{ route('transaksi.detail.status', $d) }}" data-sekali
                                    class="row g-2 align-items-end">
                                    @csrf
                                    <div class="col-md-7">
                                        <input type="text" name="catatan" class="form-control form-control-sm" maxlength="255"
                                            placeholder="Catatan (opsional)">
                                    </div>
                                    <div class="col-md-5 d-grid">
                                        <button class="btn btn-primary btn-sm"><i class="bi {{ $next->ikon() }}"></i> Lanjut:
                                            {{ $next->label() }}</button>
                                    </div>
                                </form>
                            @elseif ($next && !$operasional)
                                <div class="small text-muted"><i class="bi bi-eye"></i> Tampilan hanya lihat. Perubahan status
                                    dilakukan oleh petugas.</div>
                            @endif
                        </div>
                    @endforeach

                    <hr>
                    @if ($sudahDiambil)
                        <div class="alert alert-success py-2 mb-0"><i class="bi bi-check2-all"></i> Laundry sudah diambil
                            pelanggan. Proses selesai.</div>
                    @elseif ($jumlahSiap < $proses->count())
                        <div class="small text-muted"><i class="bi bi-hourglass-split"></i> Pengambilan bisa dicatat setelah
                            semua layanan berstatus Siap Diambil.</div>
                    @elseif (!$operasional)
                        <div class="small text-muted"><i class="bi bi-eye"></i> Semua layanan siap diambil. Pengambilan dicatat
                            oleh petugas.</div>
                    @elseif ($lunas)
                        <form method="POST" action="{{ route('transaksi.diambil', $transaksi) }}" data-sekali>
                            @csrf
                            <button class="btn btn-success w-100"><i class="bi bi-check2-all"></i> Tandai Sudah Diambil</button>
                        </form>
                    @else
                        <div class="alert alert-danger py-2 mb-0 small"><i class="bi bi-lock"></i> Semua layanan sudah siap,
                            tetapi pembayaran belum lunas (sisa @rupiah($transaksi->sisa)). Selesaikan pembayaran agar laundry
                            bisa ditandai <b>Sudah Diambil</b>.</div>
                    @endif
                </div>
            </div>

            {{-- Rincian --}}
            <div class="cardx mb-3">
                <div class="cardx-head">
                    <h2><i class="bi bi-list-ul text-primary"></i> Rincian Layanan</h2>
                </div>
                <div class="table-wrap">
                    <table class="table tabel">
                        <thead>
                            <tr>
                                <th>Layanan</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($transaksi->details as $d)
                                <tr>
                                    <td>{{ $d->nama_layanan }}</td>
                                    <td class="text-end">{{ \App\Support\Format::jumlah($d->jumlah) }} {{ $d->satuan }}</td>
                                    <td class="text-end">@rupiah($d->harga_satuan)</td>
                                    <td class="text-end">@rupiah($d->subtotal)</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-end">Total</td>
                                <td class="text-end text-primary">@rupiah($transaksi->total)</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="cardx-body border-top small">
                    <div class="row g-2">
                        <div class="col-sm-6"><span class="text-muted">Pelanggan:</span> <a
                                href="{{ route('pelanggan.show', $transaksi->pelanggan) }}"
                                class="fw-semibold text-decoration-none">{{ $transaksi->pelanggan->nama }}</a></div>
                        <div class="col-sm-6"><span class="text-muted">Petugas penerima:</span>
                            {{ $transaksi->petugas->name }}
                        </div>
                        <div class="col-sm-6"><span class="text-muted">Tanggal masuk:</span>
                            {{ $transaksi->tanggal_masuk->format('d/m/Y H:i') }}
                        </div>
                        <div class="col-sm-6"><span class="text-muted">Estimasi selesai:</span>
                            {{ $transaksi->estimasi_selesai->format('d/m/Y H:i') }}
                        </div>
                        @if ($transaksi->catatan)
                        <div class="col-12"><span class="text-muted">Catatan:</span> {{ $transaksi->catatan }}</div>@endif
                    </div>
                </div>
            </div>

            {{-- Riwayat status (hanya lihat) --}}
            <div class="cardx">
                <div class="cardx-head">
                    <h2><i class="bi bi-clock-history text-primary"></i> Riwayat Perubahan Status</h2><span
                        class="small text-muted">Tidak dapat diubah</span>
                </div>
                <div class="cardx-body">
                    <ul class="timeline">
                        @foreach ($transaksi->riwayat->reverse() as $r)
                            <li>
                                <x-badge-status :status="$r->status" />
                                @if ($r->detail)<span class="small fw-semibold ms-1">{{ $r->detail->nama_layanan }}</span>@endif
                                <div class="small text-muted mt-1">{{ $r->waktu->format('d/m/Y H:i') }} &middot; oleh
                                    {{ $r->petugas->name }}
                                </div>
                                @if ($r->catatan)
                                <div class="small">{{ $r->catatan }}</div>@endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            {{-- Pembayaran --}}
            <div class="cardx mb-3">
                <div class="cardx-head">
                    <h2><i class="bi bi-cash-coin text-success"></i> Pembayaran</h2><x-badge-status
                        :status="$transaksi->status_pembayaran" />
                </div>
                <div class="cardx-body">
                    <div class="row text-center g-2 mb-3">
                        <div class="col-4">
                            <div class="small text-muted">Tagihan</div><b>@rupiah($transaksi->total)</b>
                        </div>
                        <div class="col-4">
                            <div class="small text-muted">Dibayar</div><b
                                class="text-success">@rupiah($transaksi->total_dibayar)</b>
                        </div>
                        <div class="col-4">
                            <div class="small text-muted">Sisa</div><b
                                class="{{ $transaksi->sisa > 0 ? 'text-danger' : 'text-success' }}">@rupiah($transaksi->sisa)</b>
                        </div>
                    </div>

                    @if ($operasional && $transaksi->sisa > 0)
                        <form method="POST" action="{{ route('pembayaran.store', $transaksi) }}" data-sekali class="mb-3">
                            @csrf
                            <label class="form-label small mb-1">Uang yang diterima dari pelanggan (tunai)</label>
                            <div class="input-group mb-2">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="uang_diterima" id="uangDiterima" min="1"
                                    data-sisa="{{ $transaksi->sisa }}" value="{{ old('uang_diterima') }}"
                                    class="form-control @error('uang_diterima') is-invalid @enderror"
                                    placeholder="Contoh: 100000">
                                <button type="button" class="btn btn-outline-primary" id="tombolPas">Uang pas</button>
                                @error('uang_diterima')
                                <div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            {{-- Pratinjau kembalian / sisa tagihan (diisi JavaScript di bawah) --}}
                            <div id="infoKembalian"></div>
                            <input type="text" name="catatan" class="form-control form-control-sm mb-2" maxlength="255"
                                placeholder="Catatan (opsional, mis. DP)">
                            <button class="btn btn-success w-100"><i class="bi bi-check2-circle"></i> Simpan Pembayaran</button>
                        </form>
                    @endif

                    <div class="small fw-semibold mb-2">Riwayat pembayaran</div>
                    @forelse ($transaksi->pembayaran as $b)
                        <div class="d-flex justify-content-between align-items-center py-2 border-top">
                            <div>
                                <div class="fw-semibold">@rupiah($b->jumlah_bayar) <span class="bdg bdg-abu ms-1">Tunai</span>
                                </div>
                                @if ($b->kembalian > 0)
                                    <div class="small text-muted">Uang diterima @rupiah($b->uang_diterima), kembalian
                                @rupiah($b->kembalian)</div>@endif
                                <div class="small text-muted">{{ $b->kode }} &middot;
                                    {{ $b->tanggal_bayar->format('d/m/Y H:i') }} &middot; {{ $b->petugas->name }}
                                </div>
                                @if ($b->catatan)
                                <div class="small text-muted"><i class="bi bi-chat-left-text"></i> {{ $b->catatan }}</div>@endif
                            </div>
                            <a href="{{ route('pembayaran.bukti', $b) }}" target="_blank" class="btn btn-sm btn-light"
                                title="Cetak bukti"><i class="bi bi-printer"></i></a>
                        </div>
                    @empty
                        <div class="small text-muted">Belum ada pembayaran.</div>
                    @endforelse
                </div>
            </div>

            {{-- WhatsApp --}}
            <div class="cardx">
                <div class="cardx-head">
                    <h2><i class="bi bi-whatsapp text-success"></i>
                        {{ $operasional ? 'Beritahu Pelanggan' : 'Log Pesan WhatsApp' }}
                    </h2>
                </div>
                <div class="cardx-body">
                    @if ($operasional)
                        <form method="POST" action="{{ route('transaksi.wa', $transaksi) }}" target="wa_pelanggan" class="mb-3">
                            @csrf
                            <label class="form-label small mb-1">Kirim perkembangan laundry ke
                                {{ $transaksi->pelanggan->telepon_tampil }}</label>
                            <button class="btn btn-success w-100"><i class="bi bi-whatsapp"></i> Kirim WA</button>
                            <div class="form-text">Pesan berisi status <b>setiap layanan</b> saat ini. WhatsApp terbuka dengan
                                pesan siap kirim,
                                petugas tinggal menekan Kirim.</div>
                            <details class="mt-2 small">
                                <summary class="text-primary" style="cursor:pointer">Lihat isi pesan</summary>
                                <pre class="bg-light border rounded p-2 mt-2 mb-0 small"
                                    style="white-space:pre-wrap;font-family:inherit">{{ $pratinjauWa }}</pre>
                            </details>
                        </form>
                    @endif

                    <div class="small fw-semibold mb-2">Log pesan</div>
                    @forelse ($transaksi->notifikasi as $n)
                        <div class="small py-2 border-top">
                            <x-badge-status :status="$n->status" />
                            <div class="text-muted mt-1">Disiapkan {{ $n->dibuat_pada->format('d/m/Y H:i') }} oleh
                                {{ $n->petugas->name }}
                            </div>
                        </div>
                    @empty
                        <div class="small text-muted">Belum ada pesan yang disiapkan.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
@push('scripts')
    <script>
        // Pratinjau kembalian / sisa tagihan saat petugas mengetik uang yang diterima
        const inputBayar = document.getElementById('uangDiterima');
        if (inputBayar) {
            const info = document.getElementById('infoKembalian');
            const sisa = parseInt(inputBayar.dataset.sisa, 10);
            const rp = (n) => 'Rp ' + Math.round(n).toLocaleString('id-ID');

            const perbarui = () => {
                const uang = parseInt(inputBayar.value, 10) || 0;
                if (uang <= 0) { info.className = ''; info.textContent = ''; return; }
                if (uang > sisa) {
                    info.className = 'alert alert-warning py-2 small mb-2';
                    info.innerHTML = '<b>Kembalian: ' + rp(uang - sisa) + '</b><br>Yang dicatat ke tagihan: ' + rp(sisa) + ' (lunas).';
                } else if (uang === sisa) {
                    info.className = 'alert alert-success py-2 small mb-2';
                    info.textContent = 'Uang pas. Tagihan akan lunas.';
                } else {
                    info.className = 'alert alert-info py-2 small mb-2';
                    info.textContent = 'Sisa tagihan setelah ini: ' + rp(sisa - uang);
                }
            };

            inputBayar.addEventListener('input', perbarui);
            document.getElementById('tombolPas').addEventListener('click', () => { inputBayar.value = sisa; perbarui(); });
            perbarui();
        }
    </script>
@endpush