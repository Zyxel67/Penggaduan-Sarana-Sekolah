@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi admin">
        <div class="workspace-section-label">RUANG KERJA</div>
        <a href="{{ route('admin.dashboard') }}" class="workspace-link active"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'dashboard'])</span><span>Dashboard</span></a>
        <a href="{{ route('admin.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Pengaduan</span>
            @if ($unreadChatCount > 0)
                <span class="nav-count nav-count-chat" title="Chat belum dibaca">{{ $unreadChatCount }}</span>
            @endif
        </a>
        <div class="workspace-section-label">DATA SEKOLAH</div>
        <a href="{{ route('admin.kategori') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'category'])</span><span>Kelola Kategori</span></a>
        <a href="{{ route('admin.siswa') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'students'])</span><span>Kelola Siswa</span></a>
        <a href="{{ route('admin.admin') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'admin'])</span><span>Kelola Admin</span></a>
        <div class="workspace-section-label">PINTASAN</div>
        <a href="{{ route('home') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'home'])</span><span>Lihat Aplikasi</span></a>
    </nav>
    <div class="workspace-profile">
        <span class="profile-avatar">{{ strtoupper(substr(session('username', 'A'), 0, 1)) }}</span>
        <span class="profile-copy"><strong>{{ session('username', 'Admin') }}</strong><small>Administrator</small></span>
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
            <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Dashboard</div>
            <h1>Ringkasan Pengaduan</h1>
        </div>
    </header>

    <div class="workspace-content dashboard-content">
        <section class="dashboard-welcome">
            <div><span class="eyebrow muted-eyebrow">PANEL ADMINISTRASI</span>
                <h2>Halo, {{ session('username') }} 👋</h2>
                <p>Berikut ringkasan laporan sarana sekolah terbaru.</p>
            </div>
            <a href="{{ route('admin.reports') }}" class="btn btn-pri">Buka antrean laporan <span aria-hidden="true">→</span></a>
        </section>

        <section class="stats-grid dashboard-stats" aria-label="Statistik pengaduan">
            <div class="stat-card">
                <div class="stat-ic pri">☷</div>
                <div class="stat-ct">
                    <div class="stat-val">{{ $totalLaporan }}</div>
                    <div class="stat-lbl">Total Pengaduan</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-ic wrn">◷</div>
                <div class="stat-ct">
                    <div class="stat-val">{{ $menunggu }}</div>
                    <div class="stat-lbl">Menunggu Ditinjau</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-ic inf">↻</div>
                <div class="stat-ct">
                    <div class="stat-val">{{ $proses }}</div>
                    <div class="stat-lbl">Sedang Diproses</div>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-ic suc">✓</div>
                <div class="stat-ct">
                    <div class="stat-val">{{ $selesai }}</div>
                    <div class="stat-lbl">Selesai</div>
                </div>
            </div>
        </section>

        <section class="card dashboard-table-card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Laporan terbaru</div>
                    <p class="text-sm text-muted">10 pengaduan terakhir yang diterima sistem</p>
                </div>
                <a href="{{ route('admin.reports') }}" class="btn btn-sec btn-sm">Lihat semua <span aria-hidden="true">→</span></a>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Siswa</th>
                            <th>Kelas</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Urgensi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($reports->isEmpty())
                            <tr>
                                <td class="empty-table" colspan="8">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#128233;</span>
                                        <strong>Belum ada pengaduan yang masuk</strong>
                                        <small>Pengaduan baru dari siswa akan tampil di sini begitu dikirim.</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($reports as $row)
                                <tr>
                                    <td class="report-id">#{{ $row->IDPelaporan }}</td>
                                    <td>
                                        <strong>{{ $row->siswa->Nama ?? '-' }}</strong>
                                        <small class="table-subtext">NIS {{ $row->NIS }}</small>
                                    </td>
                                    <td>{{ $row->siswa->Kelas ?? '-' }}</td>
                                    <td>{{ $row->kategori->Ket_Kategori ?? '-' }}</td>
                                    <td>{{ $row->Lokasi }}</td>
                                    <td><span class="urgency-badge urgency-{{ strtolower($row->Urgensi ?? 'Sedang') }}">{{ $row->Urgensi ?? 'Sedang' }}</span></td>
                                    <td><span class="status-badge status-{{ $row->Status }}">{{ $row->Status }}</span></td>
                                    <td>
                                        <div class="dashboard-report-actions">
                                            <a href="{{ route('admin.reports') }}#detail-{{ $row->IDPelaporan }}"
                                               class="btn btn-sm btn-out">Detail</a>
                                            <a href="{{ route('chat.report', ['id' => $row->IDPelaporan]) }}"
                                               class="btn btn-sm btn-pri chat-btn">
                                                Tanggapan
                                                @if (isset($unreadChatReportIds[(int) $row->IDPelaporan]))
                                                    <span class="btn-chat-count" aria-label="1 chat belum dibaca"
                                                          title="Ada chat siswa yang belum dibaca">1</span>
                                                @endif
                                            </a>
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
@endsection
