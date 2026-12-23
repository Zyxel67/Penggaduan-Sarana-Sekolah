@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar">
    <a href="{{ route('home') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi siswa">
        <div class="workspace-section-label">MENU UTAMA</div>
        <a href="{{ route('home') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'home'])</span><span>Beranda</span></a>
        <a href="{{ route('reports.create') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'file-plus'])</span><span>Ajukan Pengaduan</span></a>
        <a href="{{ route('my.reports') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'file-text'])</span><span>Pengaduan Saya</span>
            @if ($reportCounts['unread'] > 0)
                <span class="nav-count">{{ $reportCounts['unread'] }}</span>
            @endif
        </a>
    </nav>
    <div class="workspace-profile">
        <span class="profile-avatar">{{ strtoupper(substr(session('username', 'S'), 0, 1)) }}</span>
        <span class="profile-copy"><strong>{{ session('username', 'Siswa') }}</strong><small>Siswa · NIS {{ $studentNis }}</small></span>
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
            <div class="workspace-breadcrumb">Ruang Siswa <span>/</span> Pengaduan</div>
            <h1>Pengaduan Saya</h1>
        </div>
    </header>

    <div class="workspace-content student-reports-content">
        <section class="section-heading">
            <div>
                <span class="eyebrow muted-eyebrow">RUANG SISWA</span>
                <h2>Riwayat Pengaduan</h2>
                <p class="section-caption">Lihat status, urgensi, dan tanggapan untuk laporan Anda.</p>
            </div>
            <a href="{{ route('reports.create') }}" class="btn btn-pri">＋ Buat pengaduan</a>
        </section>

        @if ($submittedSuccess)
            <div class="alert alert-success">Pengaduan berhasil dikirim dan sudah tercatat di bawah.</div>
        @endif

        @if ($error)
            <div class="alert alert-error">{{ $error }}</div>
        @endif

        <section class="card dashboard-table-card student-report-table-card" id="daftar-pengaduan">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Daftar Pengaduan</div>
                    <p class="text-sm text-muted">NIS {{ $studentNis }} · {{ count($filteredReports) }} laporan</p>
                </div>
            </div>
            <div class="card-bd petugas-filter-card">
                <form method="GET" action="{{ route('my.reports') }}#daftar-pengaduan" class="student-report-filter">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="form-group">
                        <label for="search">Cari pengaduan</label>
                        <input id="search" name="search" type="search" class="form-control"
                               value="{{ $search }}" placeholder="ID, kategori, lokasi, urgensi">
                    </div>
                    <button type="submit" class="btn btn-pri">Cari</button>
                    @if ($search !== '' || $tab !== 'all')
                        <a href="{{ route('my.reports') }}#daftar-pengaduan" class="btn btn-gh">Reset</a>
                    @endif
                </form>
                <nav class="report-tabs" aria-label="Filter pengaduan">
                    <a href="{{ route('my.reports', ['tab' => 'all', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'all' ? 'active' : '' }}">
                        Semua <span class="tab-count">{{ $reportCounts['all'] }}</span>
                    </a>
                    <a href="{{ route('my.reports', ['tab' => 'unread', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'unread' ? 'active' : '' }}">
                        Belum dibaca <span class="tab-count">{{ $reportCounts['unread'] }}</span>
                    </a>
                    <a href="{{ route('my.reports', ['tab' => 'menunggu', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'menunggu' ? 'active' : '' }}">
                        Menunggu <span class="tab-count">{{ $reportCounts['menunggu'] }}</span>
                    </a>
                    <a href="{{ route('my.reports', ['tab' => 'proses', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'proses' ? 'active' : '' }}">
                        Diproses <span class="tab-count">{{ $reportCounts['proses'] }}</span>
                    </a>
                    <a href="{{ route('my.reports', ['tab' => 'selesai', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'selesai' ? 'active' : '' }}">
                        Selesai <span class="tab-count">{{ $reportCounts['selesai'] }}</span>
                    </a>
                </nav>
            </div>
            <div class="table-wrap">
                <table class="data-table student-report-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Keterangan</th>
                            <th>Urgensi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (empty($filteredReports))
                            <tr>
                                <td class="empty-table" colspan="7">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#128269;</span>
                                        <strong>{{ $search !== '' || $tab !== 'all' ? 'Tidak ada pengaduan yang cocok dengan filter' : 'Belum ada pengaduan' }}</strong>
                                        <small>{{ $search !== '' || $tab !== 'all' ? 'Coba ubah kata kunci pencarian atau pilih tab lain.' : 'Klik tombol Buat Pengaduan untuk mengirim laporan pertama Anda.' }}</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($filteredReports as $report)
                                @php
                                    $urgency = $report->Urgensi ?? 'Sedang';
                                @endphp
                                <tr>
                                    <td class="report-id">
                                        #{{ $report->IDPelaporan }}
                                        @if ((int) $report->unread_count > 0)
                                            <small class="table-subtext">Tanggapan baru</small>
                                        @endif
                                    </td>
                                    <td>{{ $report->kategori->Ket_Kategori ?? '-' }}</td>
                                    <td>{{ $report->Lokasi }}</td>
                                    <td class="student-report-description">{{ $report->Ket }}</td>
                                    <td><span class="urgency-badge urgency-{{ strtolower($urgency) }}">{{ $urgency }}</span></td>
                                    <td><span class="status-badge status-{{ $report->Status }}">{{ $report->Status }}</span></td>
                                    <td>
                                        <div class="student-report-actions">
                                            @if (!empty($report->Foto) && file_exists(storage_path('app/public/' . $report->Foto)))
                                                <img class="report-thumb js-image-zoom"
                                                     src="{{ asset('storage/' . $report->Foto) }}"
                                                     alt="Perbesar foto bukti pengaduan #{{ $report->IDPelaporan }}"
                                                     role="button" tabindex="0">
                                            @endif
                                            <a href="{{ route('chat.report', ['id' => $report->IDPelaporan]) }}"
                                               class="btn btn-sm btn-pri">Tanggapan</a>
                                            <a href="{{ route('chat.report', ['id' => $report->IDPelaporan]) }}?print=1"
                                               class="btn btn-sm btn-gh">Cetak</a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                </table>
            </div>
        </section>
        <footer class="workspace-footer">© {{ date('Y') }} Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
    </div>
</main>
<script src="{{ asset('js/image-zoom.js') }}"></script>
@endsection
