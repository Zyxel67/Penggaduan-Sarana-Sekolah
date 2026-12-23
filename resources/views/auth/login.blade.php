@extends('layouts.app')

@section('content')
<div class="login-page login-page--auth">
    <div class="login-shell">
        <aside class="login-aside">
            <a class="login-brand" href="{{ route('login') }}" aria-label="PeKa, Pengaduan Kita">
                <span class="login-brand-icon" aria-hidden="true">PK</span>
                <span>
                    <strong>PeKa</strong>
                    <small>Pengaduan Kita</small>
                </span>
            </a>
            <div class="login-aside-copy">
                <span class="login-aside-eyebrow">SARANA SEKOLAH, LEBIH TERJAGA</span>
                <h1>Suara kamu membantu sekolah jadi lebih baik.</h1>
                <p>Masuk untuk menyampaikan pengaduan dan mengikuti perkembangannya dengan mudah.</p>
            </div>
            <div class="login-aside-note">
                <span class="login-note-check" aria-hidden="true">✓</span>
                <span>Pengaduan dan tanggapan tersimpan dalam satu tempat.</span>
            </div>
            <span class="login-aside-footer">Sistem Pengaduan Sarana Sekolah</span>
        </aside>

        <section class="login-card" aria-labelledby="login-title">
            <div class="login-header">
                <span class="login-eyebrow">SELAMAT DATANG KEMBALI</span>
                <h2 id="login-title">Masuk ke akun</h2>
                <p>Gunakan username atau NIS untuk melanjutkan.</p>
            </div>

            @if (session('error'))
                <div class="alert alert-error" role="alert">{{ session('error') }}</div>
            @endif

            @if ($errors->any())
                <div class="alert alert-error" role="alert">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" autocomplete="on">
                @csrf
                <div class="form-group">
                    <label for="username">Username atau NIS</label>
                    <input id="username" type="text" name="username" required class="form-control"
                           placeholder="Contoh: 1001 atau admin" value="{{ old('username') }}"
                           autocomplete="username" autofocus>
                </div>
                <div class="form-group">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" required class="form-control"
                           placeholder="Masukkan password" autocomplete="current-password">
                </div>
                <button type="submit" name="login" class="btn btn-pri btn-lg btn-block login-submit">Masuk <span aria-hidden="true">→</span></button>
            </form>

            <div class="login-footer">
                <span class="login-security-icon" aria-hidden="true">✓</span>
                <p>Akun kamu aman. Jangan bagikan password kepada siapa pun.</p>
            </div>
        </section>
    </div>
</div>
@endsection
