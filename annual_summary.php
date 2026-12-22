<?php
include 'config.php';
include 'auth.php';
require_petugas();

require_once 'annual_report_data.php';
$school = require 'school_config.php';
$local_now = new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
$current_year = (int)$local_now->format('Y');
$page_error = '';

$years = [];
$year_result = mysqli_query(
    $conn,
    'SELECT DISTINCT YEAR(TanggalLaporan) AS tahun
     FROM inputaspirasi
     WHERE TanggalLaporan IS NOT NULL
     ORDER BY tahun DESC'
);
if ($year_result) {
    while ($row = mysqli_fetch_assoc($year_result)) {
        $years[] = (int)$row['tahun'];
    }
} else {
    error_log('Gagal mengambil daftar tahun ringkasan: ' . mysqli_error($conn));
    $page_error = 'Daftar tahun laporan tidak dapat dimuat.';
}
if (!in_array($current_year, $years, true)) {
    $years[] = $current_year;
}
rsort($years);

$year_input = $_GET['tahun'] ?? (string)$current_year;
$selected_year = is_string($year_input) && ctype_digit($year_input)
    ? (int)$year_input
    : $current_year;
if (!in_array($selected_year, $years, true)) {
    $selected_year = $current_year;
}

$report_data = annual_report_build_data($conn, $selected_year, 0, '', $query_error);
if ($report_data === false) {
    error_log('Gagal membuat ringkasan bulanan: ' . $query_error);
    $page_error = 'Ringkasan bulanan tidak dapat dimuat. Periksa konfigurasi database.';
    $report_data = [
        'months' => [],
        'summary' => ['total' => 0, 'selesai' => 0, 'completion' => 0.0],
    ];
}

$undated_count = 0;
$undated_result = mysqli_query($conn, 'SELECT COUNT(*) AS total FROM inputaspirasi WHERE TanggalLaporan IS NULL');
if ($undated_result) {
    $undated_count = (int)mysqli_fetch_assoc($undated_result)['total'];
} else {
    error_log('Gagal menghitung laporan tanpa tanggal: ' . mysqli_error($conn));
    $page_error = 'Status tanggal pengaduan lama tidak dapat diverifikasi.';
}

$print_requested = isset($_GET['print']) && $_GET['print'] === '1';
$is_admin = ($_SESSION['hak'] ?? '') === 'Admin';
$back_href = $is_admin ? 'admin/manage_reports.php' : 'petugas_reports.php';
$role_label = (string)($_SESSION['hak'] ?? 'Petugas');
$printed_date = annual_report_format_date($local_now->format('Y-m-d'));
$school_lines = [
    $school['address'] ?? '',
    trim(implode(', ', array_filter([$school['city'] ?? '', $school['province'] ?? '']))),
    !empty($school['phone']) ? 'Telepon: ' . $school['phone'] : '',
    !empty($school['email']) ? 'Email: ' . $school['email'] : '',
    !empty($school['website']) ? 'Website: ' . $school['website'] : '',
    !empty($school['npsn']) ? 'NPSN: ' . $school['npsn'] : '',
];
$school_lines = array_values(array_filter($school_lines, static function ($line) {
    return trim((string)$line) !== '';
}));
$logo_path = trim((string)($school['logo_path'] ?? ''));
$logo_file_path = $logo_path === ''
    ? ''
    : __DIR__ . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $logo_path);
