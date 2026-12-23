@extends('layouts.app')

@section('content')
@if (!$isPrint)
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
@endif

<main class="pmn flex-1 chat-main">
    <div class="cont chat-container">
        @if (!$isPrint)
        <div class="flex flex-col gap-4 mb-6 chat-page-heading">
            <div class="chat-title-copy">
                <span class="chat-eyebrow">RUANG PENGADUAN</span>
                <h1 class="text-2xl font-bold text-primary">Tanggapan Pengaduan #{{ $reportId }}</h1>
                <p class="text-muted text-sm">Tanggapan antara pelapor dan admin/petugas mengenai laporan ini.</p>
            </div>
            <a href="{{ $returnUrl }}" class="btn btn-gh chat-back-link"><span aria-hidden="true">←</span> Kembali</a>
        </div>
        @endif

        @if ($sentSuccess)
            <div class="alert alert-success">Tanggapan berhasil dikirim.</div>
        @endif

        @if ($error)
            <div class="alert alert-error">{{ $error }}</div>
        @endif

        @if ($report)
            <section class="card mb-6 chat-report-card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">{{ $report->siswa->Nama ?? 'Siswa' }} · NIS {{ $report->NIS }}</div>
                        <p class="text-sm text-muted">{{ $report->Lokasi }} · Status {{ $report->Status }} · Urgensi {{ $report->Urgensi ?? 'Sedang' }}</p>
                    </div>
                    <span class="status-badge status-{{ $report->Status }}">{{ $report->Status }}</span>
                </div>
                <div class="card-bd">
                    <p class="chat-report-description">{{ nl2br(e($report->Ket)) }}</p>
                    @if (!empty($report->Foto) && file_exists(storage_path('app/public/' . $report->Foto)))
                        <img src="{{ asset('storage/' . $report->Foto) }}" alt="Foto bukti laporan"
                             class="chat-report-photo js-image-zoom" role="button" tabindex="0">
                    @endif
                </div>
            </section>

            <section class="card chat-card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Tanggapan</div>
                        <p class="text-sm text-muted">Balasan dari admin atau petugas akan muncul di sini.</p>
                    </div>
                </div>
                <div class="card-bd">
                    @if ($needsStaffReply)
                        <div class="chat-needs-reply-note" role="status">Tanggapan terbaru dari siswa ini menunggu balasan petugas.</div>
                    @endif
                    <div class="chat-thread" aria-live="polite">
                        @if (empty($messages))
                            <div class="chat-empty">Belum ada tanggapan. Kirim tanggapan pertama di bawah.</div>
                        @else
                            @foreach ($messages as $chatMessage)
                                @php
                                    $isOwnMessage = (int) $chatMessage->IDA === (session('is_student') ? 1 : 0);
                                @endphp
                                <article class="chat-message {{ $isOwnMessage ? 'chat-message-own' : 'chat-message-other' }}">
                                    <div class="chat-message-meta">
                                        <strong>{{ $chatMessage->NamaPengirim }}</strong>
                                        <span>{{ $chatMessage->PengirimRole }}</span>
                                    </div>
                                    @if ($chatMessage->Pesan !== '')
                                        <p class="chat-message-text">{{ nl2br(e($chatMessage->Pesan)) }}</p>
                                    @endif
                                    @if (!empty($chatMessage->Foto))
                                        <img src="{{ route('chat.attachment', ['id' => $chatMessage->IDFeedback]) }}"
                                             alt="Gambar lampiran tanggapan"
                                             class="chat-message-image js-image-zoom"
                                             role="button" tabindex="0">
                                    @endif
                                </article>
                            @endforeach
                        @endif
                    </div>

                    @if (!$isPrint)
                    <form method="POST" action="{{ route('chat.report', ['id' => $reportId]) }}"
                          enctype="multipart/form-data" class="chat-compose">
                        @csrf
                        <label for="message">Tanggapan Anda (maksimal 50 karakter, opsional jika mengirim gambar)</label>
                        <textarea id="message" name="message" class="form-control" rows="3" maxlength="50"
                                  placeholder="Tulis tanggapan...">{{ old('message') }}</textarea>
                        <label for="image">Gambar (JPG, PNG, GIF, atau WebP; maksimal 5 MB)</label>
                        <input id="image" name="image" type="file"
                               accept="image/jpeg,image/png,image/gif,image/webp" class="form-control chat-image-input">
                        <div class="chat-compose-actions">
                            <span class="text-xs text-muted">Kirim teks, gambar, atau keduanya. Jangan sertakan kata sandi atau informasi rahasia.</span>
                            <button type="submit" name="send_message" class="btn btn-pri">Kirim Tanggapan</button>
                        </div>
                    </form>
                    @endif
                </div>
            </section>
        @endif
    </div>
</main>
@if (!$isPrint)
<script src="{{ asset('js/image-zoom.js') }}"></script>
@endif
@endsection
