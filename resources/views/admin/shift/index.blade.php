@extends('layouts.app')

@section('title', 'Manajemen Shift Kasir - Ngesis Coffee')
@section('header_title', 'Manajemen Shift Kasir')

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

    <!-- Header & Navigasi Tab -->
    <div class="row mb-4 align-items-center">
        <div class="col-md-7">
            <h4 class="fw-bold text-secondary mb-1">
                <i class="bi bi-calendar-check text-warning me-2"></i>Monitoring & Manajemen Shift Kasir
            </h4>
            <p class="text-muted mb-0">Pantau shift aktif secara realtime, periksa rekonsiliasi kas, dan tinjau riwayat kerja kasir.</p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex justify-content-md-end gap-2">
            <a href="{{ route('admin.shift') }}" class="btn btn-primary rounded-pill px-3 shadow-sm fw-semibold" style="background-color: #6F4E37; border-color: #6F4E37;">
                <i class="bi bi-speedometer2 me-1"></i>Monitoring & Riwayat
            </a>
            <a href="{{ route('admin.shift.jadwal') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                <i class="bi bi-clock-history me-1"></i>Pengaturan Jadwal Shift
            </a>
        </div>
    </div>

    <!-- ─── SECTION A: QUICK STATS CARDS ─────────────────────────────────── -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #198754 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3 text-success">
                        <i class="bi bi-person-workspace fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold d-block">Shift Aktif</span>
                        <h3 class="fw-bold mb-0 text-success">{{ $shiftAktifCount }}</h3>
                        <small class="text-muted">sedang bertugas</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #0d6efd !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3 text-primary">
                        <i class="bi bi-check-circle fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold d-block">Selesai Hari Ini</span>
                        <h3 class="fw-bold mb-0 text-primary">{{ $shiftSelesaiHariIniCount }}</h3>
                        <small class="text-muted">sesi tertutup</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid #6F4E37 !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle p-3 me-3" style="background-color: rgba(111,78,55,0.1); color: #6F4E37;">
                        <i class="bi bi-cash-stack fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold d-block">Penjualan Hari Ini</span>
                        <h4 class="fw-bold mb-0" style="color: #6F4E37;">Rp {{ number_format($totalPenjualanHariIni, 0, ',', '.') }}</h4>
                        <small class="text-muted">transaksi selesai</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="border-left: 4px solid {{ $shiftSelisihCount > 0 ? '#dc3545' : '#6c757d' }} !important;">
                <div class="card-body p-3 d-flex align-items-center">
                    <div class="rounded-circle {{ $shiftSelisihCount > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary' }} p-3 me-3">
                        <i class="bi bi-exclamation-diamond fs-3"></i>
                    </div>
                    <div>
                        <span class="text-muted small fw-semibold d-block">Ada Selisih Kas</span>
                        <h3 class="fw-bold mb-0 {{ $shiftSelisihCount > 0 ? 'text-danger' : 'text-secondary' }}">{{ $shiftSelisihCount }}</h3>
                        <small class="text-muted">perlu diperiksa</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Kasir yang Sedang Bertugas -->
    @if($kasirBertugas->count() > 0)
    <div class="alert alert-light border shadow-xs rounded-4 p-3 mb-4 d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-success rounded-pill px-3 py-2">
                <span class="spinner-grow spinner-grow-sm me-1" style="width: 0.4rem; height: 0.4rem;"></span> Kasir On-Duty:
            </span>
            <div class="d-flex flex-wrap gap-2">
                @foreach($kasirBertugas as $kb)
                    <span class="badge bg-white text-dark border px-3 py-2 rounded-pill shadow-xs">
                        <i class="bi bi-person-fill text-success me-1"></i>{{ $kb->nama }}
                    </span>
                @endforeach
            </div>
        </div>
        <small class="text-muted">Live update dari sistem POS</small>
    </div>
    @endif

    <!-- ─── SECTION A: TABEL SHIFT AKTIF (REALTIME) ───────────────────────── -->
    <div class="card border-0 shadow-sm rounded-4 mb-5">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-secondary mb-0">
                <i class="bi bi-play-circle text-success me-2"></i>Sesi Shift Kasir yang Sedang Aktif
            </h5>
            <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-1 rounded-pill">
                {{ $shiftAktifList->count() }} Sesi Aktif
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 50px;">No</th>
                            <th>Nama Kasir</th>
                            <th>Jenis Shift</th>
                            <th>Waktu Mulai Aktual</th>
                            <th>Durasi Berjalan</th>
                            <th>Modal Awal</th>
                            <th>Transaksi Berhasil</th>
                            <th>Total Penjualan</th>
                            <th>Status Shift</th>
                            <th class="pe-4 text-center" style="width: 220px;">Aksi Admin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shiftAktifList as $index => $shift)
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="rounded-circle bg-light border text-secondary d-flex align-items-center justify-content-center me-2" style="width: 36px; height: 36px; font-weight: 600;">
                                        {{ strtoupper(substr($shift->pengguna->nama ?? 'K', 0, 1)) }}
                                    </div>
                                    <div>
                                        <span class="fw-bold text-dark d-block">{{ $shift->pengguna->nama ?? '-' }}</span>
                                        <small class="text-muted">Sesi #{{ $shift->id }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if(strtolower($shift->nama_shift) === 'pagi')
                                    <span class="badge" style="background-color: #fef08a; color: #854d0e; font-weight: 600; padding: 6px 12px; border-radius: 20px;">
                                        <i class="bi bi-sun me-1"></i>Pagi
                                    </span>
                                @elseif(strtolower($shift->nama_shift) === 'sore')
                                    <span class="badge" style="background-color: #e0f2fe; color: #0369a1; font-weight: 600; padding: 6px 12px; border-radius: 20px;">
                                        <i class="bi bi-cloud-sun me-1"></i>Sore
                                    </span>
                                @else
                                    <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; font-weight: 600; padding: 6px 12px; border-radius: 20px;">
                                        <i class="bi bi-moon-stars me-1"></i>Malam
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">
                                    <i class="bi bi-clock me-1 text-primary"></i>
                                    {{ $shift->waktu_mulai ? $shift->waktu_mulai->format('H:i') : ($shift->jam_mulai ? \Carbon\Carbon::parse($shift->jam_mulai)->format('H:i') : '-') }}
                                </span>
                                <small class="d-block text-muted">
                                    {{ \Carbon\Carbon::parse($shift->tgl_shift)->translatedFormat('d M Y') }}
                                </small>
                            </td>
                            <td>
                                <span class="text-primary fw-semibold small d-inline-flex align-items-center">
                                    <span class="spinner-grow spinner-grow-sm text-primary me-2" role="status" style="width: 0.5rem; height: 0.5rem;"></span>
                                    {{ $shift->durasi_berjalan }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-success">
                                    Rp {{ number_format($shift->modal_awal, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border px-3 py-1 fs-6">
                                    {{ $shift->live_trx ?? 0 }} pesanan
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-primary">
                                    Rp {{ number_format($shift->live_penjualan ?? 0, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-success rounded-pill px-3 py-2 shadow-sm">
                                    <i class="bi bi-record-circle me-1"></i>Aktif
                                </span>
                            </td>
                            <td class="pe-4 text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <a href="{{ route('admin.shift.show', $shift->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3" title="Lihat detail sesi dan transaksi">
                                        <i class="bi bi-eye me-1"></i>Detail
                                    </a>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="bukaForceCloseModal({{ $shift->id }}, '{{ addslashes($shift->pengguna->nama ?? 'Kasir') }}', '{{ ucfirst($shift->nama_shift) }}')">
                                        <i class="bi bi-shield-x me-1"></i>Force Close
                                    </button>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-5">
                                <i class="bi bi-door-closed fs-1 d-block mb-2 opacity-50"></i>
                                <h6 class="fw-bold mb-1">Tidak ada sesi shift kasir yang aktif saat ini.</h6>
                                <small class="text-muted">Data akan otomatis muncul segera setelah kasir memulai shift dari POS.</small>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ─── SECTION C: RIWAYAT SESI SHIFT DENGAN FILTER ───────────────────── -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 px-4 border-bottom">
            <h5 class="fw-bold text-secondary mb-3">
                <i class="bi bi-clock-history text-primary me-2"></i>Riwayat Sesi Shift Kasir
            </h5>

            <!-- Filter Multi-Kriteria -->
            <form action="{{ route('admin.shift') }}" method="GET" class="row g-2 align-items-end">
                <div class="col-md-2 col-sm-6">
                    <label for="dari" class="form-label small fw-semibold text-muted mb-1">Dari Tanggal</label>
                    <input type="date" class="form-control form-control-sm" id="dari" name="dari" value="{{ request('dari') }}">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="sampai" class="form-label small fw-semibold text-muted mb-1">Sampai Tanggal</label>
                    <input type="date" class="form-control form-control-sm" id="sampai" name="sampai" value="{{ request('sampai') }}">
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="id_pengguna" class="form-label small fw-semibold text-muted mb-1">Kasir</label>
                    <select class="form-select form-select-sm" id="id_pengguna" name="id_pengguna">
                        <option value="">Semua Kasir</option>
                        @foreach($daftarKasir as $kasir)
                            <option value="{{ $kasir->id }}" {{ (string)request('id_pengguna') === (string)$kasir->id ? 'selected' : '' }}>
                                {{ $kasir->nama }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="nama_shift" class="form-label small fw-semibold text-muted mb-1">Jenis Shift</label>
                    <select class="form-select form-select-sm" id="nama_shift" name="nama_shift">
                        <option value="">Semua Shift</option>
                        @foreach($jenisShiftList as $js)
                            <option value="{{ $js->nama_shift }}" {{ strtolower(request('nama_shift')) === strtolower($js->nama_shift) ? 'selected' : '' }}>
                                {{ ucfirst($js->nama_shift) }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 col-sm-6">
                    <label for="status_pemeriksaan" class="form-label small fw-semibold text-muted mb-1">Pemeriksaan / Selisih</label>
                    <select class="form-select form-select-sm" id="status_pemeriksaan" name="status_pemeriksaan">
                        <option value="">Semua Status</option>
                        <option value="perlu_pemeriksaan" {{ request('status_pemeriksaan') === 'perlu_pemeriksaan' ? 'selected' : '' }}>⚠️ Perlu Pemeriksaan</option>
                        <option value="ada_selisih" {{ request('status_pemeriksaan') === 'ada_selisih' ? 'selected' : '' }}>Ada Selisih Kas</option>
                        <option value="belum_diperiksa" {{ request('status_pemeriksaan') === 'belum_diperiksa' ? 'selected' : '' }}>Belum Diperiksa</option>
                        <option value="sudah_diperiksa" {{ request('status_pemeriksaan') === 'sudah_diperiksa' ? 'selected' : '' }}>Sudah Diperiksa</option>
                    </select>
                </div>
                <div class="col-md-2 col-sm-6 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill" style="background-color: #6F4E37; border-color: #6F4E37;">
                        <i class="bi bi-filter me-1"></i>Filter
                    </button>
                    @if(request()->hasAny(['dari', 'sampai', 'id_pengguna', 'nama_shift', 'status_pemeriksaan', 'status']))
                        <a href="{{ route('admin.shift') }}" class="btn btn-sm btn-outline-secondary" aria-label="Reset filter" title="Reset filter">
                            <i class="bi bi-x-circle" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 50px;">No</th>
                            <th>Tanggal & Waktu</th>
                            <th>Kasir</th>
                            <th>Shift</th>
                            <th>Modal Awal</th>
                            <th>Trx</th>
                            <th>Total Penjualan</th>
                            <th>Kas Seharusnya</th>
                            <th>Kas Aktual</th>
                            <th>Selisih Kas</th>
                            <th>Status & Verifikasi</th>
                            <th class="pe-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($shiftRiwayat as $index => $r)
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">
                                {{ $shiftRiwayat->firstItem() + $index }}
                            </td>
                            <td>
                                <span class="fw-bold text-dark d-block">
                                    {{ \Carbon\Carbon::parse($r->tgl_shift)->translatedFormat('d M Y') }}
                                </span>
                                <small class="text-muted">
                                    {{ $r->jam_mulai ? \Carbon\Carbon::parse($r->jam_mulai)->format('H:i') : '-' }} s/d 
                                    {{ $r->jam_selesai ? \Carbon\Carbon::parse($r->jam_selesai)->format('H:i') : 'Aktif' }}
                                </small>
                            </td>
                            <td>
                                <span class="fw-bold text-secondary">{{ $r->pengguna->nama ?? '-' }}</span>
                                <small class="d-block text-muted">Sesi #{{ $r->id }}</small>
                            </td>
                            <td>
                                @if(strtolower($r->nama_shift) === 'pagi')
                                    <span class="badge" style="background-color: #fef08a; color: #854d0e; padding: 5px 10px; border-radius: 20px;">Pagi</span>
                                @elseif(strtolower($r->nama_shift) === 'sore')
                                    <span class="badge" style="background-color: #e0f2fe; color: #0369a1; padding: 5px 10px; border-radius: 20px;">Sore</span>
                                @else
                                    <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; padding: 5px 10px; border-radius: 20px;">Malam</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">
                                    Rp {{ number_format($r->modal_awal, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ $r->jumlah_transaksi }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-primary">
                                    Rp {{ number_format($r->total_penjualan, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-semibold text-dark">
                                    Rp {{ number_format($r->kas_seharusnya, 0, ',', '.') }}
                                </span>
                            </td>
                            <td>
                                @if($r->kas_aktual !== null)
                                    <span class="fw-semibold text-dark">
                                        Rp {{ number_format($r->kas_aktual, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                @if($r->status === 'selesai' && $r->kas_aktual !== null)
                                    @php $selisih = (float) $r->selisih; @endphp
                                    @if(abs($selisih) < 0.01)
                                        <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2 py-1 rounded-pill">
                                            Pas
                                        </span>
                                    @elseif($selisih > 0)
                                        <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1 rounded-pill" title="Surplus">
                                            +Rp {{ number_format($selisih, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill" title="Defisit">
                                            -Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                        </span>
                                    @endif
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td>
                                {{-- Badge Status Sesi --}}
                                @if($r->status === 'aktif')
                                    <span class="badge bg-success rounded-pill px-2 py-1">Aktif</span>
                                @elseif($r->is_force_close)
                                    <span class="badge bg-danger rounded-pill px-2 py-1" title="Ditutup paksa: {{ $r->alasan_force_close }}">Force Closed</span>
                                @else
                                    <span class="badge bg-secondary rounded-pill px-2 py-1">Selesai</span>
                                @endif

                                {{-- Badge Status Pemeriksaan Admin --}}
                                @if($r->status === 'selesai')
                                    @if($r->status_pemeriksaan === 'sudah_diperiksa')
                                        <span class="badge bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25 rounded-pill px-2 py-1 d-block mt-1">
                                            <i class="bi bi-check2-all me-1"></i>Diperiksa
                                        </span>
                                    @elseif(abs((float)$r->selisih) > 0.01)
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1 d-block mt-1 fw-bold">
                                            <i class="bi bi-exclamation-triangle-fill me-1"></i>Perlu Pemeriksaan
                                        </span>
                                    @else
                                        <span class="badge bg-light text-muted border rounded-pill px-2 py-1 d-block mt-1">
                                            Belum Diperiksa
                                        </span>
                                    @endif
                                @endif
                            </td>
                            <td class="pe-4 text-center">
                                <a href="{{ route('admin.shift.show', $r->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                    <i class="bi bi-journal-text me-1"></i>Detail & Periksa
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center text-muted py-5">
                                <i class="bi bi-inbox text-muted" style="font-size: 2rem;"></i>
                                <p class="mt-2 mb-0">Tidak ada riwayat sesi shift yang sesuai dengan filter.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Paginasi -->
            @if($shiftRiwayat->hasPages())
            <div class="d-flex justify-content-between align-items-center p-3 border-top">
                <small class="text-muted">
                    Menampilkan {{ $shiftRiwayat->firstItem() ?? 0 }} - {{ $shiftRiwayat->lastItem() ?? 0 }} dari total {{ $shiftRiwayat->total() }} shift
                </small>
                <div>
                    {{ $shiftRiwayat->links('pagination::bootstrap-5') }}
                </div>
            </div>
            @endif
        </div>
    </div>

</div>

{{-- MODAL FORCE CLOSE OLEH ADMIN --}}
<div class="modal fade" id="modalForceClose" tabindex="-1" aria-labelledby="modalForceCloseLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-danger" id="modalForceCloseLabel">
                    <i class="bi bi-shield-x text-danger me-2"></i>Force Close Sesi Shift Kasir
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form id="formForceClose" method="POST" action="">
                @csrf
                <div class="modal-body py-3">
                    <p class="text-muted mb-3">
                        Anda akan mengakhiri paksa sesi shift kasir <strong id="fcKasirNama">-</strong> (<span id="fcShiftNama">-</span>).
                    </p>
                    <div class="alert alert-warning border-0 rounded-3 small mb-3">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i>
                        Aksi ini akan mengunci sesi shift secara permanen. Kasir tidak dapat melakukan transaksi baru sampai memulai shift baru. Tindakan ini dicatat ke dalam audit trail sistem.
                    </div>
                    <div class="mb-3">
                        <label for="alasan_force_close" class="form-label fw-bold small text-secondary">
                            Alasan Force Close <span class="text-danger">*</span>
                        </label>
                        <textarea class="form-control" id="alasan_force_close" name="alasan_force_close" rows="3"
                            placeholder="Contoh: Kasir lupa menutup shift saat pergantian jam kerja / kendala operasional mendadak..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-shield-x me-1"></i>Konfirmasi Force Close
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function bukaForceCloseModal(shiftId, kasirNama, shiftNama) {
        document.getElementById('fcKasirNama').textContent = kasirNama;
        document.getElementById('fcShiftNama').textContent = shiftNama;
        document.getElementById('formForceClose').action = `{{ url('/admin/shift') }}/${shiftId}/force-close`;
        const modal = new bootstrap.Modal(document.getElementById('modalForceClose'));
        modal.show();
    }
</script>
@endpush

@endsection
