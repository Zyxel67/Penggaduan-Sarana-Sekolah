@extends('layouts.app')

@section('content')
<header class="app-header">
    <div class="cont">
        <div class="brand">
            <span>🏫</span>
            <div><div>Sistem Pengaduan Sarana Sekolah</div><small>SMP/SMA Gibran</small></div>
        </div>
        <div class="user-info">
            <span>Halo, {{ session('username') }}</span>
            <span class="user-badge">{{ session('hak') }}</span>
        </div>
    </div>
</header>

<main class="pmn flex-1">
    <div class="cont">
        <div class="flex flex-col gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-bold text-primary">Ajukan Pengaduan</h1>
                <p class="text-muted text-sm">Laporkan kerusakan atau masalah pada sarana dan prasarana sekolah Anda.</p>
            </div>
            <a href="{{ route('home') }}" class="btn btn-gh">← Kembali ke Beranda</a>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if (session('error'))
            <div class="alert alert-error">{{ session('error') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <div class="card">
            <div class="card-hdr"><div class="card-ttl">Formulir Pengaduan Sarana Sekolah</div></div>
            <div class="card-bd">
                <form method="POST" action="{{ route('reports.store') }}" enctype="multipart/form-data" class="form-row">
                    @csrf
                    <div class="form-group">
                        <label for="nis">NIS (Nomor Induk Siswa)</label>
                        <input id="nis" type="text" name="nis" required class="form-control"
                               placeholder="Masukkan NIS Anda"
                               value="{{ $isStudent ? old('nis', $studentNis) : (old('nis') ?? '') }}"
                               {{ $isStudent ? 'readonly' : '' }}>
                        @if ($isStudent)
                            <small class="text-muted">NIS diambil otomatis dari akun yang sedang masuk.</small>
                        @endif
                    </div>
                    <div class="form-group">
                        <label for="idk">Kategori Masalah</label>
                        <select id="idk" name="idk" required class="form-control">
                            <option value="">-- Pilih Kategori --</option>
                            @foreach ($kategori as $kat)
                                <option value="{{ $kat->IDK }}"
                                        {{ (old('idk') ?? '') == $kat->IDK ? 'selected' : '' }}>
                                    {{ $kat->Ket_Kategori }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="urgensi">Tingkat Urgensi</label>
                        <select id="urgensi" name="urgensi" required class="form-control">
                            @foreach (['Rendah', 'Sedang', 'Tinggi'] as $urgensiOption)
                                <option value="{{ $urgensiOption }}"
                                        {{ (old('urgensi') ?? 'Sedang') === $urgensiOption ? 'selected' : '' }}>
                                    {{ $urgensiOption }}
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">Pilih Tinggi untuk masalah yang berisiko atau mengganggu kegiatan belajar.</small>
                    </div>
                    <div class="form-group">
                        <label for="lokasi">Lokasi Kerusakan / Masalah</label>
                        <input id="lokasi" type="text" name="lokasi" required class="form-control"
                               placeholder="Contoh: Ruang Kelas 10A, Kantin, Toilet, dll"
                               value="{{ old('lokasi') }}">
                    </div>
                    <div class="form-group w-full">
                        <label for="ket">Keterangan / Deskripsi Masalah</label>
                        <textarea id="ket" name="ket" required class="form-control"
                                  placeholder="Jelaskan masalah yang Anda alami...">{{ old('ket') }}</textarea>
                    </div>
                    <div class="form-group">
                        <label for="foto">Foto Bukti (Opsional)</label>
                        <input id="foto" type="file" name="foto" accept="image/jpeg,image/png,image/gif" class="form-control">
                    </div>
                    <div class="form-group w-full">
                        <button type="submit" name="submit_laporan" class="btn btn-pri btn-lg">Ajukan Pengaduan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</main>
@endsection
