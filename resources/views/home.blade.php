@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar">
    <a href="{{ route('home') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi utama">
        <div class="workspace-section-label">MENU UTAMA</div>
        <a href="{{ route('home') }}" class="workspace-link active"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'home'])</span><span>Beranda</span></a>
        <a href="{{ route('reports.create') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'file-plus'])</span><span>Ajukan Pengaduan</span></a>
        @if ($isStudent)
            <a href="{{ route('my.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'file-text'])</span><span>Pengaduan Saya</span></a>
        @endif

        @if ($isAdmin)
            <div class="workspace-section-label">RUANG ADMIN</div>
            <a href="{{ route('admin.dashboard') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'dashboard'])</span><span>Dashboard Admin</span></a>
            <a href="{{ route('admin.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Laporan</span></a>
            <a href="{{ route('admin.siswa') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'students'])</span><span>Kelola Siswa</span></a>
        @elseif ($isPetugas)
            <div class="workspace-section-label">RUANG PETUGAS</div>
            <a href="{{ route('petugas.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Laporan</span></a>
        @endif
    </nav>
    <div class="workspace-profile">
        <span class="profile-avatar">{{ $userInitial }}</span>
        <span class="profile-copy"><strong>{{ $username }}</strong><small>{{ session('hak') }}</small></span>
        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="profile-logout" aria-label="Keluar" title="Keluar"
                    onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</button>
        </form>
    </div>
</aside>

<main class="workspace-main">
    <header class="workspace-topbar">
        <div>
            <div class="workspace-breadcrumb">PeKa <span>/</span> Beranda</div>
            <h1>Beranda</h1>
        </div>
    </header>

    <div class="workspace-content">
        <section class="welcome-panel">
            <div class="welcome-copy">
                <span class="eyebrow"><span class="eyebrow-dot"></span> LAYANAN SARANA SEKOLAH</span>
                <h2>Ada fasilitas sekolah yang perlu diperbaiki?</h2>
                <p>Sampaikan laporan dengan jelas. Tim sekolah akan meninjau dan memperbarui statusnya agar kamu bisa memantau tindak lanjut.</p>
                <div class="welcome-actions">
                    <a href="{{ route('reports.create') }}" class="btn btn-pri btn-lg">＋ Buat pengaduan</a>
                    @if ($isStudent)
                        <a href="{{ route('my.reports') }}" class="btn btn-bright btn-lg">Pengaduan saya <span aria-hidden="true">→</span></a>
                    @endif
                    @if ($isAdmin)
                        <a href="{{ route('admin.dashboard') }}" class="btn btn-bright btn-lg">⚙️ Panel Admin</a>
                    @elseif ($isPetugas)
                        <a href="{{ route('petugas.reports') }}" class="btn btn-bright btn-lg">📋 Panel Petugas</a>
                    @endif
                </div>
            </div>
            <div class="report-preview" aria-label="Pratinjau alur status laporan">
                <div class="preview-head"><span class="preview-icon">☷</span><span><strong>Alur laporan</strong><small>Proses yang transparan</small></span><span class="preview-menu">•••</span></div>
                <div class="preview-line"><span class="preview-step done">✓</span><span><strong>Dikirim</strong><small>Laporan diterima sistem</small></span><span class="step-time">01</span></div>
                <div class="preview-line"><span class="preview-step current">2</span><span><strong>Ditinjau</strong><small>Admin memeriksa laporan</small></span><span class="step-tag">PROSES</span></div>
                <div class="preview-line"><span class="preview-step">3</span><span><strong>Ditindaklanjuti</strong><small>Perbaikan oleh tim sekolah</small></span></div>
                <div class="preview-note"><span>💡</span> Masuk dengan akun siswa untuk melihat laporanmu.</div>
            </div>
            <div class="welcome-orb orb-one"></div><div class="welcome-orb orb-two"></div>
        </section>

        <section class="workspace-section-block">
            <div class="section-heading"><div><span class="eyebrow muted-eyebrow">AKSES CEPAT</span><h2>Mulai dari sini</h2></div><span class="section-caption">Pilih aktivitas untuk melanjutkan</span></div>
            <div class="quick-grid">
                <a href="{{ route('reports.create') }}" class="quick-card">
                    <span class="quick-icon purple-icon">＋</span><span class="quick-copy"><strong>Buat pengaduan</strong><small>Laporkan fasilitas yang rusak atau bermasalah.</small></span><span class="quick-arrow">→</span>
                </a>
                @if ($isStudent)
                    <a href="{{ route('my.reports') }}" class="quick-card">
                        <span class="quick-icon cyan-icon">⌕</span><span class="quick-copy"><strong>Pengaduan saya</strong><small>Lihat status laporan yang Anda kirim.</small></span><span class="quick-arrow">→</span>
                    </a>
                @endif
                @if ($isAdmin)
                <a href="{{ route('admin.dashboard') }}" class="quick-card">
                    <span class="quick-icon amber-icon">▦</span><span class="quick-copy"><strong>Dashboard admin</strong><small>Tinjau laporan dan kelola data sekolah.</small></span><span class="quick-arrow">→</span>
                </a>
                @elseif ($isPetugas)
                <a href="{{ route('petugas.reports') }}" class="quick-card">
                    <span class="quick-icon amber-icon">☷</span><span class="quick-copy"><strong>Daftar laporan</strong><small>Tinjau laporan yang masuk dari siswa.</small></span><span class="quick-arrow">→</span>
                </a>
                @endif
            </div>
        </section>

        <section class="guidance-panel">
            <div class="guidance-heading"><span class="guidance-symbol">i</span><div><strong>Supaya laporan cepat ditindaklanjuti</strong><small>Berikan informasi yang mudah dipahami tim sekolah.</small></div></div>
            <div class="guidance-items"><span><b>01</b> Pilih kategori yang sesuai</span><span><b>02</b> Tulis lokasi dengan spesifik</span><span><b>03</b> Lampirkan foto jika tersedia</span></div>
        </section>
        <footer class="workspace-footer">© {{ date('Y') }} Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
    </div>
</main>
@endsection
