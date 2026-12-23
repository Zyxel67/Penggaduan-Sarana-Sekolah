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
        <a href="{{ route('admin.kategori') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'category'])</span><span>Kelola Kategori</span></a>
        <a href="{{ route('admin.siswa') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'students'])</span><span>Kelola Siswa</span></a>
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
            <h1>Kelola Data Siswa</h1>
        </div>
    </header>

    <div class="workspace-content">
        <section class="section-heading">
            <div>
                <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                <h2>Manajemen Siswa</h2>
                <p class="section-caption">Tambahkan, perbarui, dan kelola akun siswa sekolah.</p>
            </div>
            <a href="#form-siswa" class="btn btn-pri">＋ Tambah Siswa</a>
        </section>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <section class="card mb-6" id="form-siswa">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">{{ $editData ? 'Edit Siswa' : 'Tambah Siswa' }}</div>
                    <p class="text-sm text-muted">{{ $editData ? 'Perbarui informasi akun siswa yang dipilih.' : 'Isi informasi siswa untuk membuat akun baru.' }}</p>
                </div>
            </div>
            <div class="card-bd">
                <form method="POST" action="{{ route('admin.siswa') }}" class="form-row">
                    @csrf
                    <input type="hidden" name="action" value="{{ $editData ? 'edit' : 'add' }}">
                    @if ($editData)
                        <input type="hidden" name="nis" value="{{ $editData->NIS }}">
                    @endif
                    <div class="form-group">
                        <label for="nis">NIS</label>
                        <input id="nis" type="text" name="nis" required inputmode="numeric" pattern="[0-9]+"
                               class="form-control"
                               value="{{ old('nis', $editData->NIS ?? '') }}"
                               placeholder="Masukkan NIS" {{ $editData ? 'readonly' : '' }}>
                    </div>
                    <div class="form-group">
                        <label for="nama">Nama Lengkap</label>
                        <input id="nama" type="text" name="nama" required class="form-control"
                               value="{{ old('nama', $editData->Nama ?? '') }}"
                               placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label for="kelas">Kelas</label>
                        <input id="kelas" type="text" name="kelas" required class="form-control"
                               value="{{ old('kelas', $editData->Kelas ?? '') }}"
                               placeholder="Contoh: 10A, 11B, 12IPA1">
                    </div>
                    <div class="form-group">
                        <label for="telepon">Nomor Telepon</label>
                        <input id="telepon" type="text" name="telepon" required inputmode="numeric" pattern="[0-9]+"
                               class="form-control"
                               value="{{ old('telepon', $editData->Telepon ?? '') }}"
                               placeholder="Masukkan nomor telepon">
                    </div>
                    <div class="form-group">
                        <label for="tgl_lahir">Tanggal Lahir <span class="text-muted text-xs">(opsional)</span></label>
                        <input id="tgl_lahir" type="date" name="tgl_lahir" class="form-control"
                               value="{{ old('tgl_lahir', $editData->TglLahir ? \Carbon\Carbon::parse($editData->TglLahir)->format('Y-m-d') : '') }}">
                    </div>
                    <div class="form-group">
                        <label for="password">Password {{ $editData ? '<span class="text-muted text-xs">(opsional)</span>' : '' }}</label>
                        <input id="password" type="password" name="password" class="form-control"
                               {{ $editData ? '' : 'required' }}
                               minlength="6"
                               placeholder="{{ $editData ? 'Kosongkan jika tidak ingin mengubah password' : 'Minimal 6 karakter' }}">
                    </div>
                    <div class="form-group w-full">
                        <button type="submit" class="btn btn-pri btn-lg">
                            {{ $editData ? 'Simpan Perubahan' : 'Simpan Siswa' }}
                        </button>
                        @if ($editData)
                            <a href="{{ route('admin.siswa') }}" class="btn btn-gh btn-lg ml-3">Batal</a>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        <section class="card dashboard-table-card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Daftar Siswa</div>
                    <p class="text-sm text-muted">Data siswa yang terdaftar di sistem.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama</th>
                            <th>Kelas</th>
                            <th>Telepon</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($siswa->isEmpty())
                            <tr>
                                <td class="empty-table" colspan="5">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#127891;</span>
                                        <strong>Belum ada data siswa</strong>
                                        <small>Tambahkan siswa agar mereka dapat mengajukan pengaduan.</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($siswa as $row)
                                <tr>
                                    <td class="report-id">{{ $row->NIS }}</td>
                                    <td>{{ $row->Nama }}</td>
                                    <td>{{ $row->Kelas }}</td>
                                    <td>{{ $row->Telepon }}</td>
                                    <td>
                                        <a href="{{ route('admin.siswa', ['edit' => $row->NIS]) }}"
                                           class="btn btn-sm btn-out">Edit</a>
                                        <form method="POST" action="{{ route('admin.siswa') }}" class="inline"
                                              onsubmit="return confirm('Yakin ingin menghapus siswa ini?')">
                                            @csrf
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="nis" value="{{ $row->NIS }}">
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
