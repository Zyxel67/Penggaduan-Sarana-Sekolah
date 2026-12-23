@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar">
    <a href="{{ route('home') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi petugas">
        <div class="workspace-section-label">RUANG KERJA</div>
        <a href="{{ route('petugas.reports') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Pengaduan</span>
            @if ($unreadCount > 0)
                <span class="nav-count nav-count-chat" title="Chat belum dibaca">{{ $unreadCount }}</span>
            @endif
        </a>
        <a href="{{ route('admin.siswa') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'student-add'])</span><span>Tambah Siswa</span></a>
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

<main class="workspace-main">
    <header class="workspace-topbar">
        <div>
            <div class="workspace-breadcrumb">Ruang Petugas <span>/</span> Pengaduan</div>
            <h1>Kelola Pengaduan</h1>
        </div>
    </header>

    <div class="workspace-content dashboard-content">
        @if ($success)
            <div class="alert alert-success">{{ $success }}</div>
        @endif

        <section class="dashboard-welcome">
            <div><span class="eyebrow muted-eyebrow">PANEL PETUGAS</span>
                <h2>Halo, {{ session('username', 'Petugas') }} 👋</h2>
                <p>Tinjau pengaduan masuk, berkomunikasi dengan pelapor, dan perbarui status penanganan.</p>
            </div>
            <a href="#daftar-pengaduan" class="btn btn-pri">Buka antrean laporan <span aria-hidden="true">→</span></a>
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

        <section class="card dashboard-table-card" id="daftar-pengaduan">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Daftar Pengaduan</div>
                    <p class="text-sm text-muted">Buka detail untuk meninjau bukti dan memperbarui status, atau lanjutkan percakapan melalui chat.</p>
                </div>
                <a href="{{ route('admin.annual_summary') }}" class="btn btn-sec">Cetak Summary</a>
            </div>
            <div class="card-bd petugas-filter-card">
                <form method="GET" action="{{ route('petugas.reports') }}#daftar-pengaduan" class="petugas-filter-form">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="form-group">
                        <label for="search">Cari pengaduan</label>
                        <input id="search" name="search" type="search" class="form-control"
                               value="{{ $search }}" placeholder="Nama, NIS, lokasi, kategori, atau ID">
                    </div>
                    <button type="submit" class="btn btn-pri">Cari</button>
                    @if ($search !== '' || $tab !== 'all')
                        <a href="{{ route('petugas.reports') }}#daftar-pengaduan" class="btn btn-gh">Reset</a>
                    @endif
                </form>
                <nav class="report-tabs" aria-label="Filter status pengaduan">
                    <a href="{{ route('petugas.reports', ['tab' => 'all', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'all' ? 'active' : '' }}">Semua</a>
                    <a href="{{ route('petugas.reports', ['tab' => 'unread', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'unread' ? 'active' : '' }}">
                        Belum dibaca <span class="tab-count">{{ $unreadCount }}</span>
                    </a>
                    <a href="{{ route('petugas.reports', ['tab' => 'menunggu', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'menunggu' ? 'active' : '' }}">Menunggu</a>
                    <a href="{{ route('petugas.reports', ['tab' => 'proses', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'proses' ? 'active' : '' }}">Diproses</a>
                    <a href="{{ route('petugas.reports', ['tab' => 'selesai', 'search' => $search]) }}#daftar-pengaduan"
                       class="{{ $tab === 'selesai' ? 'active' : '' }}">Selesai</a>
                </nav>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Urgensi</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if (count($filteredRows) === 0)
                            <tr>
                                <td class="empty-table" colspan="9">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#128269;</span>
                                        <strong>{{ $search !== '' || $tab !== 'all' ? 'Tidak ada pengaduan yang cocok dengan filter' : 'Belum ada data pengaduan' }}</strong>
                                        <small>{{ $search !== '' || $tab !== 'all' ? 'Coba ubah kata kunci pencarian atau pilih tab lain.' : 'Ajukan pengaduan akan tampil di sini begitu siswa mengirimkannya.' }}</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($filteredRows as $row)
                                <tr>
                                    <td class="report-id">#{{ $row->IDPelaporan }}</td>
                                    <td>{{ $row->NIS }}</td>
                                    <td>{{ $row->siswa->Nama ?? '-' }}</td>
                                    <td>{{ $row->siswa->Kelas ?? '-' }}</td>
                                    <td>{{ $row->kategori->Ket_Kategori ?? '-' }}</td>
                                    <td>{{ $row->Lokasi }}</td>
                                    <td><span class="urgency-badge urgency-{{ strtolower($row->Urgensi ?? 'Sedang') }}">{{ $row->Urgensi ?? 'Sedang' }}</span></td>
                                    <td><span class="status-badge status-{{ $row->Status }}">{{ $row->Status }}</span></td>
                                    <td>
                                        <a href="{{ route('petugas.detail', ['id' => $row->IDPelaporan]) }}"
                                           class="btn btn-sm btn-out">Detail</a>
                                        <a href="{{ route('chat.report', ['id' => $row->IDPelaporan]) }}"
                                           class="btn btn-sm btn-pri">Tanggapan</a>
                                        <a href="{{ route('petugas.detail', ['id' => $row->IDPelaporan]) }}?print=1"
                                           class="btn btn-sm btn-gh">Cetak</a>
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
