@extends('layouts.app')

@section('title', 'Laporan Penjualan - Ngesis Coffee')
@section('header_title', 'Laporan Penjualan')

@section('content')
<!-- Filter Form -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-body bg-white rounded-4 p-4">
                <form action="{{ route('laporan.index') }}" method="GET" class="row align-items-end g-3" id="filterForm">
                    <!-- Filter Tanggal Dari -->
                    <div class="col-md-2 col-sm-6">
                        <label for="dari" class="form-label text-muted small fw-bold mb-1">Dari Tanggal</label>
                        <input type="date" class="form-control" id="dari" name="dari" value="{{ $dari }}" required>
                    </div>

                    <!-- Filter Tanggal Sampai -->
                    <div class="col-md-2 col-sm-6">
                        <label for="sampai" class="form-label text-muted small fw-bold mb-1">Sampai Tanggal</label>
                        <input type="date" class="form-control" id="sampai" name="sampai" value="{{ $sampai }}" required>
                    </div>

                    <!-- Filter Kasir -->
                    <div class="col-md-2 col-sm-6">
                        <label for="kasir_id" class="form-label text-muted small fw-bold mb-1">Kasir</label>
                        <select class="form-select" id="kasir_id" name="kasir_id" onchange="this.form.submit()">
                            <option value="">Semua Kasir</option>
                            @foreach($kasirs as $k)
                                <option value="{{ $k->id }}" {{ (string)$kasirId === (string)$k->id ? 'selected' : '' }}>
                                    {{ $k->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Filter Jenis Shift -->
                    <div class="col-md-2 col-sm-6">
                        <label for="nama_shift" class="form-label text-muted small fw-bold mb-1">Jenis Shift</label>
                        <select class="form-select" id="nama_shift" name="nama_shift" onchange="this.form.submit()">
                            <option value="">Semua Shift</option>
                            <option value="pagi" {{ $namaShift == 'pagi' ? 'selected' : '' }}>Pagi ☀️</option>
                            <option value="sore" {{ $namaShift == 'sore' ? 'selected' : '' }}>Sore 🌤️</option>
                            <option value="malam" {{ $namaShift == 'malam' ? 'selected' : '' }}>Malam 🌙</option>
                        </select>
                    </div>

                    <!-- Filter Sesi Shift Spesifik -->
                    <div class="col-md-2 col-sm-6">
                        <label for="id_shift" class="form-label text-muted small fw-bold mb-1">Sesi Shift</label>
                        <select class="form-select" id="id_shift" name="id_shift" onchange="this.form.submit()">
                            <option value="">Semua Sesi</option>
                            @foreach($daftarSesiShift as $sesi)
                                <option value="{{ $sesi->id }}" {{ (string)$idShift === (string)$sesi->id ? 'selected' : '' }}>
                                    #{{ $sesi->id }} ({{ ucfirst($sesi->nama_shift) }} - {{ $sesi->pengguna->nama ?? 'Kasir' }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Action Buttons -->
                    <div class="col-md-2 col-sm-12 d-flex gap-2">
                        <button type="submit" class="btn btn-primary flex-fill" style="background-color: #6F4E37; border-color: #6F4E37;">
                            <i class="bi bi-filter"></i> Filter
                        </button>
                        <a href="{{ route('laporan.export', ['dari' => $dari, 'sampai' => $sampai, 'kasir_id' => $kasirId, 'nama_shift' => $namaShift, 'id_shift' => $idShift]) }}" 
                           class="btn btn-success flex-fill" 
                           id="btnExport">
                            <i class="bi bi-file-earmark-excel"></i> Export
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Summary Cards Utama -->
<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card text-white bg-primary shadow-sm h-100 rounded-4 border-0" style="background-color: #4b3621 !important;">
            <div class="card-body p-4">
                <h6 class="card-title text-white-50">Total Transaksi</h6>
                <h3 class="mb-0 fw-bold">{{ number_format($totalTransaksi, 0, ',', '.') }} <small class="fs-6 fw-normal text-white-50">pesanan</small></h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-success shadow-sm h-100 rounded-4 border-0">
            <div class="card-body p-4">
                <h6 class="card-title text-white-50">Total Pendapatan</h6>
                <h3 class="mb-0 fw-bold"><small class="fs-6 fw-normal text-white-50">Rp</small> {{ number_format($totalPendapatan, 0, ',', '.') }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-info shadow-sm h-100 rounded-4 border-0">
            <div class="card-body p-4">
                <h6 class="card-title text-white-50">Rata-rata Transaksi</h6>
                <h3 class="mb-0 fw-bold"><small class="fs-6 fw-normal text-white-50">Rp</small> {{ number_format($rataRata, 0, ',', '.') }}</h3>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card text-white bg-warning text-dark shadow-sm h-100 rounded-4 border-0">
            <div class="card-body p-4">
                <h6 class="card-title text-dark-50">Produk Terlaris</h6>
                <h5 class="mb-0 fw-bold mt-2">{{ $produkTerlaris }}</h5>
            </div>
        </div>
    </div>
</div>

<!-- ─── BREAKDOWN METODE PEMBAYARAN ───────────────────────────────────── -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3 text-success">
                    <i class="bi bi-cash fs-4"></i>
                </div>
                <div>
                    <small class="text-muted d-block fw-semibold">Penjualan Tunai (Cash)</small>
                    <h5 class="fw-bold mb-0 text-success">Rp {{ number_format($penjualanTunai, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle bg-primary bg-opacity-10 p-3 me-3 text-primary">
                    <i class="bi bi-qr-code fs-4"></i>
                </div>
                <div>
                    <small class="text-muted d-block fw-semibold">Penjualan QRIS</small>
                    <h5 class="fw-bold mb-0 text-primary">Rp {{ number_format($penjualanQris, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="rounded-circle bg-info bg-opacity-10 p-3 me-3 text-info">
                    <i class="bi bi-bank fs-4"></i>
                </div>
                <div>
                    <small class="text-muted d-block fw-semibold">Penjualan Transfer Bank</small>
                    <h5 class="fw-bold mb-0 text-info">Rp {{ number_format($penjualanTransfer, 0, ',', '.') }}</h5>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Badge Info Filter Aktif -->
@if($namaKasirAktif || $namaShift || $idShift)
<div class="alert alert-light border shadow-xs rounded-4 py-2 px-3 mb-4 d-flex align-items-center justify-content-between">
    <div>
        <i class="bi bi-info-circle-fill text-primary me-2"></i>
        Filter aktif:
        @if($namaKasirAktif) Kasir: <strong>{{ $namaKasirAktif }}</strong> @endif
        @if($namaShift) &bull; Shift: <strong>{{ ucfirst($namaShift) }}</strong> @endif
        @if($idShift) &bull; Sesi Shift: <strong>#{{ $idShift }}</strong> @endif
    </div>
    <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-x-circle me-1"></i>Reset Filter
    </a>
</div>
@endif

<!-- Tabel Data Laporan Penjualan -->
<div class="card shadow-sm border-0 rounded-4 mb-4">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
        <h5 class="card-title mb-0 fw-bold text-dark">
            <i class="bi bi-receipt me-2" style="color: #6F4E37;"></i>Daftar Transaksi Pesanan
        </h5>
        <span class="badge bg-light text-dark border px-3 py-1">
            {{ $pesanans->total() }} Transaksi
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>Kode Pesanan</th>
                        <th>Tanggal & Jam</th>
                        <th>Sesi Shift</th>
                        <th>Kasir</th>
                        <th class="text-center">Item</th>
                        <th class="text-end">Total Harga</th>
                        <th>Metode Bayar</th>
                        <th class="pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($pesanans as $index => $p)
                    <tr>
                        <td class="ps-4">{{ $pesanans->firstItem() + $index }}</td>
                        <td class="fw-bold">{{ $p->kode_pesanan }}</td>
                        <td>{{ \Carbon\Carbon::parse($p->tgl_pesanan)->format('d-m-Y H:i') }}</td>
                        <td>
                            @if($p->shiftKasir)
                                <a href="{{ route('admin.shift.show', $p->shiftKasir->id) }}" class="badge bg-light text-primary border text-decoration-none">
                                    #{{ $p->shiftKasir->id }} ({{ ucfirst($p->shiftKasir->nama_shift) }})
                                </a>
                            @else
                                <span class="text-muted small">-</span>
                            @endif
                        </td>
                        <td>
                            <i class="bi bi-person me-1 text-secondary"></i>{{ $p->pengguna->nama ?? '-' }}
                        </td>
                        <td class="text-center">
                            {{ $p->itemPesanan->sum('jumlah') }}
                        </td>
                        <td class="text-end fw-bold text-success">Rp {{ number_format($p->total_harga, 0, ',', '.') }}</td>
                        <td><span class="badge bg-secondary rounded-pill px-3">{{ strtoupper($p->metode_bayar) }}</span></td>
                        <td class="pe-4">
                            @if($p->status == 'selesai')
                                <span class="badge bg-success rounded-pill px-3">Selesai</span>
                            @elseif($p->status == 'proses')
                                <span class="badge bg-warning text-dark rounded-pill px-3">Proses</span>
                            @else
                                <span class="badge bg-danger rounded-pill px-3">Batal</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="text-center text-muted py-5">
                            <i class="bi bi-file-earmark-x fs-1 d-block mb-2 opacity-50"></i>
                            Tidak ada data pesanan pada periode dan filter ini.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <tfoot class="table-light fw-bold">
                    <tr>
                        <td colspan="6" class="text-end pe-3">GRAND TOTAL (Selesai):</td>
                        <td class="text-end text-success fs-5">Rp {{ number_format($grandTotal, 0, ',', '.') }}</td>
                        <td colspan="2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white py-3">
        <div class="d-flex justify-content-end mb-0">
            {{ $pesanans->links('pagination::bootstrap-5') }}
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Section PERFORMA PER KASIR -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-people-fill me-2" style="color: #6F4E37;"></i>Performa Penjualan Per Kasir
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 50px;">No</th>
                                <th>Nama Kasir</th>
                                <th class="text-center">Total Transaksi</th>
                                <th class="text-end pe-4">Total Pendapatan</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($performaKasir as $kasir)
                            @php
                                $trx = $kasir->total_transaksi ?? 0;
                                $rev = $kasir->total_pendapatan ?? 0;
                            @endphp
                            <tr>
                                <td class="ps-4">{{ $loop->iteration }}</td>
                                <td class="fw-semibold">
                                    <i class="bi bi-person-circle me-1 text-secondary"></i>
                                    {{ $kasir->nama }}
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-3 py-1 fs-6">
                                        {{ number_format($trx, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-success">
                                    Rp {{ number_format($rev, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Tidak ada data performa kasir pada periode ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Section PENJUALAN PER SHIFT -->
    <div class="col-lg-6">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-header bg-white py-3 px-4 border-bottom">
                <h5 class="card-title mb-0 fw-bold text-dark">
                    <i class="bi bi-clock-history me-2" style="color: #6F4E37;"></i>Penjualan Berdasarkan Jenis Shift
                </h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4" style="width: 50px;">No</th>
                                <th>Jenis Shift</th>
                                <th class="text-center">Jumlah Transaksi</th>
                                <th class="text-end pe-4">Total Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($penjualanPerShift as $shiftItem)
                            <tr>
                                <td class="ps-4">{{ $loop->iteration }}</td>
                                <td>
                                    @if(strtolower($shiftItem->nama_shift) === 'pagi')
                                        <span class="badge" style="background-color: #fef08a; color: #854d0e; padding: 5px 12px; border-radius: 20px;">Pagi ☀️</span>
                                    @elseif(strtolower($shiftItem->nama_shift) === 'sore')
                                        <span class="badge" style="background-color: #e0f2fe; color: #0369a1; padding: 5px 12px; border-radius: 20px;">Sore 🌤️</span>
                                    @else
                                        <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; padding: 5px 12px; border-radius: 20px;">Malam 🌙</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-light text-dark border px-3 py-1 fs-6">
                                        {{ number_format($shiftItem->total_transaksi, 0, ',', '.') }}
                                    </span>
                                </td>
                                <td class="text-end pe-4 fw-bold text-primary">
                                    Rp {{ number_format($shiftItem->total_pendapatan, 0, ',', '.') }}
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center text-muted py-4">
                                    Tidak ada data transaksi per shift pada periode ini.
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Section RIWAYAT SELISIH KAS -->
<div class="card shadow-sm border-0 rounded-4">
    <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
        <div>
            <h5 class="card-title mb-1 fw-bold text-dark">
                <i class="bi bi-exclamation-triangle-fill text-danger me-2"></i>Riwayat Selisih Kas Penutupan Shift
            </h5>
            <small class="text-muted">Daftar sesi shift pada periode ini yang mengalami kelebihan atau kekurangan uang kas fisik laci.</small>
        </div>
        <span class="badge {{ $riwayatSelisihKas->count() > 0 ? 'bg-danger' : 'bg-success' }} px-3 py-2 rounded-pill">
            {{ $riwayatSelisihKas->count() }} Kasus Selisih
        </span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">No</th>
                        <th>Tanggal Shift</th>
                        <th>Sesi</th>
                        <th>Kasir</th>
                        <th>Shift</th>
                        <th>Kas Seharusnya</th>
                        <th>Kas Aktual</th>
                        <th>Selisih Kas</th>
                        <th>Catatan Kasir</th>
                        <th class="pe-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($riwayatSelisihKas as $index => $rsk)
                    @php $sel = (float)$rsk->selisih; @endphp
                    <tr>
                        <td class="ps-4">{{ $index + 1 }}</td>
                        <td>{{ \Carbon\Carbon::parse($rsk->tgl_shift)->translatedFormat('d M Y') }}</td>
                        <td><span class="fw-bold">#{{ $rsk->id }}</span></td>
                        <td>{{ $rsk->pengguna->nama ?? '-' }}</td>
                        <td><span class="badge bg-light text-dark border">{{ ucfirst($rsk->nama_shift) }}</span></td>
                        <td>Rp {{ number_format($rsk->kas_seharusnya, 0, ',', '.') }}</td>
                        <td>Rp {{ number_format($rsk->kas_aktual, 0, ',', '.') }}</td>
                        <td>
                            @if($sel > 0)
                                <span class="badge bg-info text-dark rounded-pill px-2 py-1">+Rp {{ number_format($sel, 0, ',', '.') }} (Lebih)</span>
                            @else
                                <span class="badge bg-danger rounded-pill px-2 py-1">-Rp {{ number_format(abs($sel), 0, ',', '.') }} (Kurang)</span>
                            @endif
                        </td>
                        <td>
                            <small class="text-muted text-truncate d-inline-block" style="max-width: 200px;" title="{{ $rsk->catatan }}">
                                {{ $rsk->catatan ?: '-' }}
                            </small>
                        </td>
                        <td class="pe-4 text-center">
                            <a href="{{ route('admin.shift.show', $rsk->id) }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                <i class="bi bi-eye me-1"></i>Detail Sesi
                            </a>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="10" class="text-center text-success py-4">
                            <i class="bi bi-check-circle-fill fs-2 d-block mb-1"></i>
                            Tidak ada selisih kas pada periode ini (Semua kas fisik sesuai perhitungan sistem).
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
    // Memastikan nilai filter (kasir, shift, dan id_shift) ikut terkirim saat tombol Export Excel ditekan
    document.getElementById('btnExport')?.addEventListener('click', function(e) {
        e.preventDefault();
        const dari = document.getElementById('dari').value;
        const sampai = document.getElementById('sampai').value;
        const kasirId = document.getElementById('kasir_id').value;
        const namaShift = document.getElementById('nama_shift').value;
        const idShift = document.getElementById('id_shift').value;

        const url = new URL("{{ route('laporan.export') }}", window.location.origin);
        if (dari) url.searchParams.set('dari', dari);
        if (sampai) url.searchParams.set('sampai', sampai);
        if (kasirId) url.searchParams.set('kasir_id', kasirId);
        if (namaShift) url.searchParams.set('nama_shift', namaShift);
        if (idShift) url.searchParams.set('id_shift', idShift);

        window.location.href = url.toString();
    });
</script>
@endpush
