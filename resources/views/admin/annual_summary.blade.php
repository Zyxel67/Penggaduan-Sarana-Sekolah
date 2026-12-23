@extends('layouts.app')

@section('content')
<aside class="workspace-sidebar no-print">
    <a href="{{ route('admin.reports') }}" class="workspace-brand">
        <span class="workspace-logo" aria-hidden="true">PK</span>
        <span><strong>PeKa</strong><small>Pengaduan Kita</small></span>
    </a>
    <nav class="workspace-nav" aria-label="Navigasi staf">
        <div class="workspace-section-label">RUANG KERJA</div>
        <a href="{{ route('admin.reports') }}" class="workspace-link"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'clipboard-list'])</span><span>Kembali ke Pengaduan</span></a>
        <a href="{{ route('admin.annual_summary') }}" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">@include('components.nav-icon', ['name' => 'summary'])</span><span>Cetak Summary</span></a>
    </nav>
    <div class="workspace-profile">
        <span class="profile-avatar">{{ strtoupper(substr(session('username', 'S'), 0, 1)) }}</span>
        <span class="profile-copy"><strong>{{ session('username') }}</strong><small>{{ session('hak') }}</small></span>
        <form action="{{ route('logout') }}" method="POST" style="display: inline;">
            @csrf
            <button type="submit" class="profile-logout" aria-label="Keluar" title="Keluar"
                    onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</button>
        </form>
    </div>
</aside>

