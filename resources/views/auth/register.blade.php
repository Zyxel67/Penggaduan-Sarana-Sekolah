@extends('layouts.app')

@section('content')
<div class="login-page">
    <div class="login-card">
        <div class="login-header">
            <div class="login-brand">
                <span class="login-brand-icon" aria-hidden="true">PK</span>
                <div>
                    <strong>PeKa</strong>
                    <small>Pengaduan Kita</small>
                </div>
            </div>
            <h2>Daftar Akun Siswa</h2>
            <p>Isi data berikut untuk mendaftar ke sistem pengaduan</p>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ route('register') }}" autocomplete="off">
            @csrf
            <div class="form-group">
                <label for="nis">NIS (Nomor Induk Siswa)</label>
                <input id="nis" type="text" name="nis" required class="form-control"
                       placeholder="Masukkan NIS Anda" value="{{ old('nis') }}" pattern="[0-9]+" title="Hanya angka yang diperbolehkan" autofocus>
            </div>
            <div class="form-group">
                <label for="nama">Nama Lengkap</label>
                <input id="nama" type="text" name="nama" required class="form-control"
                       placeholder="Masukkan nama lengkap" value="{{ old('nama') }}">
            </div>
            <div class="form-group">
                <label for="kelas">Kelas</label>
                <input id="kelas" type="text" name="kelas" required class="form-control"
                       placeholder="Contoh: 10A, 11B, 12IPA1" value="{{ old('kelas') }}">
            </div>
            <div class="form-group">
                <label for="telepon">Nomor Telepon</label>
                <input id="telepon" type="text" name="telepon" required class="form-control"
                       placeholder="Contoh: 08xxxxxxxxxx" value="{{ old('telepon') }}" pattern="[0-9]+" title="Hanya angka yang diperbolehkan">
            </div>
            <div class="form-group">
                <label for="password">Password</label>
                <input id="password" type="password" name="password" required class="form-control"
                       placeholder="Minimal 6 karakter" minlength="6">
            </div>
            <div class="form-group">
                <label for="tgl_lahir">Tanggal Lahir (Opsional)</label>
                <input id="tgl_lahir" type="date" name="tgl_lahir" class="form-control" value="{{ old('tgl_lahir') }}">
            </div>
            <button type="submit" name="register" class="btn btn-pri btn-lg btn-block">Daftar</button>
        </form>

        <div class="login-footer">
            <p>Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a></p>
        </div>
    </div>
</div>
@endsection
