@extends('layouts.app')

@section('title', 'Dashboard Analitik Admin - Ngesis Coffee')
@section('header_title', 'Dashboard Analitik')

@section('content')
<div class="container-fluid px-0">

    <!-- Header & Filter Periode Global -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-body p-4">
            <div class="row align-items-center g-3">
                <div class="col-lg-6">
                    <div class="d-flex align-items-center">
                        <div class="bg-primary bg-opacity-10 text-primary rounded-circle p-3 me-3 d-flex align-items-center justify-content-center" style="width: 52px; height: 52px; color: #6F4E37 !important;">
                            <i class="bi bi-graph-up-arrow fs-4"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-secondary mb-1">Performa Bisnis & Analitik</h4>
                            <p class="text-muted small mb-0">
                                <i class="bi bi-calendar3 me-1"></i> Periode: <strong class="text-dark">{{ $labelPeriode }}</strong>
                                <span class="mx-1">•</span>
                                <span class="badge bg-light text-secondary border">{{ $labelPembanding }}</span>
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Filter Tombol Periode -->
                <div class="col-lg-6 text-lg-end">
                    <div class="d-inline-flex flex-wrap gap-1 p-1 bg-light rounded-pill border">
                        <a href="{{ route('admin.dashboard', ['periode' => 'today']) }}" 
                           class="btn btn-sm rounded-pill px-3 fw-semibold {{ $periode === 'today' ? 'btn-primary shadow-xs' : 'btn-light text-secondary' }}"
                           @if($periode === 'today') style="background-color: #6F4E37; border-color: #6F4E37;" @endif>
                            Hari Ini
                        </a>
                        <a href="{{ route('admin.dashboard', ['periode' => '7_days']) }}" 
                           class="btn btn-sm rounded-pill px-3 fw-semibold {{ $periode === '7_days' ? 'btn-primary shadow-xs' : 'btn-light text-secondary' }}"
                           @if($periode === '7_days') style="background-color: #6F4E37; border-color: #6F4E37;" @endif>
                            7 Hari
                        </a>
                        <a href="{{ route('admin.dashboard', ['periode' => '30_days']) }}" 
                           class="btn btn-sm rounded-pill px-3 fw-semibold {{ $periode === '30_days' ? 'btn-primary shadow-xs' : 'btn-light text-secondary' }}"
                           @if($periode === '30_days') style="background-color: #6F4E37; border-color: #6F4E37;" @endif>
                            30 Hari
                        </a>
                        <a href="{{ route('admin.dashboard', ['periode' => 'this_month']) }}" 
                           class="btn btn-sm rounded-pill px-3 fw-semibold {{ $periode === 'this_month' ? 'btn-primary shadow-xs' : 'btn-light text-secondary' }}"
                           @if($periode === 'this_month') style="background-color: #6F4E37; border-color: #6F4E37;" @endif>
                            Bulan Ini
                        </a>
                        <button type="button" class="btn btn-sm rounded-pill px-3 fw-semibold {{ $periode === 'custom' ? 'btn-primary shadow-xs' : 'btn-light text-secondary' }}"
                                @if($periode === 'custom') style="background-color: #6F4E37; border-color: #6F4E37;" @endif
                                data-bs-toggle="collapse" data-bs-target="#collapseCustomDate">
                            <i class="bi bi-calendar-range me-1"></i>Kustom
                        </button>
                    </div>
                </div>
            </div>

            <!-- Form Rentang Tanggal Kustom (Collapse) -->
            <div class="collapse {{ $periode === 'custom' ? 'show' : '' }} mt-3 pt-3 border-top" id="collapseCustomDate">
                <form action="{{ route('admin.dashboard') }}" method="GET" class="row g-2 align-items-end justify-content-lg-end">
                    <input type="hidden" name="periode" value="custom">
                    <div class="col-sm-4 col-md-3">
                        <label for="start_date" class="form-label small fw-bold text-secondary mb-1">Dari Tanggal</label>
                        <input type="date" id="start_date" name="start_date" class="form-control form-control-sm rounded-3" value="{{ $customStart ?? \Carbon\Carbon::today()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-sm-4 col-md-3">
                        <label for="end_date" class="form-label small fw-bold text-secondary mb-1">Sampai Tanggal</label>
                        <input type="date" id="end_date" name="end_date" class="form-control form-control-sm rounded-3" value="{{ $customEnd ?? \Carbon\Carbon::today()->format('Y-m-d') }}" required>
                    </div>
                    <div class="col-sm-4 col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3 fw-semibold" style="background-color: #6F4E37; border-color: #6F4E37;">
                            <i class="bi bi-filter me-1"></i> Terapkan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- 1. KPI Cards (4 Metrik Utama dengan Perbandingan Periode Sebelumnya) -->
    <div class="row g-3 mb-4">
        <!-- KPI 1: Total Omzet -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 position-relative overflow-hidden" style="background: linear-gradient(135deg, #6F4E37, #4e3523); color: white;">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-normal text-white-50">Total Penjualan (Omzet)</span>
                        <div class="bg-white bg-opacity-20 rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-cash-stack fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold mb-2">Rp {{ number_format($omzet, 0, ',', '.') }}</h3>
                    <div class="d-flex align-items-center small">
                        @if($diffOmzetPersen > 0)
                            <span class="badge bg-success bg-opacity-75 text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-up-right me-1"></i>+{{ $diffOmzetPersen }}%
                            </span>
                        @elseif($diffOmzetPersen < 0)
                            <span class="badge bg-danger bg-opacity-75 text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-down-right me-1"></i>{{ $diffOmzetPersen }}%
                            </span>
                        @else
                            <span class="badge bg-secondary bg-opacity-50 text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-dash me-1"></i>0%
                            </span>
                        @endif
                        <span class="text-white-50">{{ $labelPembanding }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 2: Jumlah Transaksi Berhasil -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-success border-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-muted">Transaksi Berhasil</span>
                        <div class="bg-success bg-opacity-10 text-success rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-cart-check fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">{{ number_format($transaksi, 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">order</span></h3>
                    <div class="d-flex align-items-center small">
                        @if($diffTransaksiPersen > 0)
                            <span class="badge bg-success text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-up-right me-1"></i>+{{ $diffTransaksiPersen }}%
                            </span>
                        @elseif($diffTransaksiPersen < 0)
                            <span class="badge bg-danger text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-down-right me-1"></i>{{ $diffTransaksiPersen }}%
                            </span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-dash me-1"></i>0%
                            </span>
                        @endif
                        <span class="text-muted">{{ $labelPembanding }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 3: Rata-Rata Nilai Transaksi (AOV) -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-info border-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-muted">Rata-Rata Transaksi (AOV)</span>
                        <div class="bg-info bg-opacity-10 text-info rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-receipt-cutoff fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">Rp {{ number_format($aov, 0, ',', '.') }}</h3>
                    <div class="d-flex align-items-center small">
                        @if($diffAovPersen > 0)
                            <span class="badge bg-success text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-up-right me-1"></i>+{{ $diffAovPersen }}%
                            </span>
                        @elseif($diffAovPersen < 0)
                            <span class="badge bg-danger text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-down-right me-1"></i>{{ $diffAovPersen }}%
                            </span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-dash me-1"></i>0%
                            </span>
                        @endif
                        <span class="text-muted">{{ $labelPembanding }}</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- KPI 4: Unit Produk Terjual -->
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-4 h-100 bg-white border-start border-warning border-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="small fw-bold text-muted">Produk Terjual</span>
                        <div class="bg-warning bg-opacity-10 text-warning rounded-circle p-2 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                            <i class="bi bi-cup-hot fs-5"></i>
                        </div>
                    </div>
                    <h3 class="fw-bold text-dark mb-2">{{ number_format($unitTerjual, 0, ',', '.') }} <span class="fs-6 fw-normal text-muted">cup / porsi</span></h3>
                    <div class="d-flex align-items-center small">
                        @if($diffUnitPersen > 0)
                            <span class="badge bg-success text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-up-right me-1"></i>+{{ $diffUnitPersen }}%
                            </span>
                        @elseif($diffUnitPersen < 0)
                            <span class="badge bg-danger text-white px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-arrow-down-right me-1"></i>{{ $diffUnitPersen }}%
                            </span>
                        @else
                            <span class="badge bg-light text-secondary border px-2 py-1 rounded-pill me-2">
                                <i class="bi bi-dash me-1"></i>0%
                            </span>
                        @endif
                        <span class="text-muted">{{ $labelPembanding }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 2. Grafik Tren Penjualan & Transaksi -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-secondary mb-0">
                    <i class="bi bi-graph-up me-2 text-primary"></i>Tren Penjualan & Frekuensi Transaksi
                </h5>
                <small class="text-muted">Pergerakan omzet dan jumlah transaksi pada periode terpilih</small>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill small">
                    <i class="bi bi-info-circle me-1"></i>{{ count($chartTrendLabels) }} Titik Pengukuran
                </span>
            </div>
        </div>
        <div class="card-body p-4">
            <div style="height: 320px; position: relative;">
                <canvas id="trendChart"></canvas>
            </div>
        </div>
    </div>

    <!-- 3. Dua Kolom: Metode Pembayaran & Analisis Jam Ramai -->
    <div class="row g-4 mb-4">
        <!-- Metode Pembayaran (Donut Chart) -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="bi bi-pie-chart me-2 text-primary"></i>Metode Pembayaran
                        </h6>
                        <small class="text-muted">Perbandingan Tunai, QRIS, & Transfer</small>
                    </div>
                </div>
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div style="height: 220px; position: relative;" class="mb-3">
                        <canvas id="paymentChart"></canvas>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-borderless align-middle mb-0">
                            <tbody>
                                <tr class="border-bottom">
                                    <td>
                                        <i class="bi bi-circle-fill me-2" style="color: #28a745;"></i>
                                        <strong>Tunai (Cash)</strong>
                                    </td>
                                    <td class="text-muted small">{{ $paymentSummary['tunai']['count'] }} trx</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($paymentSummary['tunai']['omzet'], 0, ',', '.') }}</td>
                                    <td class="text-end text-success fw-bold" style="width: 60px;">{{ $paymentSummary['tunai']['persen'] }}%</td>
                                </tr>
                                <tr class="border-bottom">
                                    <td>
                                        <i class="bi bi-circle-fill me-2" style="color: #fd7e14;"></i>
                                        <strong>QRIS</strong>
                                    </td>
                                    <td class="text-muted small">{{ $paymentSummary['qris']['count'] }} trx</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($paymentSummary['qris']['omzet'], 0, ',', '.') }}</td>
                                    <td class="text-end text-warning fw-bold" style="width: 60px;">{{ $paymentSummary['qris']['persen'] }}%</td>
                                </tr>
                                <tr>
                                    <td>
                                        <i class="bi bi-circle-fill me-2" style="color: #0d6efd;"></i>
                                        <strong>Transfer Bank</strong>
                                    </td>
                                    <td class="text-muted small">{{ $paymentSummary['transfer']['count'] }} trx</td>
                                    <td class="text-end fw-semibold">Rp {{ number_format($paymentSummary['transfer']['omzet'], 0, ',', '.') }}</td>
                                    <td class="text-end text-primary fw-bold" style="width: 60px;">{{ $paymentSummary['transfer']['persen'] }}%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Analisis Jam Ramai (Peak Hours Bar Chart) -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="bi bi-clock-history me-2 text-primary"></i>Distribusi Jam Ramai (Peak Hours)
                        </h6>
                        <small class="text-muted">Kepadatan transaksi pelanggan berdasarkan jam operasional (00:00 - 23:00)</small>
                    </div>
                    @if($busiestCount > 0)
                        <span class="badge bg-warning text-dark border px-3 py-2 rounded-pill small">
                            <i class="bi bi-fire text-danger me-1"></i>Puncak: Jam {{ $busiestHour }}:00 ({{ $busiestCount }} order)
                        </span>
                    @endif
                </div>
                <div class="card-body p-4">
                    <div style="height: 290px; position: relative;">
                        <canvas id="peakHoursChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- 4. Produk Terlaris (Ranking Produk Berdasarkan Unit & Omzet) -->
    <div class="card border-0 shadow-sm rounded-4 mb-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <h5 class="fw-bold text-secondary mb-0">
                    <i class="bi bi-trophy me-2 text-warning"></i>10 Produk Terlaris (Top Selling)
                </h5>
                <small class="text-muted">Ranking produk berdasarkan volume unit terjual dan kontribusi omzet</small>
            </div>
            <a href="{{ route('produk.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-box-seam me-1"></i>Katalog Produk
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 80px;">Peringkat</th>
                            <th>Produk</th>
                            <th>Kategori</th>
                            <th class="text-end">Harga Satuan</th>
                            <th class="text-center">Unit Terjual</th>
                            <th class="text-end pe-4">Total Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php 
                            $maxUnit = $topProducts->max('total_unit') ?: 1;
                        @endphp
                        @forelse($topProducts as $idx => $tp)
                        <tr>
                            <td class="ps-4">
                                @if($idx == 0)
                                    <span class="badge rounded-circle p-2 bg-warning text-dark fw-bold" style="width: 32px; height: 32px;">🥇</span>
                                @elseif($idx == 1)
                                    <span class="badge rounded-circle p-2 bg-secondary text-white fw-bold" style="width: 32px; height: 32px;">🥈</span>
                                @elseif($idx == 2)
                                    <span class="badge rounded-circle p-2 text-white fw-bold" style="background-color: #cd7f32; width: 32px; height: 32px;">🥉</span>
                                @else
                                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1 fw-bold">#{{ $idx + 1 }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if($tp->produk && $tp->produk->foto)
                                        <img src="{{ asset('storage/' . $tp->produk->foto) }}" alt="{{ $tp->produk->nama_produk }}" class="rounded-3 me-3 object-fit-cover shadow-xs" width="42" height="42">
                                    @else
                                        <div class="rounded-3 me-3 d-flex align-items-center justify-content-center bg-light text-muted border" style="width: 42px; height: 42px;">
                                            <i class="bi bi-cup-hot fs-5"></i>
                                        </div>
                                    @endif
                                    <div>
                                        <strong class="text-dark d-block">{{ $tp->produk->nama_produk ?? 'Produk Dihapus' }}</strong>
                                        <small class="text-muted">ID: #{{ $tp->id_produk }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border rounded-pill px-3 py-1">
                                    {{ $tp->produk->kategori->nama ?? 'Tanpa Kategori' }}
                                </span>
                            </td>
                            <td class="text-end text-muted">
                                Rp {{ number_format($tp->produk->harga ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="text-center">
                                <strong class="fs-6 text-primary">{{ number_format($tp->total_unit, 0, ',', '.') }}</strong>
                                <small class="text-muted d-block">unit</small>
                                <div class="progress mt-1 mx-auto" style="height: 4px; width: 80px;">
                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ round(($tp->total_unit / $maxUnit) * 100) }}%"></div>
                                </div>
                            </td>
                            <td class="text-end pe-4 fw-bold text-success fs-6">
                                Rp {{ number_format($tp->total_omzet, 0, ',', '.') }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary opacity-50"></i>
                                Belum ada data penjualan produk pada periode terpilih.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- 5. Dua Kolom: Analitik Shift & Peringatan Stok -->
    <div class="row g-4 mb-4">
        <!-- Analitik Shift Kasir -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="bi bi-calendar-check me-2 text-primary"></i>Aktivitas & Analitik Shift
                        </h6>
                        <small class="text-muted">Status sesi shift kasir dan omzet antarshift</small>
                    </div>
                    <a href="{{ route('admin.shift') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                        Kelola Shift
                    </a>
                </div>
                <div class="card-body p-4">
                    <!-- Status Sesi Shift Saat Ini -->
                    <div class="row g-2 mb-4 text-center">
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-4 border">
                                <span class="d-block small text-muted mb-1">Shift Aktif</span>
                                <h4 class="fw-bold mb-0 text-primary">{{ $shiftAktifCount }}</h4>
                                <small class="text-muted">kasir bertugas</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-4 border">
                                <span class="d-block small text-muted mb-1">Shift Selesai</span>
                                <h4 class="fw-bold mb-0 text-success">{{ $shiftSelesaiPeriode }}</h4>
                                <small class="text-muted">sesi periode ini</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-3 bg-light rounded-4 border">
                                <span class="d-block small text-muted mb-1">Butuh Periksa</span>
                                <h4 class="fw-bold mb-0 {{ $shiftButuhPeriksaCount > 0 ? 'text-danger' : 'text-secondary' }}">{{ $shiftButuhPeriksaCount }}</h4>
                                <small class="text-muted">menunggu audit</small>
                            </div>
                        </div>
                    </div>

                    <!-- Omzet Per Jenis Shift -->
                    <h6 class="fw-bold text-secondary mb-3 small text-uppercase letter-spacing-1">
                        <i class="bi bi-pie-chart-fill me-1 text-primary"></i>Perbandingan Penjualan Antarshift
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Jenis Shift</th>
                                    <th class="text-center">Jumlah Transaksi</th>
                                    <th class="text-end">Total Penjualan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td>
                                        <span class="badge bg-warning text-dark px-3 py-1 rounded-pill fw-semibold">Pagi</span>
                                        <small class="text-muted ms-1">(07:00 - 15:00)</small>
                                    </td>
                                    <td class="text-center">{{ $shiftSummary['pagi']['transaksi'] ?? 0 }} order</td>
                                    <td class="text-end fw-bold text-dark">Rp {{ number_format($shiftSummary['pagi']['omzet'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="badge bg-info text-white px-3 py-1 rounded-pill fw-semibold">Sore</span>
                                        <small class="text-muted ms-1">(15:00 - 23:00)</small>
                                    </td>
                                    <td class="text-center">{{ $shiftSummary['sore']['transaksi'] ?? 0 }} order</td>
                                    <td class="text-end fw-bold text-dark">Rp {{ number_format($shiftSummary['sore']['omzet'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                                <tr>
                                    <td>
                                        <span class="badge bg-dark text-white px-3 py-1 rounded-pill fw-semibold">Malam</span>
                                        <small class="text-muted ms-1">(23:00 - 07:00)</small>
                                    </td>
                                    <td class="text-center">{{ $shiftSummary['malam']['transaksi'] ?? 0 }} order</td>
                                    <td class="text-end fw-bold text-dark">Rp {{ number_format($shiftSummary['malam']['omzet'] ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peringatan Stok (Stock Alert) -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="bi bi-exclamation-triangle text-danger me-2"></i>Peringatan Stok Produk
                        </h6>
                        <small class="text-muted">Item yang mencapai atau di bawah batas minimum persediaan</small>
                    </div>
                    <a href="{{ route('stok.index') }}" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                        <i class="bi bi-plus-lg me-1"></i>Restock
                    </a>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex gap-2 mb-3">
                        <div class="p-2 px-3 bg-danger bg-opacity-10 text-danger rounded-3 flex-fill text-center small fw-semibold">
                            <i class="bi bi-x-circle me-1"></i>Habis: {{ $totalStokKritis }} Produk
                        </div>
                        <div class="p-2 px-3 bg-warning bg-opacity-10 text-dark rounded-3 flex-fill text-center small fw-semibold">
                            <i class="bi bi-exclamation-circle me-1"></i>Menipis: {{ $totalStokMenipis }} Produk
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead class="table-light small">
                                <tr>
                                    <th>Produk</th>
                                    <th class="text-center">Sisa Stok</th>
                                    <th class="text-center">Min. Stok</th>
                                    <th class="text-center">Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stokPeringatan as $sp)
                                <tr>
                                    <td>
                                        <strong class="text-dark d-block">{{ $sp->nama_produk }}</strong>
                                        <small class="text-muted">{{ $sp->kategori->nama ?? 'Tanpa Kategori' }}</small>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold {{ $sp->stok == 0 ? 'text-danger' : 'text-warning' }} fs-6">
                                            {{ $sp->stok }}
                                        </span>
                                    </td>
                                    <td class="text-center text-muted small">
                                        {{ $sp->stok_minimum ?? 5 }}
                                    </td>
                                    <td class="text-center">
                                        @if($sp->stok == 0)
                                            <span class="badge bg-danger rounded-pill px-2 py-1">Habis</span>
                                        @else
                                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1">Menipis</span>
                                        @endif
                                    </td>
                                    <td class="text-end">
                                        <a href="{{ route('stok.index') }}" class="btn btn-sm btn-light border rounded-pill px-2" aria-label="Kelola stok {{ $sp->nama_produk }}" title="Kelola Stok">
                                            <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-4 text-success">
                                        <i class="bi bi-check-circle fs-3 d-block mb-1"></i>
                                        Semua persediaan produk aman di atas batas minimum.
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

    <!-- 6. Transaksi Terbaru & Navigasi Cepat -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <div>
                <h6 class="fw-bold text-secondary mb-0">
                    <i class="bi bi-receipt me-2 text-primary"></i>Transaksi Terakhir Tercatat
                </h6>
                <small class="text-muted">Aktivitas penjualan kasir terkini</small>
            </div>
            <a href="{{ route('laporan.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                Lihat Seluruh Laporan Penjualan
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Kode Pesanan</th>
                            <th>Waktu Transaksi</th>
                            <th>Kasir Bertugas</th>
                            <th>Sesi Shift</th>
                            <th>Metode Bayar</th>
                            <th class="text-end">Total Nominal</th>
                            <th class="text-center pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($pesananTerbaru as $pt)
                        <tr>
                            <td class="ps-4 fw-bold text-secondary">
                                <a href="{{ route('laporan.index', ['id_shift' => $pt->id_shift]) }}" class="text-decoration-none text-secondary">
                                    {{ $pt->kode_pesanan }}
                                </a>
                            </td>
                            <td>
                                <div>{{ \Carbon\Carbon::parse($pt->tgl_pesanan)->format('d M Y, H:i') }}</div>
                                <small class="text-muted">{{ \Carbon\Carbon::parse($pt->tgl_pesanan)->diffForHumans() }}</small>
                            </td>
                            <td>
                                <i class="bi bi-person-circle me-1 text-muted"></i>
                                {{ $pt->pengguna->nama ?? '-' }}
                            </td>
                            <td>
                                @if($pt->shiftKasir)
                                    <span class="badge bg-light text-dark border rounded-pill px-3">
                                        Shift {{ ucfirst($pt->shiftKasir->nama_shift) }} #{{ $pt->shiftKasir->id }}
                                    </span>
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            <td>
                                @if(strtolower($pt->metode_bayar) === 'tunai')
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success rounded-pill px-3">Tunai</span>
                                @elseif(strtolower($pt->metode_bayar) === 'qris')
                                    <span class="badge bg-warning bg-opacity-10 text-warning border border-warning rounded-pill px-3">QRIS</span>
                                @else
                                    <span class="badge bg-primary bg-opacity-10 text-primary border border-primary rounded-pill px-3">Transfer</span>
                                @endif
                            </td>
                            <td class="text-end fw-bold text-success fs-6">
                                Rp {{ number_format($pt->total_harga, 0, ',', '.') }}
                            </td>
                            <td class="text-center pe-4">
                                @if($pt->status === 'selesai')
                                    <span class="badge bg-success rounded-pill px-3 py-1">Selesai</span>
                                @elseif($pt->status === 'proses')
                                    <span class="badge bg-warning text-dark rounded-pill px-3 py-1">Proses</span>
                                @else
                                    <span class="badge bg-danger rounded-pill px-3 py-1">Batal</span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4 text-muted">
                                Belum ada transaksi yang tercatat di sistem.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<!-- Chart.js CDN -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const rupiahFormatter = new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    });

    // 1. Grafik Tren Penjualan & Transaksi
    const trendCtx = document.getElementById('trendChart');
    if (trendCtx) {
        const trendLabels = @json($chartTrendLabels);
        const trendOmzet = @json($chartTrendOmzet);
        const trendTransaksi = @json($chartTrendTransaksi);

        new Chart(trendCtx, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Omzet Penjualan (Rp)',
                        data: trendOmzet,
                        borderColor: '#6F4E37',
                        backgroundColor: 'rgba(111, 78, 55, 0.1)',
                        fill: true,
                        tension: 0.35,
                        yAxisID: 'yOmzet',
                        borderWidth: 3,
                        pointBackgroundColor: '#6F4E37',
                        pointHoverRadius: 6
                    },
                    {
                        label: 'Jumlah Transaksi',
                        data: trendTransaksi,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.05)',
                        fill: false,
                        tension: 0.35,
                        yAxisID: 'yTrx',
                        borderWidth: 2,
                        borderDash: [5, 5],
                        pointBackgroundColor: '#28a745',
                        pointHoverRadius: 5
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                plugins: {
                    legend: {
                        position: 'top',
                        labels: {
                            usePointStyle: true,
                            font: { weight: 'bold' }
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (context.dataset.yAxisID === 'yOmzet') {
                                    return context.dataset.label + ': ' + rupiahFormatter.format(context.parsed.y);
                                }
                                return context.dataset.label + ': ' + context.parsed.y + ' Transaksi';
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false }
                    },
                    yOmzet: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: {
                            callback: function(value) {
                                if (value >= 1000000) {
                                    return 'Rp ' + (value / 1000000).toFixed(1) + ' jt';
                                } else if (value >= 1000) {
                                    return 'Rp ' + (value / 1000).toFixed(0) + ' rb';
                                }
                                return 'Rp ' + value;
                            }
                        }
                    },
                    yTrx: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        grid: { drawOnChartArea: false },
                        ticks: {
                            stepSize: 1,
                            precision: 0
                        }
                    }
                }
            }
        });
    }

    // 2. Grafik Metode Pembayaran (Donut Chart)
    const paymentCtx = document.getElementById('paymentChart');
    if (paymentCtx) {
        const paymentSummary = @json($paymentSummary);
        const omzetTunai = paymentSummary.tunai.omzet;
        const omzetQris = paymentSummary.qris.omzet;
        const omzetTransfer = paymentSummary.transfer.omzet;
        const totalPayment = omzetTunai + omzetQris + omzetTransfer;

        new Chart(paymentCtx, {
            type: 'doughnut',
            data: {
                labels: ['Tunai (Cash)', 'QRIS', 'Transfer Bank'],
                datasets: [{
                    data: totalPayment > 0 ? [omzetTunai, omzetQris, omzetTransfer] : [1, 0, 0],
                    backgroundColor: totalPayment > 0 
                        ? ['#28a745', '#fd7e14', '#0d6efd'] 
                        : ['#e9ecef', '#e9ecef', '#e9ecef'],
                    borderWidth: 3,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '70%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (totalPayment === 0) return 'Belum ada transaksi';
                                const val = context.parsed;
                                const pct = totalPayment > 0 ? ((val / totalPayment) * 100).toFixed(1) : 0;
                                return context.label + ': ' + rupiahFormatter.format(val) + ' (' + pct + '%)';
                            }
                        }
                    }
                }
            }
        });
    }

    // 3. Grafik Jam Ramai (Peak Hours Bar Chart)
    const peakCtx = document.getElementById('peakHoursChart');
    if (peakCtx) {
        const peakData = @json($peakHoursData);
        const peakLabels = Object.keys(peakData).map(h => h + ':00');
        const peakTrx = Object.values(peakData).map(d => d.transaksi);
        const peakOmzet = Object.values(peakData).map(d => d.omzet);

        new Chart(peakCtx, {
            type: 'bar',
            data: {
                labels: peakLabels,
                datasets: [{
                    label: 'Jumlah Transaksi',
                    data: peakTrx,
                    backgroundColor: '#6F4E37',
                    borderRadius: 6,
                    hoverBackgroundColor: '#8b5a3c'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const idx = context.dataIndex;
                                return [
                                    'Total Transaksi: ' + context.parsed.y + ' order',
                                    'Omzet Jam Ini: ' + rupiahFormatter.format(peakOmzet[idx])
                                ];
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { font: { size: 10 } }
                    },
                    y: {
                        grid: { color: 'rgba(0,0,0,0.05)' },
                        ticks: { stepSize: 1, precision: 0 }
                    }
                }
            }
        });
    }
});
</script>
@endpush
