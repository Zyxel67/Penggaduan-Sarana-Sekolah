@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar">
    <a href="{{ route('admin.dashboard') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi admin">
        <div class="workspace-section-label">RUANG KERJA</div>
        <a href="{{ route('admin.dashboard') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'dashboard'])</span><span>Dashboard</span></a>
        <a href="{{ route('admin.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kelola Pengaduan</span></a>
        <div class="workspace-section-label">DATA SEKOLAH</div>
        <a href="{{ route('admin.kategori') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'category'])</span><span>Kelola Kategori</span></a>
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
            <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Data Sekolah</div>
            <h1>Kelola Kategori</h1>
        </div>
    </header>

    <div class="workspace-content">
        <section class="section-heading">
            <div>
                <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                <h2>Kategori Pengaduan</h2>
                <p class="section-caption">Atur jenis masalah yang dapat dipilih siswa saat mengirim laporan.</p>
            </div>
            <a href="#form-kategori" class="btn btn-pri">＋ Tambah Kategori</a>
        </section>

        @if ($success)
            <div class="alert alert-success">{{ $success }}</div>
        @endif
        @if ($error)
            <div class="alert alert-error">{{ $error }}</div>
        @endif

        <section class="card mb-6" id="form-kategori">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">{{ $editData ? 'Edit Kategori' : 'Tambah Kategori' }}</div>
                    <p class="text-sm text-muted">{{ $editData ? 'Perbarui nama kategori yang dipilih.' : 'Tambahkan kategori agar siswa dapat mengelompokkan laporan.' }}</p>
                </div>
            </div>
            <div class="card-bd">
                <form method="POST" action="{{ route('admin.kategori') }}" class="form-row">
                    @csrf
                    <input type="hidden" name="action" value="{{ $editData ? 'edit' : 'add' }}">
                    @if ($editData)
                        <input type="hidden" name="idk" value="{{ $editData->IDK }}">
                    @endif
                    <div class="form-group w-full">
                        <label for="ket">Nama Kategori</label>
                        <input id="ket" type="text" name="ket" required class="form-control"
                               value="{{ old('ket', $editData->Ket_Kategori ?? '') }}"
                               placeholder="Contoh: Kerusakan Kelas, Toilet, dll">
                    </div>
                    <div class="form-group w-full">
                        <button type="submit" class="btn btn-pri btn-lg">
                            {{ $editData ? 'Simpan Perubahan' : 'Simpan Kategori' }}
                        </button>
                        @if ($editData)
                            <a href="{{ route('admin.kategori') }}" class="btn btn-gh btn-lg ml-3">Batal</a>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        <section class="card dashboard-table-card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Daftar Kategori</div>
                    <p class="text-sm text-muted">Kategori yang tersedia untuk pelaporan sarana.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama Kategori</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($kategori->isEmpty())
                            <tr>
                                <td class="empty-table" colspan="3">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#127991;</span>
                                        <strong>Belum ada data kategori</strong>
                                        <small>Tambahkan kategori agar laporan dapat dikelompokkan.</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($kategori as $row)
                                <tr>
                                    <td class="report-id">{{ $row->IDK }}</td>
                                    <td>{{ $row->Ket_Kategori }}</td>
                                    <td>
                                        <a href="{{ route('admin.kategori', ['edit' => $row->IDK]) }}"
                                           class="btn btn-sm btn-out">Edit</a>
                                        <form method="POST" action="{{ route('admin.kategori') }}" class="inline"
                                              onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                            @csrf
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="idk" value="{{ $row->IDK }}">
                                            <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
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
