@extends('layouts.app')

@section('content')
@if (!$isPrint)
<aside class="workspace-sidebar">
    <a href="{{ route('petugas.reports') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi petugas">
        <div class="workspace-section-label">RUANG KERJA</div>
        <a href="{{ route('petugas.reports') }}" class="workspace-link active"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Pengaduan</span></a>
        <div class="workspace-section-label">PINTASAN</div>
        <a href="{{ route('home') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'home'])</span><span>Lihat Aplikasi</span></a>
    </nav>
    <div class="workspace-profile">
        <span class="profile-avatar">{{ strtoupper(substr(session('username', 'P'), 0, 1)) }}</span>
        <span class="profile-copy"><strong>{{ session('username', 'Petugas') }}</strong><small>{{ session('hak') }}</small></span>
        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="profile-logout" aria-label="Keluar" title="Keluar"
                    onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</button>
        </form>
    </div>
</aside>
@endif

<main class="workspace-main">
    @if (!$isPrint)
    <header class="workspace-topbar">
        <div>
            <div class="workspace-breadcrumb">Ruang Petugas <span>/</span> Pengaduan <span>/</span> Detail</div>
            <h1>Detail Pengaduan #{{ $report->IDPelaporan }}</h1>
        </div>
        <div class="topbar-actions petugas-detail-actions">
            <a href="{{ route('petugas.reports') }}" class="btn btn-gh">← Kembali ke Pengaduan</a>
            <a href="{{ route('chat.report', ['id' => $report->IDPelaporan]) }}" class="btn btn-pri">Tanggapan Pelapor</a>
            <a href="{{ route('petugas.detail', ['id' => $report->IDPelaporan]) }}?print=1" class="btn btn-gh" target="_blank">🖨️ Cetak</a>
        </div>
    </header>
    @endif

    <div class="workspace-content">
        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <section class="card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Informasi Pengaduan</div>
                    <p class="text-sm text-muted">Tinjau identitas pelapor, keterangan, dan bukti yang dilampirkan.</p>
                </div>
            </div>
            <div class="card-bd">
                <div class="form-row">
                    <div class="form-group"><label>ID Pelaporan</label><p class="text-muted">#{{ $report->IDPelaporan }}</p></div>
                    <div class="form-group"><label>NIS</label><p class="text-muted">{{ $report->NIS }}</p></div>
                    <div class="form-group"><label>Nama Siswa</label><p class="text-muted">{{ $report->siswa->Nama ?? '-' }}</p></div>
                    <div class="form-group"><label>Kelas</label><p class="text-muted">{{ $report->siswa->Kelas ?? '-' }}</p></div>
                    <div class="form-group"><label>Kategori</label><p class="text-muted">{{ $report->kategori->Ket_Kategori ?? '-' }}</p></div>
                    <div class="form-group"><label>Lokasi</label><p class="text-muted">{{ $report->Lokasi }}</p></div>
                    <div class="form-group w-full"><label>Keterangan / Deskripsi</label>
                        <p class="text-muted">{{ nl2br(e($report->Ket)) }}</p></div>
                    <div class="form-group"><label>Status Saat Ini</label>
                        <span class="status-badge status-{{ $report->Status }}">{{ $report->Status }}</span></div>
                    <div class="form-group"><label>Tingkat Urgensi</label>
                        <span class="urgency-badge urgency-{{ strtolower($report->Urgensi ?? 'Sedang') }}">{{ $report->Urgensi ?? 'Sedang' }}</span></div>
                    <div class="form-group">
                        <label>Foto Bukti</label>
                        @if (!empty($report->Foto) && file_exists(storage_path('app/public/' . $report->Foto)))
                            <img src="{{ asset('storage/' . $report->Foto) }}" alt="Foto bukti laporan"
                                 class="report-evidence js-image-zoom" role="button" tabindex="0">
                        @else
                            <span class="text-muted text-xs">Tidak ada foto</span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        @if (!$isPrint)
        <section class="card mt-6 no-print">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Perbarui Status</div>
                    <p class="text-sm text-muted">Perubahan status langsung terlihat pada riwayat pengaduan siswa.</p>
                </div>
            </div>
            <div class="card-bd">
                <form method="POST" action="{{ route('reports.update', ['id' => $report->IDPelaporan]) }}" class="form-row">
                    @csrf
                    <div class="form-group">
                        <label for="status">Status Baru</label>
                        <select id="status" name="status" required class="form-control">
                            <option value="Menunggu" {{ $report->Status === 'Menunggu' ? 'selected' : '' }}>Menunggu</option>
                            <option value="Proses" {{ $report->Status === 'Proses' ? 'selected' : '' }}>Proses</option>
                            <option value="Selesai" {{ $report->Status === 'Selesai' ? 'selected' : '' }}>Selesai</option>
                        </select>
                    </div>
                    <div class="form-group w-full"><button type="submit" name="update_status" class="btn btn-pri btn-lg">Simpan Status</button></div>
                </form>
            </div>
        </section>
        @endif
        @if (!$isPrint)
        <footer class="workspace-footer">© {{ date('Y') }} Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        @endif
    </div>
</main>
@if (!$isPrint)
<script src="{{ asset('js/image-zoom.js') }}"></script>
@endif
@endsection
