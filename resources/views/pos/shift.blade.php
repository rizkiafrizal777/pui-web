@extends('layouts.app')

@section('title', 'Shift Kasir - Ngesis Coffee')
@section('header_title', 'Shift Kasir')

@section('content')
<div class="container-fluid px-0">

    {{-- ─── Alert Success / Error ─── --}}
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill fs-4 me-3"></i>
            <div>
                <strong>Berhasil!</strong> {{ session('success') }}
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif
    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 rounded-4 mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-4 me-3"></i>
            <div>
                <strong>Perhatian!</strong> {{ session('error') }}
            </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
    @endif

    {{-- ─── Salam & Info Tanggal / Jam Server ─── --}}
    <div class="row mb-4 align-items-center">
        <div class="col-md-8">
            @php
                $jam = \Carbon\Carbon::now()->hour;
                if ($jam >= 5  && $jam < 12) { $salam = 'Selamat Pagi'; $icon = 'bi-sun'; }
                elseif ($jam >= 12 && $jam < 17) { $salam = 'Selamat Siang'; $icon = 'bi-cloud-sun'; }
                elseif ($jam >= 17 && $jam < 20) { $salam = 'Selamat Sore'; $icon = 'bi-sunset'; }
                else { $salam = 'Selamat Malam'; $icon = 'bi-moon-stars'; }
            @endphp
            <h4 class="fw-bold text-secondary mb-1">
                <i class="bi {{ $icon }} text-warning me-2"></i>{{ $salam }}, {{ Auth::user()->nama }}!
            </h4>
            <p class="text-muted mb-0">
                <i class="bi bi-calendar3 me-1"></i>{{ \Carbon\Carbon::now()->translatedFormat('l, d F Y') }}
                &nbsp;|&nbsp;
                <i class="bi bi-clock me-1"></i>Waktu Server: <span id="jam-sekarang" class="fw-semibold text-dark">{{ \Carbon\Carbon::now()->format('H:i:s') }}</span>
            </p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            @if($shiftAktif)
                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-3 py-2 rounded-pill fs-6 shadow-sm">
                    <span class="spinner-grow spinner-grow-sm me-1" style="width: 0.5rem; height: 0.5rem;" role="status"></span>
                    Sesi Shift #{{ $shiftAktif->id }} Aktif
                </span>
            @else
                <span class="badge bg-secondary bg-opacity-10 text-secondary border border-secondary border-opacity-25 px-3 py-2 rounded-pill fs-6">
                    <i class="bi bi-door-closed me-1"></i>Belum Ada Shift Aktif
                </span>
            @endif
        </div>
    </div>

    @if($shiftAktif)
        {{-- ═════════════════════════════════════════════════════════════════════ --}}
        {{-- ═══ SECTION B: DASHBOARD SHIFT AKTIF ═══ --}}
        {{-- ═════════════════════════════════════════════════════════════════════ --}}
        <div class="row g-4 mb-4">
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div style="height: 6px; background: linear-gradient(90deg, #198754, #20c997);"></div>
                    <div class="card-body p-4">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle bg-success bg-opacity-10 p-3 me-3">
                                    <i class="bi bi-person-workspace text-success fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="fw-bold mb-0 text-success">Sesi Shift Sedang Berjalan</h5>
                                    <small class="text-muted">Semua transaksi baru di POS akan otomatis tercatat ke sesi shift ini</small>
                                </div>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('kasir.pos') }}" class="btn btn-primary px-4 py-2 fw-semibold shadow-sm rounded-3" style="background-color: #6F4E37; border-color: #6F4E37;">
                                    <i class="bi bi-calculator me-2"></i>Buka Kasir (POS)
                                </a>
                                <button type="button" class="btn btn-outline-danger px-4 py-2 fw-semibold rounded-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#modalSelesaiShift">
                                    <i class="bi bi-stop-circle me-2"></i>Akhiri Shift & Rekonsiliasi
                                </button>
                            </div>
                        </div>

                        {{-- Metadata Utama Shift --}}
                        <div class="row g-3 mb-4">
                            <div class="col-6 col-md-3">
                                <div class="bg-light rounded-4 p-3 text-center h-100 border border-light-subtle">
                                    <small class="text-muted d-block mb-1 fw-semibold">Jenis Shift</small>
                                    @if($shiftAktif->nama_shift === 'pagi')
                                        <span class="badge fs-6" style="background-color: #fef08a; color: #854d0e; padding: 6px 14px; border-radius: 20px;">
                                            <i class="bi bi-sun me-1"></i>Pagi
                                        </span>
                                    @elseif($shiftAktif->nama_shift === 'sore')
                                        <span class="badge fs-6" style="background-color: #e0f2fe; color: #0369a1; padding: 6px 14px; border-radius: 20px;">
                                            <i class="bi bi-cloud-sun me-1"></i>Sore
                                        </span>
                                    @else
                                        <span class="badge fs-6" style="background-color: #f3e8ff; color: #6b21a8; padding: 6px 14px; border-radius: 20px;">
                                            <i class="bi bi-moon-stars me-1"></i>Malam
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bg-light rounded-4 p-3 text-center h-100 border border-light-subtle">
                                    <small class="text-muted d-block mb-1 fw-semibold">Waktu Mulai</small>
                                    <span class="fw-bold text-dark fs-5">
                                        <i class="bi bi-clock me-1 text-primary"></i>
                                        {{ $shiftAktif->jam_mulai ? \Carbon\Carbon::parse($shiftAktif->jam_mulai)->format('H:i') : '-' }}
                                    </span>
                                    <small class="d-block text-muted">{{ \Carbon\Carbon::parse($shiftAktif->tgl_shift)->translatedFormat('d M Y') }}</small>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bg-light rounded-4 p-3 text-center h-100 border border-light-subtle">
                                    <small class="text-muted d-block mb-1 fw-semibold">Durasi Berjalan</small>
                                    <span class="fw-bold text-primary fs-5" id="durasi-live">
                                        {{ $shiftAktif->durasi_berjalan }}
                                    </span>
                                    <small class="d-block text-success"><i class="bi bi-activity me-1"></i>Aktif</small>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="bg-light rounded-4 p-3 text-center h-100 border border-light-subtle">
                                    <small class="text-muted d-block mb-1 fw-semibold">Modal Awal</small>
                                    <span class="fw-bold text-success fs-5">
                                        Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}
                                    </span>
                                    <small class="d-block text-muted">Kas fisik laci awal</small>
                                </div>
                            </div>
                        </div>

                        {{-- Ringkasan Penjualan Live Selama Shift --}}
                        <div class="p-3 bg-body-tertiary rounded-4 border">
                            <h6 class="fw-bold text-secondary mb-3">
                                <i class="bi bi-graph-up-arrow me-2 text-primary"></i>Ringkasan Penjualan Selama Shift Ini (Live)
                            </h6>
                            <div class="row g-3">
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-white rounded-3 shadow-xs border text-center h-100">
                                        <small class="text-muted d-block mb-1">Transaksi Berhasil</small>
                                        <h4 class="fw-bold text-dark mb-0">{{ $ringkasan['jumlah_transaksi'] ?? 0 }}</h4>
                                        <small class="text-muted">pesanan</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-white rounded-3 shadow-xs border text-center h-100">
                                        <small class="text-muted d-block mb-1">Total Penjualan</small>
                                        <h5 class="fw-bold text-primary mb-0">Rp {{ number_format($ringkasan['total_penjualan'] ?? 0, 0, ',', '.') }}</h5>
                                        <small class="text-muted">semua metode</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-white rounded-3 shadow-xs border text-center h-100">
                                        <small class="text-muted d-block mb-1">Penjualan Tunai</small>
                                        <h5 class="fw-bold text-success mb-0">Rp {{ number_format($ringkasan['penjualan_tunai'] ?? 0, 0, ',', '.') }}</h5>
                                        <small class="text-success"><i class="bi bi-cash me-1"></i>Kas Laci (+)</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-white rounded-3 shadow-xs border text-center h-100">
                                        <small class="text-muted d-block mb-1">Penjualan QRIS</small>
                                        <h5 class="fw-bold text-dark mb-0">Rp {{ number_format($ringkasan['penjualan_qris'] ?? 0, 0, ',', '.') }}</h5>
                                        <small class="text-muted"><i class="bi bi-qr-code me-1"></i>Non-tunai</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-white rounded-3 shadow-xs border text-center h-100">
                                        <small class="text-muted d-block mb-1">Penjualan Transfer</small>
                                        <h5 class="fw-bold text-dark mb-0">Rp {{ number_format($ringkasan['penjualan_transfer'] ?? 0, 0, ',', '.') }}</h5>
                                        <small class="text-muted"><i class="bi bi-bank me-1"></i>Non-tunai</small>
                                    </div>
                                </div>
                                <div class="col-6 col-md-2">
                                    <div class="p-3 bg-success bg-opacity-10 rounded-3 shadow-xs border border-success text-center h-100">
                                        <small class="text-success fw-bold d-block mb-1">Kas Seharusnya</small>
                                        <h5 class="fw-bold text-success mb-0">Rp {{ number_format($kasSeharusnya, 0, ',', '.') }}</h5>
                                        <small class="text-muted">Modal + Tunai</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>
    @else
        {{-- ═════════════════════════════════════════════════════════════════════ --}}
        {{-- ═══ SECTION A: FORM MULAI SHIFT ═══ --}}
        {{-- ═════════════════════════════════════════════════════════════════════ --}}
        <div class="row g-4 mb-4">
            <div class="col-lg-7">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden">
                    <div style="height: 6px; background: linear-gradient(90deg, #6F4E37, #a0724e);"></div>
                    <div class="card-body p-4">
                        <div class="d-flex align-items-center mb-4">
                            <div class="rounded-circle p-3 me-3" style="background-color: rgba(111,78,55,0.1);">
                                <i class="bi bi-door-open fs-3" style="color: #6F4E37;"></i>
                            </div>
                            <div>
                                <h5 class="fw-bold mb-0" style="color: #6F4E37;">Mulai Sesi Shift Baru</h5>
                                <small class="text-muted">Pilih jenis shift dan masukkan modal awal uang tunai di laci kasir</small>
                            </div>
                        </div>

                        <form action="{{ route('kasir.shift.mulai') }}" method="POST" id="formMulaiShift">
                            @csrf

                            {{-- 1. Pilih Jenis Shift --}}
                            <fieldset class="mb-4" @error('nama_shift') aria-describedby="nama-shift-error" @enderror>
                                <legend class="form-label fw-semibold text-secondary mb-3">
                                    <i class="bi bi-list-check me-1" aria-hidden="true"></i>1. Pilih Jenis Shift <span class="text-danger">*</span>
                                </legend>
                                <div class="row g-3">
                                    {{-- Shift Pagi --}}
                                    <div class="col-sm-4">
                                        <input type="radio" class="btn-check" name="nama_shift" id="shift_pagi" value="pagi" required
                                            {{ old('nama_shift') === 'pagi' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary w-100 py-3 rounded-4 text-start shift-option" for="shift_pagi">
                                            <div class="text-center">
                                                <i class="bi bi-sunrise fs-2 text-warning-emphasis d-block mb-2" aria-hidden="true"></i>
                                                <span class="fw-bold d-block">Pagi</span>
                                                <small class="text-muted">07:00 – 15:00</small>
                                            </div>
                                        </label>
                                    </div>
                                    {{-- Shift Sore --}}
                                    <div class="col-sm-4">
                                        <input type="radio" class="btn-check" name="nama_shift" id="shift_sore" value="sore" required
                                            {{ old('nama_shift') === 'sore' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary w-100 py-3 rounded-4 text-start shift-option" for="shift_sore">
                                            <div class="text-center">
                                                <i class="bi bi-cloud-sun fs-2 text-info-emphasis d-block mb-2" aria-hidden="true"></i>
                                                <span class="fw-bold d-block">Sore</span>
                                                <small class="text-muted">15:00 – 23:00</small>
                                            </div>
                                        </label>
                                    </div>
                                    {{-- Shift Malam --}}
                                    <div class="col-sm-4">
                                        <input type="radio" class="btn-check" name="nama_shift" id="shift_malam" value="malam" required
                                            {{ old('nama_shift') === 'malam' ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary w-100 py-3 rounded-4 text-start shift-option" for="shift_malam">
                                            <div class="text-center">
                                                <i class="bi bi-moon-stars fs-2 text-secondary d-block mb-2"></i>
                                                <span class="fw-bold d-block">Malam</span>
                                                <small class="text-muted">23:00 – 07:00</small>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                @error('nama_shift')
                                    <div id="nama-shift-error" class="text-danger small mt-2">
                                        <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                    </div>
                                @enderror
                            </fieldset>

                            {{-- 2. Input Modal Awal Kasir --}}
                            <div class="mb-4">
                                <label for="modal_awal_input" class="form-label fw-semibold text-secondary mb-1">
                                    <i class="bi bi-cash-stack me-1"></i>2. Modal Awal Uang Tunai di Laci <span class="text-danger">*</span>
                                </label>
                                <small class="text-muted d-block mb-2">Hitung uang fisik di laci kasir sebelum membuka loket (angka valid, tidak negatif).</small>
                                <div class="input-group input-group-lg shadow-sm">
                                    <span class="input-group-text bg-light fw-bold text-secondary">Rp</span>
                                    <input type="text" class="form-control fw-bold text-dark fs-4" id="modal_awal_input"
                                        name="modal_awal" placeholder="Contoh: 100.000"
                                        value="{{ old('modal_awal') ? number_format((float) str_replace(['.', ','], '', old('modal_awal')), 0, ',', '.') : '' }}"
                                        required autocomplete="off" oninput="formatRupiahInput(this)">
                                </div>
                                @error('modal_awal')
                                    <div class="text-danger small mt-2">
                                        <i class="bi bi-exclamation-circle me-1"></i>{{ $message }}
                                    </div>
                                @enderror

                                {{-- Shortcut Cepat Modal Awal --}}
                                <div class="mt-2 d-flex flex-wrap gap-2">
                                    <span class="small text-muted align-self-center me-1">Nominal Cepat:</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setModalAwal(50000)">Rp 50.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setModalAwal(100000)">Rp 100.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setModalAwal(200000)">Rp 200.000</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill" onclick="setModalAwal(500000)">Rp 500.000</button>
                                </div>
                            </div>

                            {{-- Info Server Timestamp --}}
                            <div class="alert alert-light border rounded-3 py-2 px-3 mb-4">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle me-1 text-primary"></i>
                                    Waktu mulai shift akan direkam secara otomatis oleh server saat Anda menekan tombol di bawah.
                                </small>
                            </div>

                            <button type="submit" id="btnSubmitMulai" class="btn btn-lg fw-semibold w-100 py-3 rounded-4 text-white shadow" style="background: linear-gradient(135deg, #6F4E37, #a0724e);">
                                <i class="bi bi-play-circle me-2"></i>Mulai Shift Sekarang
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            {{-- Kolom Kanan: Panduan Operasional Kasir --}}
            <div class="col-lg-5">
                <div class="card border-0 shadow-sm rounded-4 h-100">
                    <div class="card-header bg-white py-3 px-4 border-bottom">
                        <h6 class="fw-bold text-secondary mb-0">
                            <i class="bi bi-shield-check me-2 text-success"></i>Aturan & Panduan Shift
                        </h6>
                    </div>
                    <div class="card-body p-4">
                        <div class="d-flex mb-3">
                            <div class="rounded-circle bg-primary bg-opacity-10 p-2 text-primary me-3 align-self-start">
                                <i class="bi bi-1-circle fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Mulai Shift Sebelum Bertransaksi</h6>
                                <small class="text-muted">Aplikasi kasir (POS) tidak dapat digunakan sebelum Anda memiliki sesi shift yang aktif.</small>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <div class="rounded-circle bg-success bg-opacity-10 p-2 text-success me-3 align-self-start">
                                <i class="bi bi-2-circle fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Transaksi Otomatis Terhubung</h6>
                                <small class="text-muted">Setiap pesanan yang dibayar akan otomatis tercatat ke ID sesi shift Anda di server.</small>
                            </div>
                        </div>

                        <div class="d-flex mb-3">
                            <div class="rounded-circle bg-warning bg-opacity-10 p-2 text-warning me-3 align-self-start">
                                <i class="bi bi-3-circle fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Rekonsiliasi Kas Fisik di Akhir Shift</h6>
                                <small class="text-muted">Saat shift berakhir, hitung uang fisik di laci kasir dan cocokkan dengan Kas Seharusnya. Jika ada selisih, kasir wajib memberi catatan.</small>
                            </div>
                        </div>

                        <div class="d-flex">
                            <div class="rounded-circle bg-secondary bg-opacity-10 p-2 text-secondary me-3 align-self-start">
                                <i class="bi bi-4-circle fs-5"></i>
                            </div>
                            <div>
                                <h6 class="fw-bold mb-1">Shift Malam Melintasi Tengah Malam</h6>
                                <small class="text-muted">Sesi shift tetap aktif meskipun waktu melintasi pukul 00:00 hingga Anda mengakhirinya secara resmi.</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- ═════════════════════════════════════════════════════════════════════ --}}
    {{-- ═══ SECTION E: RIWAYAT SHIFT KASIR ═══ --}}
    {{-- ═════════════════════════════════════════════════════════════════════ --}}
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
                    <div>
                        <h6 class="fw-bold text-secondary mb-1">
                            <i class="bi bi-clock-history me-2 text-primary"></i>Riwayat Shift Saya
                        </h6>
                        <small class="text-muted">Daftar sesi shift kerja Anda beserta riwayat rekonsiliasi kas (Mode Baca Saja)</small>
                    </div>
                    <span class="badge bg-light text-secondary border px-3 py-2 rounded-pill">
                        Total: {{ $riwayatShift->total() }} Sesi
                    </span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-4 py-3" style="width: 50px;">No</th>
                                    <th>Jenis Shift</th>
                                    <th>Waktu Mulai</th>
                                    <th>Waktu Selesai</th>
                                    <th>Modal Awal</th>
                                    <th>Total Penjualan</th>
                                    <th>Kas Seharusnya</th>
                                    <th>Kas Aktual</th>
                                    <th>Selisih Kas</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($riwayatShift as $index => $r)
                                <tr>
                                    <td class="ps-4 fw-semibold text-muted">
                                        {{ $riwayatShift->firstItem() + $index }}
                                    </td>
                                    <td>
                                        @if($r->nama_shift === 'pagi')
                                            <span class="badge" style="background-color: #fef08a; color: #854d0e; padding: 5px 10px; border-radius: 20px;">
                                                <i class="bi bi-sun me-1"></i>Pagi
                                            </span>
                                        @elseif($r->nama_shift === 'sore')
                                            <span class="badge" style="background-color: #e0f2fe; color: #0369a1; padding: 5px 10px; border-radius: 20px;">
                                                <i class="bi bi-cloud-sun me-1"></i>Sore
                                            </span>
                                        @else
                                            <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; padding: 5px 10px; border-radius: 20px;">
                                                <i class="bi bi-moon-stars me-1"></i>Malam
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">
                                            {{ $r->jam_mulai ? \Carbon\Carbon::parse($r->jam_mulai)->format('H:i') : '-' }}
                                        </span>
                                        <small class="d-block text-muted">
                                            {{ \Carbon\Carbon::parse($r->tgl_shift)->translatedFormat('d M Y') }}
                                        </small>
                                    </td>
                                    <td>
                                        @if($r->jam_selesai)
                                            <span class="fw-semibold text-dark">
                                                {{ \Carbon\Carbon::parse($r->jam_selesai)->format('H:i') }}
                                            </span>
                                            <small class="d-block text-muted">
                                                {{ $r->waktu_selesai ? $r->waktu_selesai->translatedFormat('d M Y') : \Carbon\Carbon::parse($r->tgl_shift)->translatedFormat('d M Y') }}
                                            </small>
                                        @else
                                            <span class="text-success fw-semibold">
                                                <span class="spinner-grow spinner-grow-sm me-1" style="width: 0.4rem; height: 0.4rem;"></span>
                                                Berjalan
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">
                                            Rp {{ number_format($r->modal_awal, 0, ',', '.') }}
                                        </span>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-primary">
                                            Rp {{ number_format($r->total_penjualan, 0, ',', '.') }}
                                        </span>
                                        <small class="d-block text-muted">{{ $r->jumlah_transaksi }} trx</small>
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
                                                    <i class="bi bi-check me-1"></i>Pas (Rp 0)
                                                </span>
                                            @elseif($selisih > 0)
                                                <span class="badge bg-info bg-opacity-10 text-info border border-info border-opacity-25 px-2 py-1 rounded-pill">
                                                    +Rp {{ number_format($selisih, 0, ',', '.') }}
                                                </span>
                                            @else
                                                <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2 py-1 rounded-pill">
                                                    -Rp {{ number_format(abs($selisih), 0, ',', '.') }}
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-muted">-</span>
                                        @endif
                                    </td>
                                    <td>
                                        @if($r->status === 'aktif')
                                            <span class="badge bg-success rounded-pill px-3 py-1">Aktif</span>
                                        @elseif($r->is_force_close)
                                            <span class="badge bg-danger rounded-pill px-3 py-1" title="Ditutup paksa oleh Admin">Force Closed</span>
                                        @else
                                            <span class="badge bg-secondary rounded-pill px-3 py-1">Selesai</span>
                                        @endif
                                    </td>
                                    <td class="pe-4 text-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="bukaDetailShift({{ $r->id }})">
                                            <i class="bi bi-eye me-1"></i>Detail
                                        </button>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="11" class="text-center text-muted py-5">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                        <p class="mb-0">Belum ada riwayat shift yang tersimpan.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($riwayatShift->hasPages())
                    <div class="d-flex justify-content-between align-items-center p-3 border-top">
                        <small class="text-muted">
                            Menampilkan {{ $riwayatShift->firstItem() ?? 0 }} - {{ $riwayatShift->lastItem() ?? 0 }} dari total {{ $riwayatShift->total() }} shift
                        </small>
                        <div>
                            {{ $riwayatShift->links('pagination::bootstrap-5') }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>

{{-- ═════════════════════════════════════════════════════════════════════ --}}
{{-- ═══ SECTION D: MODAL AKHIRI SHIFT & REKONSILIASI KAS ═══ --}}
{{-- ═════════════════════════════════════════════════════════════════════ --}}
@if($shiftAktif)
<div class="modal fade" id="modalSelesaiShift" tabindex="-1" aria-labelledby="modalSelesaiLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <div>
                    <h5 class="modal-title fw-bold text-danger" id="modalSelesaiLabel">
                        <i class="bi bi-stop-circle text-danger me-2"></i>Akhiri Shift & Rekonsiliasi Kas
                    </h5>
                    <small class="text-muted">Sesi Shift #{{ $shiftAktif->id }} — {{ ucfirst($shiftAktif->nama_shift) }} ({{ \Carbon\Carbon::parse($shiftAktif->tgl_shift)->translatedFormat('d M Y') }})</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <form action="{{ route('kasir.shift.selesai') }}" method="POST" id="formSelesaiShift">
                @csrf
                <div class="modal-body py-3">

                    {{-- 1. Ringkasan Penjualan Transaksi --}}
                    <div class="card border-0 bg-light rounded-4 mb-4">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-secondary mb-3">
                                <i class="bi bi-receipt me-1 text-primary"></i>1. Ringkasan Transaksi Penjualan
                            </h6>
                            <div class="row g-2">
                                <div class="col-sm-4">
                                    <div class="bg-white p-2 rounded-3 border">
                                        <small class="text-muted d-block">Transaksi Berhasil</small>
                                        <span class="fw-bold text-dark fs-6">{{ $ringkasan['jumlah_transaksi'] ?? 0 }} pesanan</span>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="bg-white p-2 rounded-3 border">
                                        <small class="text-muted d-block">Total Penjualan</small>
                                        <span class="fw-bold text-primary fs-6">Rp {{ number_format($ringkasan['total_penjualan'] ?? 0, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-4">
                                    <div class="bg-white p-2 rounded-3 border">
                                        <small class="text-muted d-block">Penjualan Tunai</small>
                                        <span class="fw-bold text-success fs-6">Rp {{ number_format($ringkasan['penjualan_tunai'] ?? 0, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="bg-white p-2 rounded-3 border">
                                        <small class="text-muted d-block">Penjualan QRIS (Bukan Kas Fisik)</small>
                                        <span class="fw-semibold text-secondary">Rp {{ number_format($ringkasan['penjualan_qris'] ?? 0, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="bg-white p-2 rounded-3 border">
                                        <small class="text-muted d-block">Penjualan Transfer Bank (Bukan Kas Fisik)</small>
                                        <span class="fw-semibold text-secondary">Rp {{ number_format($ringkasan['penjualan_transfer'] ?? 0, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- 2. Rekonsiliasi Kas --}}
                    <div class="card border-0 bg-white rounded-4 border mb-4">
                        <div class="card-body p-3">
                            <h6 class="fw-bold text-secondary mb-3">
                                <i class="bi bi-calculator me-1 text-success"></i>2. Rekonsiliasi Kas Fisik Laci
                            </h6>

                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-3">
                                    <tbody>
                                        <tr>
                                            <td class="text-muted">Modal Awal Uang Tunai</td>
                                            <td class="text-end fw-semibold">
                                                Rp {{ number_format($shiftAktif->modal_awal, 0, ',', '.') }}
                                                <input type="hidden" id="modalAwalValue" value="{{ (float) $shiftAktif->modal_awal }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">(+) Total Penjualan Tunai</td>
                                            <td class="text-end fw-semibold text-success">
                                                + Rp {{ number_format($ringkasan['penjualan_tunai'] ?? 0, 0, ',', '.') }}
                                                <input type="hidden" id="penjualanTunaiValue" value="{{ (float) ($ringkasan['penjualan_tunai'] ?? 0) }}">
                                            </td>
                                        </tr>
                                        <tr>
                                            <td class="text-muted">
                                                (-) Pengeluaran Tunai Tercatat
                                                <small class="d-block text-muted">Isi jika ada pengeluaran kas operasional selama shift</small>
                                            </td>
                                            <td class="text-end" style="width: 220px;">
                                                <div class="input-group input-group-sm">
                                                    <span class="input-group-text">Rp</span>
                                                    <input type="text" class="form-control text-end fw-semibold" id="inputPengeluaranTunai"
                                                        name="pengeluaran_tunai" value="0" placeholder="0"
                                                        autocomplete="off" oninput="formatRupiahInput(this); hitungRekonsiliasi();">
                                                </div>
                                            </td>
                                        </tr>
                                        <tr class="table-success fw-bold">
                                            <td class="fs-6 py-2 text-dark">(=) Kas Seharusnya di Laci:</td>
                                            <td class="text-end fs-5 py-2 text-success" id="displayKasSeharusnya">
                                                Rp {{ number_format($kasSeharusnya, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            {{-- Input Kas Aktual --}}
                            <div class="p-3 bg-light rounded-3 border mb-3">
                                <label for="inputKasAktual" class="form-label fw-bold text-dark mb-1">
                                    <i class="bi bi-cash me-1 text-primary"></i>Input Kas Aktual (Fisik di Laci) <span class="text-danger">*</span>
                                </label>
                                <small class="text-muted d-block mb-2">Hitung seluruh uang tunai fisik yang ada di laci saat ini dan masukkan nominalnya di bawah:</small>
                                <div class="input-group input-group-lg shadow-sm">
                                    <span class="input-group-text bg-white fw-bold">Rp</span>
                                    <input type="text" class="form-control fw-bold fs-4 text-end" id="inputKasAktual"
                                        name="kas_aktual" placeholder="Contoh: 350.000" required autocomplete="off"
                                        oninput="formatRupiahInput(this); hitungRekonsiliasi();">
                                </div>
                            </div>

                            {{-- Tampilan Live Selisih Kas --}}
                            <div class="p-3 rounded-3 border mb-3" id="boxSelisihKas" style="background-color: #f8f9fa;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="fw-bold d-block text-secondary">Selisih Kas (Kas Aktual − Kas Seharusnya):</span>
                                        <small class="text-muted" id="ketSelisih">Masukkan kas aktual untuk melihat selisih</small>
                                    </div>
                                    <h4 class="fw-bold mb-0" id="displaySelisih">Rp 0</h4>
                                </div>
                            </div>

                            {{-- Catatan Penjelasan (Wajib jika ada selisih) --}}
                            <div>
                                <label for="inputCatatan" class="form-label fw-semibold text-secondary mb-1">
                                    Catatan Kasir <span id="labelCatatanRequired" class="text-danger fw-bold d-none">* (Wajib diisi karena ada selisih kas)</span>
                                </label>
                                <textarea class="form-control" id="inputCatatan" name="catatan" rows="3"
                                    placeholder="Tuliskan keterangan jika ada selisih kas atau catatan penting terkait shift ini..."></textarea>
                                <div class="invalid-feedback" id="feedbackCatatan">
                                    Terdapat selisih kas! Kasir wajib mengisi catatan penjelasan alasan selisih sebelum shift dapat ditutup.
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- Warning Konfirmasi Permanen --}}
                    <div class="alert alert-warning border-0 rounded-3 py-2 px-3 mb-0 d-flex align-items-center">
                        <i class="bi bi-exclamation-triangle-fill fs-4 text-warning me-3"></i>
                        <small class="text-dark">
                            <strong>Perhatian:</strong> Setelah shift ditutup, sesi akan dikunci secara permanen dan tidak dapat diedit kembali oleh kasir. Anda tidak dapat melakukan transaksi POS baru sampai memulai shift baru.
                        </small>
                    </div>

                </div>
                <div class="modal-footer border-0 pt-0 gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">
                        Batal
                    </button>
                    <button type="submit" id="btnSubmitSelesai" class="btn btn-danger rounded-3 px-4 fw-semibold shadow-sm">
                        <i class="bi bi-check2-circle me-1"></i>Konfirmasi & Tutup Shift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ═════════════════════════════════════════════════════════════════════ --}}
{{-- ═══ MODAL DETAIL SESI SHIFT (READ-ONLY) ═══ --}}
{{-- ═════════════════════════════════════════════════════════════════════ --}}
<div class="modal fade" id="modalDetailShift" tabindex="-1" aria-labelledby="modalDetailLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-bottom py-3">
                <h5 class="modal-title fw-bold text-secondary" id="modalDetailLabel">
                    <i class="bi bi-file-earmark-text text-primary me-2"></i>Detail Sesi Shift (Mode Baca Saja)
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body py-4" id="contentDetailShift">
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Memuat...</span>
                    </div>
                    <p class="text-muted mt-2 mb-0">Memuat detail sesi shift...</p>
                </div>
            </div>
            <div class="modal-footer border-0 pt-0">
                <button type="button" class="btn btn-secondary rounded-3 px-4" data-bs-dismiss="modal">
                    Tutup
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    // Live update jam server
    function updateClock() {
        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        const el = document.getElementById('jam-sekarang');
        if (el) el.textContent = `${h}:${m}:${s}`;
    }
    setInterval(updateClock, 1000);

    // Format Rupiah Helper
    function formatRupiahInput(input) {
        let value = input.value.replace(/\D/g, '');
        if (value === '') {
            input.value = '';
            return;
        }
        input.value = new Intl.NumberFormat('id-ID').format(value);
    }

    function setModalAwal(nominal) {
        const input = document.getElementById('modal_awal_input');
        if (input) {
            input.value = new Intl.NumberFormat('id-ID').format(nominal);
            input.focus();
        }
    }

    // Hitung live rekonsiliasi kas pada modal selesai shift
    function hitungRekonsiliasi() {
        const modalAwalEl = document.getElementById('modalAwalValue');
        const penjualanTunaiEl = document.getElementById('penjualanTunaiValue');
        const inputPengeluaranEl = document.getElementById('inputPengeluaranTunai');
        const inputKasAktualEl = document.getElementById('inputKasAktual');

        if (!modalAwalEl || !penjualanTunaiEl || !inputKasAktualEl) return;

        const modalAwal = parseFloat(modalAwalEl.value) || 0;
        const penjualanTunai = parseFloat(penjualanTunaiEl.value) || 0;
        const pengeluaran = parseFloat((inputPengeluaranEl.value || '0').replace(/\./g, '')) || 0;

        const kasSeharusnya = modalAwal + penjualanTunai - pengeluaran;
        const displayKasSeharusnya = document.getElementById('displayKasSeharusnya');
        if (displayKasSeharusnya) {
            displayKasSeharusnya.textContent = 'Rp ' + new Intl.NumberFormat('id-ID').format(kasSeharusnya);
        }

        const kasAktualStr = inputKasAktualEl.value.replace(/\./g, '');
        if (kasAktualStr === '') {
            document.getElementById('displaySelisih').textContent = 'Rp 0';
            document.getElementById('ketSelisih').textContent = 'Masukkan kas aktual untuk melihat selisih';
            document.getElementById('boxSelisihKas').style.backgroundColor = '#f8f9fa';
            document.getElementById('labelCatatanRequired').classList.add('d-none');
            return;
        }

        const kasAktual = parseFloat(kasAktualStr) || 0;
        const selisih = kasAktual - kasSeharusnya;
        const displaySelisih = document.getElementById('displaySelisih');
        const ketSelisih = document.getElementById('ketSelisih');
        const boxSelisihKas = document.getElementById('boxSelisihKas');
        const labelCatatan = document.getElementById('labelCatatanRequired');

        if (Math.abs(selisih) < 0.01) {
            displaySelisih.textContent = 'Rp 0 (Pas)';
            displaySelisih.className = 'fw-bold mb-0 text-success';
            ketSelisih.textContent = 'Kas fisik di laci sesuai dengan perhitungan sistem.';
            boxSelisihKas.style.backgroundColor = '#e8f5e9';
            boxSelisihKas.style.borderColor = '#c8e6c9';
            labelCatatan.classList.add('d-none');
        } else if (selisih > 0) {
            displaySelisih.textContent = '+ Rp ' + new Intl.NumberFormat('id-ID').format(selisih);
            displaySelisih.className = 'fw-bold mb-0 text-info';
            ketSelisih.textContent = 'Surplus (Uang fisik lebih banyak dari catatan sistem)';
            boxSelisihKas.style.backgroundColor = '#e1f5fe';
            boxSelisihKas.style.borderColor = '#b3e5fc';
            labelCatatan.classList.remove('d-none');
        } else {
            displaySelisih.textContent = '- Rp ' + new Intl.NumberFormat('id-ID').format(Math.abs(selisih));
            displaySelisih.className = 'fw-bold mb-0 text-danger';
            ketSelisih.textContent = 'Defisit (Uang fisik kurang dari catatan sistem)';
            boxSelisihKas.style.backgroundColor = '#ffebee';
            boxSelisihKas.style.borderColor = '#ffcdd2';
            labelCatatan.classList.remove('d-none');
        }
    }

    // Validasi form selesai shift sebelum submit
    document.addEventListener('DOMContentLoaded', function () {
        const formSelesai = document.getElementById('formSelesaiShift');
        if (formSelesai) {
            formSelesai.addEventListener('submit', function (e) {
                const modalAwal = parseFloat(document.getElementById('modalAwalValue').value) || 0;
                const penjualanTunai = parseFloat(document.getElementById('penjualanTunaiValue').value) || 0;
                const pengeluaran = parseFloat((document.getElementById('inputPengeluaranTunai').value || '0').replace(/\./g, '')) || 0;
                const kasSeharusnya = modalAwal + penjualanTunai - pengeluaran;

                const kasAktualInput = document.getElementById('inputKasAktual');
                const kasAktual = parseFloat((kasAktualInput.value || '0').replace(/\./g, '')) || 0;
                const selisih = kasAktual - kasSeharusnya;
                const catatan = document.getElementById('inputCatatan').value.trim();

                if (Math.abs(selisih) > 0.01 && catatan === '') {
                    e.preventDefault();
                    document.getElementById('inputCatatan').classList.add('is-invalid');
                    document.getElementById('inputCatatan').focus();
                    alert('Terdapat selisih kas sebesar Rp ' + new Intl.NumberFormat('id-ID').format(selisih) + '. Anda wajib mengisi catatan penjelasan sebelum menutup shift!');
                    return false;
                }

                // Cegah double submit
                const btnSubmit = document.getElementById('btnSubmitSelesai');
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Menutup Shift...';
                }
            });
        }

        // Cegah double submit pada form mulai shift
        const formMulai = document.getElementById('formMulaiShift');
        if (formMulai) {
            formMulai.addEventListener('submit', function () {
                const btnSubmit = document.getElementById('btnSubmitMulai');
                if (btnSubmit) {
                    btnSubmit.disabled = true;
                    btnSubmit.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memulai Shift...';
                }
            });
        }
    });

    // Buka Modal Detail Shift (Read Only)
    function bukaDetailShift(shiftId) {
        const modal = new bootstrap.Modal(document.getElementById('modalDetailShift'));
        modal.show();

        const content = document.getElementById('contentDetailShift');
        content.innerHTML = `
            <div class="text-center py-4">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Memuat...</span>
                </div>
                <p class="text-muted mt-2 mb-0">Mengambil data sesi shift #${shiftId}...</p>
            </div>
        `;

        fetch(`{{ url('/shift/detail') }}/${shiftId}`, {
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(res => res.json())
        .then(res => {
            if (!res.success) {
                content.innerHTML = `<div class="alert alert-danger">${res.message || 'Gagal memuat data.'}</div>`;
                return;
            }
            const d = res.data;
            let badgeShift = `<span class="badge bg-secondary">${d.nama_shift.toUpperCase()}</span>`;
            if (d.nama_shift === 'pagi') badgeShift = `<span class="badge" style="background-color: #fef08a; color: #854d0e;">Pagi</span>`;
            else if (d.nama_shift === 'sore') badgeShift = `<span class="badge" style="background-color: #e0f2fe; color: #0369a1;">Sore</span>`;
            else if (d.nama_shift === 'malam') badgeShift = `<span class="badge" style="background-color: #f3e8ff; color: #6b21a8;">Malam</span>`;

            let badgeStatus = d.status === 'aktif' 
                ? '<span class="badge bg-success">Aktif</span>' 
                : (d.is_force_close ? '<span class="badge bg-danger">Force Closed by Admin</span>' : '<span class="badge bg-secondary">Selesai</span>');

            let badgeSelisih = '<span class="text-muted">-</span>';
            if (d.status === 'selesai' && d.kas_aktual !== null) {
                if (Math.abs(d.selisih) < 0.01) {
                    badgeSelisih = '<span class="badge bg-success">Pas (Rp 0)</span>';
                } else if (d.selisih > 0) {
                    badgeSelisih = `<span class="badge bg-info">+ ${d.selisih_format}</span>`;
                } else {
                    badgeSelisih = `<span class="badge bg-danger">${d.selisih_format}</span>`;
                }
            }

            content.innerHTML = `
                <div class="row g-3">
                    <div class="col-sm-6">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted" style="width: 140px;">ID Sesi:</td>
                                <td class="fw-bold">#${d.id}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Jenis Shift:</td>
                                <td>${badgeShift}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Status:</td>
                                <td>${badgeStatus}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Waktu Mulai:</td>
                                <td class="fw-semibold">${d.waktu_mulai}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Waktu Selesai:</td>
                                <td class="fw-semibold">${d.waktu_selesai}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Durasi:</td>
                                <td class="fw-semibold text-primary">${d.durasi}</td>
                            </tr>
                        </table>
                    </div>
                    <div class="col-sm-6">
                        <table class="table table-sm table-borderless">
                            <tr>
                                <td class="text-muted" style="width: 160px;">Modal Awal:</td>
                                <td class="fw-bold text-success">${d.modal_awal_format}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Jumlah Transaksi:</td>
                                <td class="fw-semibold">${d.jumlah_transaksi} pesanan</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Total Penjualan:</td>
                                <td class="fw-bold text-primary">${d.total_penjualan_format}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">&nbsp; • Tunai:</td>
                                <td class="text-success fw-semibold">${d.total_tunai_format}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">&nbsp; • QRIS:</td>
                                <td>${d.total_qris_format}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">&nbsp; • Transfer:</td>
                                <td>${d.total_transfer_format}</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Pengeluaran Tunai:</td>
                                <td class="text-danger fw-semibold">${d.total_pengeluaran_format}</td>
                            </tr>
                        </table>
                    </div>
                </div>

                <hr class="my-3 text-muted opacity-25">

                <div class="bg-light p-3 rounded-3 mb-3">
                    <h6 class="fw-bold text-secondary mb-2">Rekonsiliasi Kas Fisik:</h6>
                    <div class="row text-center g-2">
                        <div class="col-4">
                            <small class="text-muted d-block">Kas Seharusnya</small>
                            <span class="fw-bold fs-6 text-dark">${d.kas_seharusnya_format}</span>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Kas Aktual (Fisik)</small>
                            <span class="fw-bold fs-6 text-primary">${d.kas_aktual_format}</span>
                        </div>
                        <div class="col-4">
                            <small class="text-muted d-block">Selisih Kas</small>
                            <div>${badgeSelisih}</div>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <div class="form-label small fw-bold text-muted mb-1">Catatan Shift Kasir:</div>
                    <div class="p-2 bg-body-tertiary rounded border small text-dark">
                        ${d.catatan ? d.catatan.replace(/\n/g, '<br>') : '-'}
                    </div>
                </div>

                ${d.is_force_close ? `
                    <div class="alert alert-danger mt-3 mb-0 small">
                        <strong><i class="bi bi-shield-exclamation me-1"></i>Audit Trail Force Close:</strong><br>
                        Shift ini ditutup paksa oleh Admin: <strong>${d.admin_penutup || 'Admin'}</strong>.<br>
                        Alasan: ${d.alasan_force_close || '-'}
                    </div>
                ` : ''}
            `;
        })
        .catch(err => {
            content.innerHTML = `<div class="alert alert-danger">Terjadi kesalahan saat memuat detail shift: ${err.message}</div>`;
        });
    }
</script>
@endpush

@endsection
