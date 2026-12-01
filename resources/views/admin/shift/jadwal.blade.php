@extends('layouts.app')

@section('title', 'Pengaturan Jadwal Shift - Ngesis Coffee')
@section('header_title', 'Jadwal & Jenis Shift')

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
                <i class="bi bi-clock-history text-primary me-2"></i>Manajemen Jadwal & Jenis Shift
            </h4>
            <p class="text-muted mb-0">Kelola master referensi jam kerja shift untuk acuan operasional kasir.</p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex justify-content-md-end gap-2">
            <a href="{{ route('admin.shift') }}" class="btn btn-outline-secondary rounded-pill px-3 fw-semibold">
                <i class="bi bi-speedometer2 me-1"></i>Monitoring & Riwayat
            </a>
            <button type="button" class="btn btn-primary rounded-pill px-3 fw-semibold shadow-sm" style="background-color: #6F4E37; border-color: #6F4E37;" data-bs-toggle="modal" data-bs-target="#modalTambahJadwal">
                <i class="bi bi-plus-circle me-1"></i>Tambah Jenis Shift
            </button>
        </div>
    </div>

    <!-- Informasi Aturan Jadwal -->
    <div class="alert alert-light border shadow-xs rounded-4 p-3 mb-4 d-flex align-items-center">
        <i class="bi bi-info-circle-fill fs-3 text-primary me-3"></i>
        <div class="small text-muted">
            <strong class="text-dark d-block">Catatan Penting Operasional Shift:</strong>
            Jadwal shift di bawah ini berfungsi sebagai <strong>referensi jam kerja</strong>, bukan penutup shift otomatis. Waktu mulai dan selesai aktual sesi shift kasir selalu dicatat sesuai jam kerja nyata di lapangan, dan shift malam yang melintasi tengah malam (pukul 00:00) tetap dihitung sebagai satu sesi penuh sampai kasir mengakhirinya.
        </div>
    </div>

    <!-- Tabel Master Jenis Shift -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white py-3 px-4 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="fw-bold text-secondary mb-0">
                <i class="bi bi-list-stars me-2 text-primary"></i>Daftar Jenis Shift & Jadwal Acuan
            </h5>
            <span class="badge bg-light text-dark border px-3 py-2 rounded-pill">
                Total: {{ $jadwalList->count() }} Jenis Shift
            </span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4 py-3" style="width: 60px;">No</th>
                            <th>Nama Shift</th>
                            <th>Jam Mulai (Acuan)</th>
                            <th>Jam Selesai (Acuan)</th>
                            <th>Rentang Waktu</th>
                            <th>Status</th>
                            <th>Keterangan</th>
                            <th class="pe-4 text-center" style="width: 200px;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($jadwalList as $index => $j)
                        <tr>
                            <td class="ps-4 fw-semibold text-muted">{{ $index + 1 }}</td>
                            <td>
                                @if(strtolower($j->nama_shift) === 'pagi')
                                    <span class="badge" style="background-color: #fef08a; color: #854d0e; font-weight: 600; padding: 6px 14px; border-radius: 20px;">
                                        <i class="bi bi-sun me-1"></i>Pagi
                                    </span>
                                @elseif(strtolower($j->nama_shift) === 'sore')
                                    <span class="badge" style="background-color: #e0f2fe; color: #0369a1; font-weight: 600; padding: 6px 14px; border-radius: 20px;">
                                        <i class="bi bi-cloud-sun me-1"></i>Sore
                                    </span>
                                @elseif(strtolower($j->nama_shift) === 'malam')
                                    <span class="badge" style="background-color: #f3e8ff; color: #6b21a8; font-weight: 600; padding: 6px 14px; border-radius: 20px;">
                                        <i class="bi bi-moon-stars me-1"></i>Malam
                                    </span>
                                @else
                                    <span class="badge bg-secondary rounded-pill px-3">{{ ucfirst($j->nama_shift) }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="fw-bold text-dark">
                                    {{ \Carbon\Carbon::parse($j->jam_mulai)->format('H:i') }}
                                </span>
                            </td>
                            <td>
                                <span class="fw-bold text-dark">
                                    {{ \Carbon\Carbon::parse($j->jam_selesai)->format('H:i') }}
                                </span>
                            </td>
                            <td>
                                <span class="badge bg-light text-secondary border px-3 py-1">
                                    {{ $j->rentang_jam }}
                                </span>
                            </td>
                            <td>
                                @if($j->is_aktif)
                                    <span class="badge bg-success rounded-pill px-3 py-1">Aktif</span>
                                @else
                                    <span class="badge bg-secondary rounded-pill px-3 py-1">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <span class="small text-muted">{{ $j->keterangan ?: '-' }}</span>
                            </td>
                            <td class="pe-4 text-center">
                                <div class="d-flex justify-content-center gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalEditJadwal{{ $j->id }}">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </button>
                                    <form action="{{ route('admin.shift.jadwal.toggle', $j->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn btn-sm {{ $j->is_aktif ? 'btn-outline-warning' : 'btn-outline-success' }} rounded-pill px-3" aria-label="{{ $j->is_aktif ? 'Nonaktifkan' : 'Aktifkan' }} shift {{ $j->nama_shift }}" title="{{ $j->is_aktif ? 'Nonaktifkan shift' : 'Aktifkan shift' }}">
                                            <i class="bi {{ $j->is_aktif ? 'bi-pause-circle' : 'bi-play-circle' }}" aria-hidden="true"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>

                        <!-- Modal Edit Jenis Shift -->
                        <div class="modal fade" id="modalEditJadwal{{ $j->id }}" tabindex="-1" aria-labelledby="modalEditLabel{{ $j->id }}" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content border-0 rounded-4 shadow">
                                    <div class="modal-header border-0 pb-0">
                                        <h5 class="modal-title fw-bold text-secondary" id="modalEditLabel{{ $j->id }}">
                                            <i class="bi bi-pencil-square text-primary me-2"></i>Edit Jenis Shift
                                        </h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                    </div>
                                    <form action="{{ route('admin.shift.jadwal.update', $j->id) }}" method="POST">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-body py-3">
                                            <div class="mb-3">
                                                <label for="nama_shift_{{ $j->id }}" class="form-label small fw-bold text-secondary">Nama Shift <span class="text-danger">*</span></label>
                                                <input type="text" id="nama_shift_{{ $j->id }}" class="form-control" name="nama_shift" value="{{ $j->nama_shift }}" required>
                                            </div>
                                            <div class="row g-2 mb-3">
                                                <div class="col-6">
                                                    <label for="jam_mulai_{{ $j->id }}" class="form-label small fw-bold text-secondary">Jam Mulai Acuan <span class="text-danger">*</span></label>
                                                    <input type="time" id="jam_mulai_{{ $j->id }}" class="form-control" name="jam_mulai" value="{{ \Carbon\Carbon::parse($j->jam_mulai)->format('H:i') }}" required>
                                                </div>
                                                <div class="col-6">
                                                    <label for="jam_selesai_{{ $j->id }}" class="form-label small fw-bold text-secondary">Jam Selesai Acuan <span class="text-danger">*</span></label>
                                                    <input type="time" id="jam_selesai_{{ $j->id }}" class="form-control" name="jam_selesai" value="{{ \Carbon\Carbon::parse($j->jam_selesai)->format('H:i') }}" required>
                                                </div>
                                            </div>
                                            <div class="mb-3">
                                                <label for="keterangan_{{ $j->id }}" class="form-label small fw-bold text-secondary">Keterangan</label>
                                                <input type="text" id="keterangan_{{ $j->id }}" class="form-control" name="keterangan" value="{{ $j->keterangan }}" placeholder="Deskripsi shift...">
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" role="switch" id="is_aktif{{ $j->id }}" name="is_aktif" value="1" {{ $j->is_aktif ? 'checked' : '' }}>
                                                <label class="form-check-label small fw-semibold" for="is_aktif{{ $j->id }}">Status Aktif (dapat dipilih kasir)</label>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-0 pt-0 gap-2">
                                            <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold shadow-sm" style="background-color: #6F4E37; border-color: #6F4E37;">
                                                Simpan Perubahan
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-1 d-block mb-2 opacity-50"></i>
                                <p class="mb-0">Belum ada jenis shift yang terdaftar.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

</div>

<!-- Modal Tambah Jenis Shift -->
<div class="modal fade" id="modalTambahJadwal" tabindex="-1" aria-labelledby="modalTambahLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0">
                <h5 class="modal-title fw-bold text-secondary" id="modalTambahLabel">
                    <i class="bi bi-plus-circle text-primary me-2"></i>Tambah Jenis Shift Baru
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="{{ route('admin.shift.jadwal.store') }}" method="POST">
                @csrf
                <div class="modal-body py-3">
                    <div class="mb-3">
                        <label for="nama_shift_baru" class="form-label small fw-bold text-secondary">Nama Shift <span class="text-danger">*</span></label>
                        <input type="text" id="nama_shift_baru" class="form-control" name="nama_shift" placeholder="Contoh: Middle, Malam, Event..." required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label for="jam_mulai_baru" class="form-label small fw-bold text-secondary">Jam Mulai Acuan <span class="text-danger">*</span></label>
                            <input type="time" id="jam_mulai_baru" class="form-control" name="jam_mulai" required>
                        </div>
                        <div class="col-6">
                            <label for="jam_selesai_baru" class="form-label small fw-bold text-secondary">Jam Selesai Acuan <span class="text-danger">*</span></label>
                            <input type="time" id="jam_selesai_baru" class="form-control" name="jam_selesai" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label for="keterangan_baru" class="form-label small fw-bold text-secondary">Keterangan</label>
                        <input type="text" id="keterangan_baru" class="form-control" name="keterangan" placeholder="Contoh: Shift operasional tambahan...">
                    </div>
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_aktif_new" name="is_aktif" value="1" checked>
                        <label class="form-check-label small fw-semibold" for="is_aktif_new">Status Aktif (dapat dipilih kasir saat mulai shift)</label>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 gap-2">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold shadow-sm" style="background-color: #6F4E37; border-color: #6F4E37;">
                        <i class="bi bi-plus-circle me-1"></i>Tambah Shift
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@endsection

