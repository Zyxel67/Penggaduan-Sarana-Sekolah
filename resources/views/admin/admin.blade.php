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
        <a href="{{ route('admin.siswa') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'students'])</span><span>Kelola Siswa</span></a>
        <a href="{{ route('admin.admin') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'admin'])</span><span>Kelola Admin</span></a>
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
            <h1>Kelola Admin & Petugas</h1>
        </div>
    </header>

    <div class="workspace-content">
        <section class="section-heading">
            <div>
                <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                <h2>Manajemen Admin</h2>
                <p class="section-caption">Kelola akun administrator dan petugas sekolah.</p>
            </div>
            <a href="#form-admin" class="btn btn-pri">＋ Tambah Admin</a>
        </section>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        <section class="card mb-6" id="form-admin">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">{{ $editData ? 'Edit Admin' : 'Tambah Admin' }}</div>
                    <p class="text-sm text-muted">{{ $editData ? 'Perbarui informasi akun yang dipilih.' : 'Isi informasi untuk membuat akun admin atau petugas baru.' }}</p>
                </div>
            </div>
            <div class="card-bd">
                <form method="POST" action="{{ route('admin.admin') }}" class="form-row">
                    @csrf
                    <input type="hidden" name="action" value="{{ $editData ? 'edit' : 'add' }}">
                    @if ($editData)
                        <input type="hidden" name="ida" value="{{ $editData->IDA }}">
                    @endif
                    <div class="form-group">
                        <label for="username">Username</label>
                        <input id="username" type="text" name="username" required class="form-control"
                               value="{{ old('username', $editData->Username ?? '') }}"
                               placeholder="Masukkan username">
                    </div>
                    <div class="form-group">
                        <label for="password">Password {{ $editData ? '<span class="text-muted text-xs">(opsional)</span>' : '' }}</label>
                        <input id="password" type="password" name="password" class="form-control"
                               {{ $editData ? '' : 'required' }}
                               placeholder="{{ $editData ? 'Kosongkan jika tidak ingin mengubah password' : 'Masukkan password' }}">
                    </div>
                    <div class="form-group">
                        <label for="telp">Telepon</label>
                        <input id="telp" type="text" name="telp" required class="form-control"
                               value="{{ old('telp', $editData->Telp ?? '') }}"
                               placeholder="Masukkan nomor telepon">
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        <input id="email" type="email" name="email" required class="form-control"
                               value="{{ old('email', $editData->Email ?? '') }}"
                               placeholder="Masukkan email">
                    </div>
                    <div class="form-group">
                        <label for="hak">Hak Akses</label>
                        <select id="hak" name="hak" required class="form-control">
                            <option value="Admin" {{ (old('hak', $editData->Hak ?? '') === 'Admin') ? 'selected' : '' }}>Admin</option>
                            <option value="Petugas" {{ (old('hak', $editData->Hak ?? '') === 'Petugas') ? 'selected' : '' }}>Petugas</option>
                        </select>
                    </div>
                    <div class="form-group w-full">
                        <button type="submit" class="btn btn-pri btn-lg">
                            {{ $editData ? 'Simpan Perubahan' : 'Simpan Admin' }}
                        </button>
                        @if ($editData)
                            <a href="{{ route('admin.admin') }}" class="btn btn-gh btn-lg ml-3">Batal</a>
                        @endif
                    </div>
                </form>
            </div>
        </section>

        <section class="card dashboard-table-card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Daftar Admin & Petugas</div>
                    <p class="text-sm text-muted">Akun yang memiliki akses ke panel administrasi.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Username</th>
                            <th>Telepon</th>
                            <th>Email</th>
                            <th>Hak Akses</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($admins->isEmpty())
                            <tr>
                                <td class="empty-table" colspan="6">
                                    <div class="empty-state">
                                        <span class="empty-state-icon" aria-hidden="true">&#128737;</span>
                                        <strong>Belum ada data admin atau petugas</strong>
                                        <small>Tambahkan akun untuk mengelola pengaduan sekolah.</small>
                                    </div>
                                </td>
                            </tr>
                        @else
                            @foreach ($admins as $row)
                                <tr>
                                    <td class="report-id">{{ $row->IDA }}</td>
                                    <td>{{ $row->Username }}</td>
                                    <td>{{ $row->Telp }}</td>
                                    <td>{{ $row->Email }}</td>
                                    <td><span class="badge bg-primary">{{ $row->Hak }}</span></td>
                                    <td>
                                        <a href="{{ route('admin.admin', ['edit' => $row->IDA]) }}"
                                           class="btn btn-sm btn-out">Edit</a>
                                        @if ($row->IDA != session('user_id'))
                                            <form method="POST" action="{{ route('admin.admin') }}" class="inline"
                                                  onsubmit="return confirm('Yakin ingin menghapus admin ini?')">
                                                @csrf
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="ida" value="{{ $row->IDA }}">
                                                <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        @else
                                            <span class="text-muted text-xs">Akun Anda</span>
                                        @endif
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
