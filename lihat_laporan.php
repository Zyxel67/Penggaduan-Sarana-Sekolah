?<?php
include 'config.php';
include 'auth.php';
require_login();

$is_student = !empty($_SESSION['is_student']);
if (!$is_student) {
    unset($_SESSION['last_report_nis']);
    $destination = (($_SESSION['hak'] ?? '') === 'Admin') ? 'admin/manage_reports.php' : 'petugas_reports.php';
    header('Location: ' . $destination);
    exit();
}

$student_nis = (string)($_SESSION['user_id'] ?? '');
$submitted_success = !empty($_SESSION['report_submitted']);
$error = '';
$tab = $_GET['tab'] ?? 'all';
$valid_tabs = ['all', 'unread', 'menunggu', 'proses', 'selesai'];
if (!in_array($tab, $valid_tabs, true)) {
    $tab = 'all';
}
$search_input = $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$reports = [];
$filtered_reports = [];
unset($_SESSION['report_submitted']);

$seen_feedback = isset($_SESSION['aspirasi_last_seen']) && is_array($_SESSION['aspirasi_last_seen'])
    ? $_SESSION['aspirasi_last_seen']
    : [];
$stmt = mysqli_prepare($conn, "SELECT ia.*, k.Ket_Kategori,
                                      feedback_status.LastStaffFeedbackID
                               FROM inputaspirasi ia
                               LEFT JOIN kategori k ON ia.IDK = k.IDK
                               LEFT JOIN (
                                   SELECT IDPelaporan,
                                          MAX(CASE WHEN IDA = 0 THEN IDFeedback ELSE 0 END) AS LastStaffFeedbackID
                                   FROM aspirasi
                                   GROUP BY IDPelaporan
                               ) feedback_status ON feedback_status.IDPelaporan = ia.IDPelaporan
                               WHERE ia.NIS = ?
                               ORDER BY ia.IDPelaporan DESC");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $student_nis);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $report_id = (int)$row['IDPelaporan'];
            $last_seen_feedback_id = (int)($seen_feedback[$report_id] ?? 0);
            $last_staff_feedback_id = (int)($row['LastStaffFeedbackID'] ?? 0);
            $row['UnreadCount'] = $last_staff_feedback_id > $last_seen_feedback_id ? 1 : 0;
            $reports[] = $row;
            $status_key = [
                'Menunggu' => 'menunggu',
                'Proses' => 'proses',
                'Selesai' => 'selesai',
            ][$row['Status']] ?? '';
            $matches_search = $search === '' || stripos(
                implode(' ', [
                    $row['IDPelaporan'],
                    $row['Ket_Kategori'] ?? '',
                    $row['Lokasi'],
                    $row['Ket'],
                    $row['Urgensi'] ?? 'Sedang',
                    $row['Status'],
                ]),
                $search
            ) !== false;
            if ($matches_search && (
                $tab === 'all'
                || ($tab === 'unread' && (int)$row['UnreadCount'] > 0)
                || $tab === $status_key
            )) {
                $filtered_reports[] = $row;
            }
        }
    } else {
        $error = 'Gagal mengambil data pengaduan: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $error = 'Gagal menyiapkan data pengaduan: ' . mysqli_error($conn);
}
$report_counts = ['all' => count($reports), 'unread' => 0, 'menunggu' => 0, 'proses' => 0, 'selesai' => 0];
foreach ($reports as $report) {
    if ((int)$report['UnreadCount'] > 0) {
        $report_counts['unread']++;
    }
    $status_key = [
        'Menunggu' => 'menunggu',
        'Proses' => 'proses',
        'Selesai' => 'selesai',
    ][$report['Status']] ?? '';
    if ($status_key !== '') {
        $report_counts[$status_key]++;
    }
}
$unread_count = $report_counts['unread'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaduan Saya - Sistem Pengaduan Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-student-feedback">
</head>
<body class="workspace-layout student-workspace">
    <aside class="workspace-sidebar">
        <a href="index.php" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Sistem Pengaduan Sekolah</small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi siswa">
            <div class="workspace-section-label">MENU UTAMA</div>
            <a href="index.php" class="workspace-link"><span class="workspace-link-icon">⌂</span><span>Beranda</span></a>
            <a href="laporan.php" class="workspace-link"><span class="workspace-link-icon">＋</span><span>Ajukan Pengaduan</span></a>
            <a href="lihat_laporan.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">▤</span><span>Pengaduan Saya</span><?php if ($unread_count > 0): ?><span class="nav-count"><?php echo $unread_count; ?></span><?php endif; ?></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? 'S', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Siswa', ENT_QUOTES, 'UTF-8'); ?></strong><small>Siswa · NIS <?php echo htmlspecialchars($student_nis, ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="logout.php" aria-label="Keluar" title="Keluar" onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Siswa <span>/</span> Pengaduan</div>
                <h1>Pengaduan Saya</h1>
            </div>
        </header>

        <div class="workspace-content student-reports-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">RUANG SISWA</span>
                    <h2>Riwayat Pengaduan</h2>
                    <p class="section-caption">Lihat status, urgensi, dan tanggapan untuk laporan Anda.</p>
                </div>
                <a href="laporan.php" class="btn btn-pri">＋ Buat pengaduan</a>
            </section>

            <?php if ($submitted_success): ?>
                <div class="alert alert-success">Pengaduan berhasil dikirim dan sudah tercatat di bawah.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="card dashboard-table-card student-report-table-card" id="daftar-pengaduan">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Pengaduan</div>
                        <p class="text-sm text-muted">NIS <?php echo htmlspecialchars($student_nis, ENT_QUOTES, 'UTF-8'); ?> · <?php echo count($reports); ?> laporan</p>
                    </div>
                </div>
                <div class="card-bd petugas-filter-card">
                    <form method="GET" action="lihat_laporan.php#daftar-pengaduan" class="student-report-filter">
                        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="form-group">
                            <label for="search">Cari pengaduan</label>
                            <input id="search" name="search" type="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="ID, kategori, lokasi, urgensi">
                        </div>
                        <button type="submit" class="btn btn-pri">Cari</button>
                        <?php if ($search !== '' || $tab !== 'all'): ?>
                            <a href="lihat_laporan.php#daftar-pengaduan" class="btn btn-gh">Reset</a>
                        <?php endif; ?>
                    </form>
                    <nav class="report-tabs" aria-label="Filter pengaduan">
                        <a href="lihat_laporan.php?tab=all<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'all' ? 'active' : ''; ?>">Semua <span class="tab-count"><?php echo $report_counts['all']; ?></span></a>
                        <a href="lihat_laporan.php?tab=unread<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'unread' ? 'active' : ''; ?>">Belum dibaca <span class="tab-count"><?php echo $report_counts['unread']; ?></span></a>
                        <a href="lihat_laporan.php?tab=menunggu<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'menunggu' ? 'active' : ''; ?>">Menunggu <span class="tab-count"><?php echo $report_counts['menunggu']; ?></span></a>
                        <a href="lihat_laporan.php?tab=proses<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'proses' ? 'active' : ''; ?>">Diproses <span class="tab-count"><?php echo $report_counts['proses']; ?></span></a>
                        <a href="lihat_laporan.php?tab=selesai<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'selesai' ? 'active' : ''; ?>">Selesai <span class="tab-count"><?php echo $report_counts['selesai']; ?></span></a>
                    </nav>
                </div>
                <div class="table-wrap">
                    <table class="data-table student-report-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Keterangan</th>
                                <th>Urgensi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!$filtered_reports): ?>
                                <tr><td class="empty-table" colspan="7"><div class="empty-state"><span class="empty-state-icon" aria-hidden="true">&#128269;</span><strong><?php echo $search !== '' || $tab !== 'all' ? 'Tidak ada pengaduan yang cocok dengan filter' : 'Belum ada pengaduan'; ?></strong><small><?php echo $search !== '' || $tab !== 'all' ? 'Coba ubah kata kunci pencarian atau pilih tab lain.' : 'Klik tombol Buat Pengaduan untuk mengirim laporan pertama Anda.'; ?></small></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($filtered_reports as $report): ?>
                                    <?php $urgency = $report['Urgensi'] ?? 'Sedang'; ?>
                                    <tr>
                                        <td class="report-id">#<?php echo htmlspecialchars($report['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?><?php if ((int)$report['UnreadCount'] > 0): ?><small class="table-subtext">Tanggapan baru</small><?php endif; ?></td>
                                        <td><?php echo htmlspecialchars($report['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><?php echo htmlspecialchars($report['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td class="student-report-description"><?php echo htmlspecialchars($report['Ket'], ENT_QUOTES, 'UTF-8'); ?></td>
                                        <td><span class="urgency-badge urgency-<?php echo strtolower(htmlspecialchars($urgency, ENT_QUOTES, 'UTF-8')); ?>"><?php echo htmlspecialchars($urgency, ENT_QUOTES, 'UTF-8'); ?></span></td>
                                        <td><span class="status-badge status-<?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                        <td>
                                            <div class="student-report-actions">
                                                <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                                                    <img class="report-thumb js-image-zoom" src="<?php echo htmlspecialchars($report['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Perbesar foto bukti pengaduan #<?php echo htmlspecialchars($report['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?>" role="button" tabindex="0">
                                                <?php endif; ?>
                                                <a href="chat_laporan.php?id=<?php echo urlencode($report['IDPelaporan']); ?>" class="btn btn-sm btn-pri">Tanggapan</a>
                                                <a href="chat_laporan.php?id=<?php echo urlencode($report['IDPelaporan']); ?>&amp;print=1" class="btn btn-sm btn-gh">Cetak</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
            <footer class="workspace-footer">© <?php echo date('Y'); ?> Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        </div>
    </main>
    <script src="assets/js/image-zoom.js"></script>
</body>
</html>