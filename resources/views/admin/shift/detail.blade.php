@extends('layouts.app')

@section('title', 'Detail Sesi Shift #' . $shift->id . ' - Ngesis Coffee')
@section('header_title', 'Detail Sesi Shift')

@section('content')
<div class="container-fluid px-0">

    {{-- Alert Messages --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    {{-- Breadcrumb & Header --}}
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1">
                    <li class="breadcrumb-item"><a href="{{ route('admin.shift') }}" class="text-decoration-none">Shift Kasir</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Detail Sesi #{{ $shift->id }}</li>
                </ol>
            </nav>
            <h4 class="fw-bold text-secondary mb-0">
                Detail Sesi Shift #{{ $shift->id }} — {{ ucfirst($shift->nama_shift) }}
            </h4>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('admin.shift') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i>Kembali ke Daftar
            </a>
            @if($shift->status === 'aktif')
                <button type="button" class="btn btn-danger rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalForceCloseDetail">
                    <i class="bi bi-shield-x me-1"></i>Force Close Sesi
                </button>
            @endif
        </div>
    </div>

    <!-- ─── ROW 1: KARTU IDENTITAS & STATUS SHIFT ─────────────────────────── -->
    <div class="row g-3 mb-4">
        <!-- Profil Kasir & Shift -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-3">
                        <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center me-3" style="width: 48px; height: 48px; font-weight: 700; font-size: 1.25rem;">
                            {{ strtoupper(substr($shift->pengguna->nama ?? 'K', 0, 1)) }}
                        </div>
                        <div>
                            <h5 class="fw-bold text-dark mb-0">{{ $shift->pengguna->nama ?? '-' }}</h5>
                            <small class="text-muted">{{ $shift->pengguna->email ?? '-' }}</small>
                        </div>
                    </div>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted ps-0">Jenis Shift:</td>
                            <td class="text-end pe-0">
                                @if(strtolower($shift->nama_shift) === 'pagi')
                                    <span class="badge" style="background-color: #fef08a; color: #854d0e; padding: 5px 12px; border-radius: 20px;">Pagi ☀️</span>
                                @elseif(strtolower($shift->nama_shift) === 'sore')
                                    <span class="badge" style="background-color: #e0f2fe; color: #0369a1; padding: 5px 12px; border-radius: 20px;">Sore 🌤️</span>
                                @else
                                    <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; padding: 5px 12px; border-radius: 20px;">Malam 🌙</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Status Sesi:</td>
                            <td class="text-end pe-0">
                                @if($shift->status === 'aktif')
                                    <span class="badge bg-success rounded-pill px-3 py-1">Aktif</span>
                                @elseif($shift->is_force_close)
                                    <span class="badge bg-danger rounded-pill px-3 py-1">Force Closed</span>
                                @else
                                    <span class="badge bg-secondary rounded-pill px-3 py-1">Selesai</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Status Pemeriksaan:</td>
                            <td class="text-end pe-0">
                                @if($shift->status_pemeriksaan === 'sudah_diperiksa')
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-1">
                                        <i class="bi bi-check2-all me-1"></i>Sudah Diperiksa
                                    </span>
                                @elseif(abs((float)$shift->selisih) > 0.01)
                                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1 fw-bold">
                                        <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Pemeriksaan
                                    </span>
                                @else
                                    <span class="badge bg-light text-muted border rounded-pill px-2 py-1">
                                        Belum Diperiksa
                                    </span>
                                @endif
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Waktu & Durasi Kerja -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-secondary mb-3">
                        <i class="bi bi-clock-history text-primary me-2"></i>Waktu Kerja Aktual
                    </h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted ps-0">Tanggal Shift:</td>
                            <td class="text-end fw-semibold pe-0">{{ \Carbon\Carbon::parse($shift->tgl_shift)->translatedFormat('l, d F Y') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Waktu Mulai:</td>
                            <td class="text-end fw-semibold text-dark pe-0">
                                {{ $shift->waktu_mulai ? $shift->waktu_mulai->format('d/m/Y H:i:s') : ($shift->jam_mulai ? \Carbon\Carbon::parse($shift->jam_mulai)->format('H:i') : '-') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Waktu Selesai:</td>
                            <td class="text-end fw-semibold text-dark pe-0">
                                @if($shift->waktu_selesai)
                                    {{ $shift->waktu_selesai->format('d/m/Y H:i:s') }}
                                @elseif($shift->jam_selesai)
                                    {{ \Carbon\Carbon::parse($shift->jam_selesai)->format('H:i') }}
                                @else
                                    <span class="text-success fw-semibold">Sedang berjalan...</span>
                                @endif
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Total Durasi:</td>
                            <td class="text-end fw-bold text-primary pe-0">
                                {{ $shift->status === 'aktif' ? $shift->durasi_berjalan : $shift->durasi }}
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Modal Awal & Kas Fisik -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-secondary mb-3">
                        <i class="bi bi-cash-stack text-success me-2"></i>Ringkasan Kas Laci
                    </h6>
                    <div class="row g-2 text-center">
                        <div class="col-6">
                            <div class="bg-light p-3 rounded-3 border">
                                <small class="text-muted d-block mb-1">Modal Awal</small>
                                <span class="fw-bold text-success fs-6">Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light p-3 rounded-3 border">
                                <small class="text-muted d-block mb-1">Kas Aktual</small>
                                <span class="fw-bold text-dark fs-6">{{ $shift->kas_aktual !== null ? 'Rp ' . number_format($shift->kas_aktual, 0, ',', '.') : '-' }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="bg-light p-3 rounded-3 border">
                                <small class="text-muted d-block mb-1">Kas Seharusnya</small>
                                <span class="fw-bold text-dark fs-6">Rp {{ number_format($shift->kas_seharusnya, 0, ',', '.') }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 border {{ abs((float)$shift->selisih) > 0.01 ? 'bg-danger bg-opacity-10 border-danger' : 'bg-success bg-opacity-10 border-success' }}">
                                <small class="d-block mb-1 {{ abs((float)$shift->selisih) > 0.01 ? 'text-danger' : 'text-success' }} fw-semibold">Selisih Kas</small>
                                @php $sel = (float)$shift->selisih; @endphp
                                @if($shift->status === 'selesai' && $shift->kas_aktual !== null)
                                    <span class="fw-bold fs-6 {{ abs($sel) > 0.01 ? 'text-danger' : 'text-success' }}">
                                        {{ $sel > 0 ? '+Rp ' : ($sel < 0 ? '-Rp ' : 'Rp ') }}{{ number_format(abs($sel), 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ─── ROW 2: DETAIL TRANSAKSI & PEMERIKSAAN ADMIN ───────────────────── -->
    <div class="row g-4 mb-4">
        <!-- Kolom Kiri: Rekonsiliasi Kas & Form Pemeriksaan Admin -->
        <div class="col-lg-6">
            {{-- Kartu Rekonsiliasi Kas --}}
            <div class="card border-0 shadow-sm rounded-4 mb-4">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="fw-bold text-secondary mb-0">
                        <i class="bi bi-calculator text-success me-2"></i>Rincian Rekonsiliasi Kas Fisik
                    </h6>
                </div>
                <div class="card-body p-4">
                    <table class="table table-sm align-middle mb-3">
                        <tbody>
                            <tr>
                                <td class="text-muted">Modal Awal Kasir</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">(+) Penjualan Tunai Selesai</td>
                                <td class="text-end fw-semibold text-success">+ Rp {{ number_format($shift->total_tunai, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">(-) Pengeluaran Tunai Tercatat</td>
                                <td class="text-end fw-semibold text-danger">- Rp {{ number_format($shift->total_pengeluaran, 0, ',', '.') }}</td>
                            </tr>
                            <tr class="table-light fw-bold border-top border-2">
                                <td class="text-dark">(=) Kas Seharusnya di Laci:</td>
                                <td class="text-end text-dark fs-6">Rp {{ number_format($shift->kas_seharusnya, 0, ',', '.') }}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Kas Fisik Aktual (Input Kasir):</td>
                                <td class="text-end fw-bold text-primary fs-6">
                                    {{ $shift->kas_aktual !== null ? 'Rp ' . number_format($shift->kas_aktual, 0, ',', '.') : 'Belum Ditutup' }}
                                </td>
                            </tr>
                            <tr class="{{ abs((float)$shift->selisih) > 0.01 ? 'table-danger' : 'table-success' }} fw-bold">
                                <td>Selisih Kas:</td>
                                <td class="text-end fs-6">
                                    @if($shift->status === 'selesai' && $shift->kas_aktual !== null)
                                        @if(abs($sel) < 0.01)
                                            <span class="text-success"><i class="bi bi-check-circle me-1"></i>Rp 0 (Pas)</span>
                                        @elseif($sel > 0)
                                            <span class="text-info"><i class="bi bi-arrow-up-circle me-1"></i>Surplus +Rp {{ number_format($sel, 0, ',', '.') }}</span>
                                        @else
                                            <span class="text-danger"><i class="bi bi-exclamation-triangle-fill me-1"></i>Defisit -Rp {{ number_format(abs($sel), 0, ',', '.') }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    {{-- Catatan Kasir --}}
                    <div class="mb-0">
                        <div class="form-label small fw-bold text-secondary mb-1">Catatan Kasir terkait Sesi / Selisih:</div>
                        <div class="p-3 bg-light rounded-3 border text-dark small">
                            {{ $shift->catatan ?: 'Tidak ada catatan dari kasir.' }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Kartu Audit Trail Force Close (Jika Ada) --}}
            @if($shift->is_force_close)
            <div class="card border-0 shadow-sm rounded-4 border-start border-danger border-4 mb-4">
                <div class="card-body p-4 bg-danger bg-opacity-10">
                    <h6 class="fw-bold text-danger mb-2">
                        <i class="bi bi-shield-exclamation me-2"></i>Audit Trail: Sesi Ditutup Paksa (Force Close)
                    </h6>
                    <p class="small mb-1">
                        Sesi shift ini ditutup paksa oleh Admin: <strong>{{ $shift->adminPenutup->nama ?? 'Admin' }}</strong>
                        pada <strong>{{ $shift->waktu_selesai ? $shift->waktu_selesai->format('d/m/Y H:i:s') : '-' }}</strong>.
                    </p>
                    <p class="small mb-0 text-muted">
                        Alasan Force Close: <em>"{{ $shift->alasan_force_close }}"</em>
                    </p>
                </div>
            </div>
            @endif

            {{-- ─── SECTION D: FORM PEMERIKSAAN PENUTUPAN SHIFT OLEH ADMIN ─── --}}
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="fw-bold text-secondary mb-0">
                        <i class="bi bi-clipboard-check text-primary me-2"></i>Pemeriksaan & Verifikasi Admin
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if($shift->status === 'aktif')
                        <div class="alert alert-warning border-0 rounded-3 mb-0 small">
                            <i class="bi bi-info-circle me-1"></i>Sesi shift masih aktif berjalan. Pemeriksaan penutupan shift hanya dapat dilakukan setelah shift selesai ditutup oleh kasir atau di-force close.
                        </div>
                    @else
                        @if($shift->status_pemeriksaan === 'sudah_diperiksa')
                            <div class="alert alert-success border-0 rounded-3 p-3 mb-3 d-flex align-items-center">
                                <i class="bi bi-check-circle-fill fs-3 text-success me-3"></i>
                                <div>
                                    <strong class="d-block">Sesi Shift Telah Diperiksa</strong>
                                    <small class="text-muted">
                                        Diperiksa oleh: <strong>{{ $shift->adminPemeriksa->nama ?? 'Admin' }}</strong>
                                        &bull; {{ $shift->waktu_diperiksa ? $shift->waktu_diperiksa->translatedFormat('d M Y H:i') : '-' }}
                                    </small>
                                </div>
                            </div>
                        @else
                            <div class="alert alert-secondary border-0 rounded-3 p-3 mb-3 d-flex align-items-center">
                                <i class="bi bi-hourglass-split fs-3 text-secondary me-3"></i>
                                <div>
                                    <strong class="d-block">Sesi Shift Belum Diverifikasi</strong>
                                    <small class="text-muted">Tinjau seluruh transaksi dan nominal kas fisik laci, lalu konfirmasi pemeriksaan di bawah.</small>
                                </div>
                            </div>
                        @endif

                        <form action="{{ route('admin.shift.periksa', $shift->id) }}" method="POST">
                            @csrf
                            <div class="mb-3">
                                <label for="catatan_admin" class="form-label small fw-bold text-secondary mb-1">
                                    Catatan Pemeriksaan Admin:
                                </label>
                                <textarea class="form-control" id="catatan_admin" name="catatan_admin" rows="3"
                                    placeholder="Tuliskan catatan pemeriksaan, persetujuan selisih kas, atau evaluasi kerja kasir...">{{ old('catatan_admin', $shift->catatan_admin) }}</textarea>
                            </div>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm" style="background-color: #6F4E37; border-color: #6F4E37;">
                                <i class="bi bi-check2-circle me-1"></i>
                                {{ $shift->status_pemeriksaan === 'sudah_diperiksa' ? 'Perbarui Catatan Pemeriksaan' : 'Tandai Sesi Sudah Diperiksa' }}
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Ringkasan Transaksi Penjualan & Metode Bayar -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom">
                    <h6 class="fw-bold text-secondary mb-0">
                        <i class="bi bi-graph-up-arrow text-primary me-2"></i>Ringkasan Penjualan Sesi Shift
                    </h6>
                </div>
                <div class="card-body p-4">
                    {{-- Statistik Transaksi Selesai & Batal --}}
                    <div class="row g-3 mb-4">
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block mb-1">Transaksi Berhasil</small>
                                <h4 class="fw-bold text-success mb-0">{{ $jumlahBerhasil }} pesanan</h4>
                                <small class="text-muted">Total: Rp {{ number_format($totalBerhasil, 0, ',', '.') }}</small>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="p-3 bg-light rounded-3 border text-center">
                                <small class="text-muted d-block mb-1">Transaksi Dibatalkan</small>
                                <h4 class="fw-bold text-danger mb-0">{{ $jumlahBatal }} pesanan</h4>
                                <small class="text-muted">Tidak dihitung omzet</small>
                            </div>
                        </div>
                    </div>

                    {{-- Breakdown Pembayaran --}}
                    <h6 class="fw-bold text-secondary mb-3">Rincian Berdasarkan Metode Pembayaran (Selesai):</h6>
                    <div class="p-3 bg-body-tertiary rounded-3 border mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <span class="fw-bold text-dark d-block"><i class="bi bi-cash me-2 text-success"></i>Uang Tunai (Cash)</span>
                                <small class="text-muted">Uang fisik yang wajib ada di laci kasir</small>
                            </div>
                            <h5 class="fw-bold text-success mb-0">Rp {{ number_format($penjualanTunai, 0, ',', '.') }}</h5>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <span class="fw-bold text-dark d-block"><i class="bi bi-qr-code me-2 text-primary"></i>QRIS</span>
                                <small class="text-muted">Pembayaran non-tunai dompet digital / bank</small>
                            </div>
                            <h5 class="fw-bold text-primary mb-0">Rp {{ number_format($penjualanQris, 0, ',', '.') }}</h5>
                        </div>

                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <span class="fw-bold text-dark d-block"><i class="bi bi-bank me-2 text-info"></i>Transfer Bank</span>
                                <small class="text-muted">Pembayaran non-tunai transfer rekening</small>
                            </div>
                            <h5 class="fw-bold text-info mb-0">Rp {{ number_format($penjualanTransfer, 0, ',', '.') }}</h5>
                        </div>
                    </div>

                    <div class="alert alert-light border rounded-3 p-3 small text-muted mb-0">
                        <i class="bi bi-shield-check text-success me-1"></i>
                        Sistem POS otomatis mengikat setiap transaksi yang dilakukan kasir ke ID sesi shift <strong>#{{ $shift->id }}</strong> ini pada saat transaksi dibuat di backend.
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ─── ROW 3: TABEL DAFTAR TRANSAKSI YANG TERHUBUNG ──────────────────── -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h5 class="fw-bold text-secondary mb-1">
                    <i class="bi bi-receipt me-2 text-primary"></i>Daftar Transaksi Pesanan dalam Sesi Ini
                </h5>
                <small class="text-muted">Seluruh transaksi yang terikat dengan ID Sesi Shift #{{ $shift->id }}</small>
            </div>
            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                Total: {{ $daftarPesanan->total() }} Transaksi
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 50px;">No</th>
                            <th>Kode Pesanan</th>
                            <th>Waktu Transaksi</th>
                            <th>No. Meja</th>
                            <th>Item Pesanan</th>
                            <th class="text-end">Total Harga</th>
                            <th>Metode Bayar</th>
                            <th>Status</th>
                            <th class="pe-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($daftarPesanan as $index => $p)
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">
                                {{ $daftarPesanan->firstItem() + $index }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark">{{ $p->kode_pesanan }}</span>
                            </td>
                            <td>
                                <span class="text-dark">{{ \Carbon\Carbon::parse($p->tgl_pesanan)->format('d/m/Y H:i') }}</span>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border">{{ $p->no_meja ?: '-' }}</span>
                            </td>
                            <td>
                                <small class="text-muted">
                                    {{ $p->itemPesanan->sum('jumlah') }} item
                                    @php
                                        $namaItems = $p->itemPesanan->map(fn($it) => $it->produk->nama_produk ?? 'Item')->take(2)->implode(', ');
                                    @endphp
                                    <span class="text-truncate d-inline-block" style="max-width: 180px;" title="{{ $namaItems }}">
                                        ({{ $namaItems }}{{ $p->itemPesanan->count() > 2 ? '...' : '' }})
                                    </span>
                                </small>
                            </td>
                            <td class="text-end fw-bold {{ $p->status === 'selesai' ? 'text-success' : 'text-muted' }}">
                                Rp {{ number_format($p->total_harga, 0, ',', '.') }}
                            </td>
                            <td>
                                <span class="badge bg-secondary rounded-pill px-3">{{ strtoupper($p->metode_bayar) }}</span>
                            </td>
                            <td>
                                @if($p->status === 'selesai')
                                    <span class="badge bg-success rounded-pill px-3">Selesai</span>
                                @elseif($p->status === 'batal')
                                    <span class="badge bg-danger rounded-pill px-3">Batal</span>
                                @else
                                    <span class="badge bg-warning text-dark rounded-pill px-3">Proses</span>
                                @endif
                            </td>
                            <td class="pe-4 text-center">
                                <a href="{{ route('pos.struk', $p->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary rounded-pill px-3" title="Buka Struk Pembayaran">
                                    <i class="bi bi-printer me-1"></i>Struk
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center text-muted py-5">
                                <i class="bi bi-receipt-cutoff fs-1 d-block mb-2 opacity-50"></i>
                                <p class="mb-0">Belum ada transaksi pesanan yang tercatat pada sesi shift ini.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Paginasi Transaksi -->
            @if($daftarPesanan->hasPages())
            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <small class="text-muted">
                    Menampilkan {{ $daftarPesanan->firstItem() ?? 0 }} - {{ $daftarPesanan->lastItem() ?? 0 }} dari total {{ $daftarPesanan->total() }} pesanan
                </small>
                <div>
                    {{ $daftarPesanan->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>
    </div>

</div>

{{-- Modal Force Close --}}
@if($shift->status === 'aktif')
<div class="modal fade" id="modalForceCloseDetail" tabindex="-1" aria-labelledby="modalForceCloseDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="modalForceCloseDetailLabel">
                    <i class="bi bi-shield-x text-danger me-2"></i>Force Close Sesi Shift
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form method="POST" action="{{ route('admin.shift.forceClose', $shift->id) }}">
                @csrf
                <div class="modal-body py-3">
                    <p class="text-muted mb-3">
                        Anda akan menutup paksa sesi shift kasir <strong>{{ $shift->pengguna->nama ?? '-' }}</strong>.
                    </p>
                    <div class="mb-3">
                        <label for="alasan_force_close" class="form-label fw-bold small text-secondary">
                            Alasan Force Close <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="alasan_force_close" name="alasan_force_close" rows="3"
                            placeholder="Tuliskan alasan force close..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-x me-1"></i>Tutup Paksa Shift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

@endsection