<main class="workspace-main">
    <header class="workspace-topbar no-print">
        <div>
            <div class="workspace-breadcrumb">Ruang Kerja <span>/</span> Cetak Summary</div>
            <h1>Summary Penyelesaian Bulanan</h1>
        </div>
    </header>

    <div class="workspace-content">
        <form method="GET" action="{{ route('admin.annual_summary') }}" class="summary-controls no-print">
            <div class="form-group">
                <label for="tahun">Tahun</label>
                <select class="form-control" id="tahun" name="tahun">
                    @php
                        $years = \App\Models\Inputaspirasi::selectRaw('DISTINCT YEAR(TanggalLaporan) as tahun')
                            ->whereNotNull('TanggalLaporan')
                            ->orderByDesc('tahun')
                            ->pluck('tahun')
                            ->toArray();
                        $currentYear = (int) date('Y');
                        if (!in_array($currentYear, $years)) {
                            $years[] = $currentYear;
                        }
                        rsort($years);
                        $selectedYear = (int) (request('tahun', $currentYear));
                        if (!in_array($selectedYear, $years)) {
                            $selectedYear = $currentYear;
                        }
                    @endphp
                    @foreach ($years as $yearOption)
                        <option value="{{ $yearOption }}" {{ $selectedYear === $yearOption ? 'selected' : '' }}>
                            {{ $yearOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-sec">Tampilkan</button>
            <button type="submit" name="print" value="1" class="btn btn-pri">Cetak Summary</button>
            <a href="{{ route('admin.reports') }}" class="btn btn-gh">Kembali</a>
        </form>

        @php
            $reportData = [
                'months' => [],
                'summary' => ['total' => 0, 'selesai' => 0, 'completion' => 0.0],
            ];
            $months = [
                'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
                'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
            ];
            $monthlyRows = [];
            for ($month = 1; $month <= 12; $month++) {
                $monthlyRows[$month] = [
                    'month_number' => $month,
                    'month_name' => $months[$month - 1],
                    'total' => 0,
                    'menunggu' => 0,
                    'proses' => 0,
                    'selesai' => 0,
                    'lainnya' => 0,
                    'completion' => 0.0,
                ];
            }

            $summaryRows = \App\Models\Inputaspirasi::selectRaw('
                COUNT(*) as total,
                COALESCE(SUM(Status = "Menunggu"), 0) as menunggu,
                COALESCE(SUM(Status = "Proses"), 0) as proses,
                COALESCE(SUM(Status = "Selesai"), 0) as selesai,
                COALESCE(SUM(Status = ""), 0) as lainnya
            ')
                ->where('TanggalLaporan', '>=', sprintf('%04d-01-01 00:00:00', $selectedYear))
                ->where('TanggalLaporan', '<', sprintf('%04d-01-01 00:00:00', $selectedYear + 1))
                ->first();

            $monthlyResult = \App\Models\Inputaspirasi::selectRaw('
                MONTH(TanggalLaporan) as month_number,
                COUNT(*) as total,
                COALESCE(SUM(Status = "Menunggu"), 0) as menunggu,
                COALESCE(SUM(Status = "Proses"), 0) as proses,
                COALESCE(SUM(Status = "Selesai"), 0) as selesai,
                COALESCE(SUM(Status = ""), 0) as lainnya
            ')
                ->where('TanggalLaporan', '>=', sprintf('%04d-01-01 00:00:00', $selectedYear))
                ->where('TanggalLaporan', '<', sprintf('%04d-01-01 00:00:00', $selectedYear + 1))
                ->groupBy('month_number')
                ->orderBy('month_number')
                ->get();

            foreach ($monthlyResult as $row) {
                $monthNumber = (int) $row->month_number;
                if (!isset($monthlyRows[$monthNumber])) {
                    continue;
                }
                $monthlyRows[$monthNumber]['total'] = (int) $row->total;
                $monthlyRows[$monthNumber]['menunggu'] = (int) $row->menunggu;
                $monthlyRows[$monthNumber]['proses'] = (int) $row->proses;
                $monthlyRows[$monthNumber]['selesai'] = (int) $row->selesai;
                $monthlyRows[$monthNumber]['lainnya'] = (int) $row->lainnya;
                $monthlyRows[$monthNumber]['completion'] = $monthlyRows[$monthNumber]['total'] > 0
                    ? ($monthlyRows[$monthNumber]['selesai'] / $monthlyRows[$monthNumber]['total']) * 100
                    : 0.0;
            }

            $summary = [
                'total' => (int) ($summaryRows->total ?? 0),
                'menunggu' => (int) ($summaryRows->menunggu ?? 0),
                'proses' => (int) ($summaryRows->proses ?? 0),
                'selesai' => (int) ($summaryRows->selesai ?? 0),
                'lainnya' => (int) ($summaryRows->lainnya ?? 0),
            ];
            $summary['completion'] = $summary['total'] > 0
                ? ($summary['selesai'] / $summary['total']) * 100
                : 0.0;

            $reportData = [
                'months' => array_values($monthlyRows),
                'summary' => $summary,
            ];

            $undatedCount = \App\Models\Inputaspirasi::whereNull('TanggalLaporan')->count();
            $printedDate = date('d F Y');
            $schoolName = 'SMKTIP Cimahi';
            $schoolCity = 'Cimahi';
            $schoolProvince = 'Jawa Barat';
            $roleLabel = session('hak', 'Petugas');
            $backHref = session('hak') === 'Admin' ? route('admin.reports') : route('petugas.reports');
            $isAdmin = session('hak') === 'Admin';
        @endphp

        <article class="summary-paper">
            <header class="summary-letterhead">
                <img src="{{ asset('logo.png') }}" alt="Logo {{ $schoolName }}">
                <div>
                    <h2>{{ $schoolName }}</h2>
                    <p>{{ $schoolCity }}, {{ $schoolProvince }}</p>
                </div>
            </header>

            <section class="summary-title">
                <h1>Summary Penyelesaian Pengaduan Sarana dan Prasarana</h1>
                <p>Periode 1 Januari – 31 Desember {{ $selectedYear }}</p>
                <p>Tanggal cetak: {{ $printedDate }}</p>
                <p>Dicetak oleh: {{ session('username') }} ({{ $roleLabel }})</p>
            </section>

            <section class="summary-section">
                <h2 class="summary-section-title">1. Pembuka</h2>
                <p class="summary-explanation">
                    Laporan ini menyajikan rekapitulasi pengaduan sarana dan prasarana yang tercatat selama periode 1 Januari sampai 31 Desember {{ $selectedYear }}. Data disusun berdasarkan bulan tanggal laporan masuk. Kolom status menunjukkan kondisi terakhir setiap pengaduan pada saat laporan dicetak, sehingga dapat digunakan untuk melihat jumlah laporan yang telah selesai maupun yang masih memerlukan tindak lanjut.
                </p>
            </section>

            <section class="summary-section">
                <h2 class="summary-section-title">2. Tabel Rekapitulasi Pengaduan Bulanan</h2>
                @if ($undatedCount > 0)
                    <p class="summary-undated-note">
                        {{ number_format($undatedCount, 0, ',', '.') }} pengaduan lama belum memiliki TanggalLaporan, sehingga tidak dapat dimasukkan ke periode bulanan.
                    </p>
                @endif

                <table class="summary-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Bulan</th>
                            <th>Laporan Masuk</th>
                            <th>Status Selesai</th>
                            <th>Belum Selesai</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($reportData['months'] as $index => $month)
                            @php
                                $unfinished = $month['total'] - $month['selesai'];
                            @endphp
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td class="month-name">{{ $month['month_name'] }}</td>
                                <td>{{ number_format($month['total'], 0, ',', '.') }}</td>
                                <td>{{ number_format($month['selesai'], 0, ',', '.') }}</td>
                                <td>{{ number_format($unfinished, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td colspan="2">Total Tahunan</td>
                            <td>{{ number_format($reportData['summary']['total'], 0, ',', '.') }}</td>
                            <td>{{ number_format($reportData['summary']['selesai'], 0, ',', '.') }}</td>
                            <td>{{ number_format($reportData['summary']['total'] - $reportData['summary']['selesai'], 0, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </section>

            <section class="summary-section">
                <h2 class="summary-section-title">3. Penutup</h2>
                <p class="summary-explanation">
                    Demikian ringkasan pengaduan ini disusun sebagai bahan pemantauan dan evaluasi pengelolaan sarana dan prasarana sekolah. Hasil rekapitulasi ini diharapkan dapat membantu pihak sekolah menentukan prioritas tindak lanjut serta merencanakan perbaikan layanan secara berkelanjutan.
                </p>
            </section>

            <section class="summary-signature">
                <div class="summary-signature-cell">
                    <p>{{ $schoolCity }}, {{ $printedDate }}</p>
                    <div class="summary-signature-space"></div>
                    <div class="summary-signature-line" aria-hidden="true"></div>
                </div>
            </section>
        </article>
    </div>
</main>
@endsection