$has_logo = $logo_path !== '' && is_file($logo_file_path);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Summary Bulanan - <?php echo htmlspecialchars((string)$school['name'], ENT_QUOTES, 'UTF-8'); ?></title>
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-monthly-summary">
    <style>
        .monthly-summary-page { display: block; min-height: 100vh; background: #f4f6fb; }
        .monthly-summary-page .workspace-main { margin-left: 258px; }
        .monthly-summary-page .workspace-content { max-width: 1100px; margin: 0 auto; }
        .summary-controls { display: flex; flex-wrap: wrap; align-items: end; gap: 12px; padding: 18px; margin-bottom: 18px; background: #fff; border: 1px solid #dce2ea; border-radius: 10px; }
        .summary-controls .form-group { min-width: 180px; margin: 0; }
        .summary-paper { margin: 0 auto 28px; padding: 26px 34px; background: #fff; color: #172033; border: 1px solid #dce2ea; box-shadow: 0 8px 30px rgb(15 23 42 / 8%); font-family: "Times New Roman", Times, serif; }
        .summary-letterhead { display: flex; align-items: center; justify-content: center; gap: 18px; padding-bottom: 12px; border-bottom: 3px double #111; text-align: center; }
        .summary-letterhead img { width: 76px; height: 76px; object-fit: contain; }
        .summary-letterhead h2 { margin: 0 0 4px; font-size: 24px; text-transform: uppercase; }
        .summary-letterhead p { margin: 2px 0; font-size: 14px; line-height: 1.35; }
        .summary-title { margin: 16px 0 12px; text-align: center; }
        .summary-title h1 { margin: 0 0 6px; font: 700 22px "Times New Roman", Times, serif; text-transform: uppercase; }
        .summary-title p { margin: 3px 0; font-size: 15px; }
        .summary-section { margin: 16px 0; }
        .summary-section-title { margin: 0 0 8px; color: #172033; font-size: 20px; line-height: 1.3; }
        .summary-explanation { margin: 0; font-size: 16px; line-height: 1.6; text-align: justify; }
        .summary-undated-note { margin: 10px 0; padding: 8px 10px; border: 1px solid #9a6b00; background: #fff8df; color: #533b00; font-size: 14px; }
        .summary-table { width: 100%; border-collapse: collapse; font: 14px "Times New Roman", Times, serif; }
        .summary-table th, .summary-table td { border: 1px solid #222; padding: 6px 5px; text-align: center; }
        .summary-table th, .summary-table tfoot tr { background: #eceff3; }
        .summary-table th { font-weight: 700; }
        .summary-table td.month-name { text-align: left; }
        .summary-table tfoot { font-weight: 700; }
        .summary-signature { display: flex; justify-content: flex-end; margin-top: 24px; page-break-inside: avoid; break-inside: avoid; }
        .summary-signature-cell { width: 42%; min-height: 70px; text-align: center; font-size: 14px; }
        .summary-signature-cell p { margin: 3px 0; }
        .summary-signature-space { height: 44px; }
        .summary-signature-line { display: inline-block; width: 170px; height: 1px; border-top: 1px solid #111; }
        @media (max-width: 900px) {
            .monthly-summary-page .workspace-main { margin-left: 0; }
        }
        @media print {
            @page { size: A4 portrait; margin: 0; }
            html, body { min-height: 0; background: #fff !important; color: #111 !important; }
            .monthly-summary-page .workspace-sidebar,
            .monthly-summary-page .workspace-topbar,
            .no-print { display: none !important; }
            .monthly-summary-page .workspace-main { margin: 0 !important; padding: 0 !important; }
            .monthly-summary-page .workspace-content { max-width: none; margin: 0; padding: 0; }
            .summary-paper { margin: 0; padding: 12mm; border: 0; box-shadow: none; }
            .summary-section { margin: 12px 0; }
            .summary-letterhead h2 { font-size: 22px; }
            .summary-letterhead p { font-size: 13px; }
            .summary-title h1 { font-size: 20px; }
            .summary-title p { font-size: 14px; }
            .summary-section-title { font-size: 18px; }
            .summary-explanation { font-size: 15px; line-height: 1.45; }
            .summary-table { font-size: 13px; }
            .summary-table th, .summary-table td { padding: 5px 4px; }
            .summary-undated-note, .summary-signature-cell { font-size: 13px; }
            .summary-undated-note { background: #fff !important; color: #111 !important; }
            .summary-letterhead, .summary-title, .summary-table tr, .summary-signature { break-inside: avoid; page-break-inside: avoid; }
            * { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        }
    </style>
</head>
<body class="workspace-layout admin-workspace monthly-summary-page">
    <aside class="workspace-sidebar no-print">
        <a href="<?php echo htmlspecialchars($back_href, ENT_QUOTES, 'UTF-8'); ?>" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Panel <?php echo $is_admin ? 'Administrasi' : 'Petugas'; ?></small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi staf">
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="<?php echo htmlspecialchars($back_href, ENT_QUOTES, 'UTF-8'); ?>" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kembali ke Pengaduan</span></a>
            <a href="annual_summary.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">▤</span><span>Cetak Summary</span></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr((string)($_SESSION['username'] ?? 'S'), 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($role_label, ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="logout.php" aria-label="Keluar" title="Keluar" onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</a>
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
            <form method="GET" action="annual_summary.php" class="summary-controls no-print">
                <div class="form-group">
                    <label for="tahun">Tahun</label>
                    <select class="form-control" id="tahun" name="tahun">
                        <?php foreach ($years as $year_option): ?>
                            <option value="<?php echo (int)$year_option; ?>" <?php echo $selected_year === (int)$year_option ? 'selected' : ''; ?>><?php echo (int)$year_option; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-sec">Tampilkan</button>
                <button type="submit" name="print" value="1" class="btn btn-pri">Cetak Summary</button>
                <a href="<?php echo htmlspecialchars($back_href, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-gh">Kembali</a>
            </form>

            <?php if ($page_error !== ''): ?>
                <div class="alert alert-error no-print"><?php echo htmlspecialchars($page_error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <article class="summary-paper">
                <header class="summary-letterhead">
                    <?php if ($has_logo): ?>
                        <img src="<?php echo htmlspecialchars($logo_path, ENT_QUOTES, 'UTF-8'); ?>" alt="Logo sekolah">
                    <?php endif; ?>
                    <div>
                        <?php if (!empty($school['foundation'])): ?>
                            <p><?php echo htmlspecialchars((string)$school['foundation'], ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endif; ?>
                        <h2><?php echo htmlspecialchars((string)$school['name'], ENT_QUOTES, 'UTF-8'); ?></h2>
                        <?php foreach ($school_lines as $school_line): ?>
                            <p><?php echo htmlspecialchars((string)$school_line, ENT_QUOTES, 'UTF-8'); ?></p>
                        <?php endforeach; ?>
                    </div>
                </header>

                <section class="summary-title">
                    <h1>Summary Penyelesaian Pengaduan Sarana dan Prasarana</h1>
                    <p>Periode 1 Januari – 31 Desember <?php echo (int)$selected_year; ?></p>
                    <p>Tanggal cetak: <?php echo htmlspecialchars($printed_date, ENT_QUOTES, 'UTF-8'); ?></p>
                    <p>Dicetak oleh: <?php echo htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES, 'UTF-8'); ?> (<?php echo htmlspecialchars($role_label, ENT_QUOTES, 'UTF-8'); ?>)</p>
                </section>

                <section class="summary-section">
                    <h2 class="summary-section-title">1. Pembuka</h2>
                    <p class="summary-explanation">
                        Laporan ini menyajikan rekapitulasi pengaduan sarana dan prasarana SMKTIP Cimahi yang tercatat selama periode 1 Januari sampai 31 Desember <?php echo (int)$selected_year; ?>. Data disusun berdasarkan bulan tanggal laporan masuk. Kolom status menunjukkan kondisi terakhir setiap pengaduan pada saat laporan dicetak, sehingga dapat digunakan untuk melihat jumlah laporan yang telah selesai maupun yang masih memerlukan tindak lanjut.
                    </p>
                </section>

                <section class="summary-section">
                    <h2 class="summary-section-title">2. Tabel Rekapitulasi Pengaduan Bulanan</h2>
                    <?php if ($undated_count > 0): ?>
                        <p class="summary-undated-note">
                            <?php echo number_format($undated_count, 0, ',', '.'); ?> pengaduan lama belum memiliki TanggalLaporan, sehingga tidak dapat dimasukkan ke periode bulanan.
                        </p>
                    <?php endif; ?>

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
                            <?php foreach ($report_data['months'] as $index => $month): ?>
                                <?php $unfinished = $month['total'] - $month['selesai']; ?>
                                <tr>
                                    <td><?php echo $index + 1; ?></td>
                                    <td class="month-name"><?php echo htmlspecialchars($month['month_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo number_format($month['total'], 0, ',', '.'); ?></td>
                                    <td><?php echo number_format($month['selesai'], 0, ',', '.'); ?></td>
                                    <td><?php echo number_format($unfinished, 0, ',', '.'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot>
                            <tr>
                                <td colspan="2">Total Tahunan</td>
                                <td><?php echo number_format($report_data['summary']['total'], 0, ',', '.'); ?></td>
                                <td><?php echo number_format($report_data['summary']['selesai'], 0, ',', '.'); ?></td>
                                <td><?php echo number_format($report_data['summary']['total'] - $report_data['summary']['selesai'], 0, ',', '.'); ?></td>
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
                        <p>Cimahi, <?php echo htmlspecialchars($printed_date, ENT_QUOTES, 'UTF-8'); ?></p>
                        <div class="summary-signature-space"></div>
                        <div class="summary-signature-line" aria-hidden="true"></div>
                    </div>
                </section>
            </article>
        </div>
    </main>
    <?php if ($print_requested && $page_error === ''): ?>
        <script>
            window.addEventListener('load', function () {
                window.print();
            });
        </script>
    <?php endif; ?>
</body>
</html>
