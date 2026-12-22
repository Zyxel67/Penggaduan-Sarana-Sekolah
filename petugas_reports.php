?<?php
include 'config.php';
include 'auth.php';

require_petugas();
sync_staff_feedback_reads($conn);

$success = '';
if (!empty($_SESSION['report_submitted'])) {
    $success = 'Pengaduan berhasil dikirim.';
    unset($_SESSION['report_submitted']);
}

$search_input = $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$valid_statuses = ['Menunggu', 'Proses', 'Selesai'];
$tab = $_GET['tab'] ?? 'all';
$valid_tabs = ['all', 'unread', 'menunggu', 'proses', 'selesai'];
if (!in_array($tab, $valid_tabs, true)) {
    $tab = 'all';
}
$status_filter = match ($tab) {
    'menunggu' => 'Menunggu',
    'proses' => 'Proses',
    'selesai' => 'Selesai',
    default => '',
};
if (isset($_GET['status']) && in_array($_GET['status'], $valid_statuses, true) && $tab === 'all') {
    $status_filter = $_GET['status'];
    $tab = match ($status_filter) {
        'Menunggu' => 'menunggu',
        'Proses' => 'proses',
        'Selesai' => 'selesai',
    };
} elseif (!in_array($status_filter, $valid_statuses, true)) {
    $status_filter = '';
}

$total_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Menunggu'"))['total'];
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Proses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Selesai'"))['total'];

$query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori,
                 feedback_status.LastStudentFeedbackID, feedback_status.LastStaffFeedbackID
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
          LEFT JOIN (
              SELECT IDPelaporan,
                     MAX(CASE WHEN IDA = 1 THEN IDFeedback ELSE 0 END) AS LastStudentFeedbackID,
                     MAX(CASE WHEN IDA = 0 THEN IDFeedback ELSE 0 END) AS LastStaffFeedbackID
              FROM aspirasi
              GROUP BY IDPelaporan
          ) feedback_status ON feedback_status.IDPelaporan = ia.IDPelaporan
          WHERE (? = '' OR CAST(ia.IDPelaporan AS CHAR) LIKE ? OR CAST(ia.NIS AS CHAR) LIKE ?
                 OR s.Nama LIKE ? OR s.Kelas LIKE ? OR k.Ket_Kategori LIKE ? OR ia.Lokasi LIKE ?)
            AND (? = '' OR ia.Status = ?)
          ORDER BY ia.IDPelaporan DESC";
$stmt = mysqli_prepare($conn, $query);
$result = false;
$query_error = '';
if ($stmt) {
    $search_like = '%' . $search . '%';
    mysqli_stmt_bind_param(
        $stmt,
        "sssssssss",
        $search,
        $search_like,
        $search_like,
        $search_like,
        $search_like,
        $search_like,
        $search_like,
        $status_filter,
        $status_filter
    );
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
    } else {
        $query_error = "Data pengaduan tidak dapat dimuat: " . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $query_error = "Data pengaduan tidak dapat dimuat: " . mysqli_error($conn);
}
$unread_count = 0;
$unread_result = mysqli_query($conn,
    "SELECT ia.IDPelaporan,
            ia.LastStaffReadFeedbackID,
            feedback_status.LastStudentFeedbackID,
            feedback_status.LastStaffFeedbackID
     FROM inputaspirasi ia
     LEFT JOIN (
         SELECT IDPelaporan,
                MAX(CASE WHEN IDA = 1 THEN IDFeedback ELSE 0 END) AS LastStudentFeedbackID,
                MAX(CASE WHEN IDA = 0 THEN IDFeedback ELSE 0 END) AS LastStaffFeedbackID
         FROM aspirasi
         GROUP BY IDPelaporan
     ) feedback_status ON feedback_status.IDPelaporan = ia.IDPelaporan");
if ($unread_result) {
    while ($unread_row = mysqli_fetch_assoc($unread_result)) {
        $last_student_feedback_id = (int)($unread_row['LastStudentFeedbackID'] ?? 0);
        $last_staff_feedback_id = (int)($unread_row['LastStaffFeedbackID'] ?? 0);
        $last_staff_read_feedback_id = (int)$unread_row['LastStaffReadFeedbackID'];
        if ($last_student_feedback_id > max($last_staff_read_feedback_id, $last_staff_feedback_id)) {
            $unread_count++;
        }
    }
}
$filtered_rows = [];
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        if ($tab === 'unread') {
            $last_student_feedback_id = (int)($row['LastStudentFeedbackID'] ?? 0);
            $last_staff_feedback_id = (int)($row['LastStaffFeedbackID'] ?? 0);
            $last_staff_read_feedback_id = (int)$row['LastStaffReadFeedbackID'];
            if ($last_student_feedback_id > max($last_staff_read_feedback_id, $last_staff_feedback_id)) {
                $filtered_rows[] = $row;
            }
        } else {
            $filtered_rows[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - Petugas Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-chat-unread">
</head>
<body class="workspace-layout admin-workspace">
    <aside class="workspace-sidebar">
        <a href="petugas_reports.php" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Panel Petugas</small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi petugas">
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="petugas_reports.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span><?php if ($unread_count > 0): ?><span class="nav-count nav-count-chat" title="Chat belum dibaca"><?php echo $unread_count; ?></span><?php endif; ?></a>
            <a href="admin/manage_siswa.php" class="workspace-link"><span class="workspace-link-icon">♙</span><span>Tambah Siswa</span></a>
            <div class="workspace-section-label">PINTASAN</div>
            <a href="index.php" class="workspace-link"><span class="workspace-link-icon">⌂</span><span>Lihat Aplikasi</span></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? 'P', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Petugas', ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($_SESSION['hak'] ?? 'Petugas', ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="logout.php" aria-label="Keluar" title="Keluar" onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Petugas <span>/</span> Pengaduan</div>
                <h1>Kelola Pengaduan</h1>
            </div>
        </header>

        <div class="workspace-content dashboard-content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <section class="dashboard-welcome">
                <div><span class="eyebrow muted-eyebrow">PANEL PETUGAS</span><h2>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Petugas', ENT_QUOTES, 'UTF-8'); ?> 👋</h2><p>Tinjau pengaduan masuk, berkomunikasi dengan pelapor, dan perbarui status penanganan.</p></div>
                <a href="#daftar-pengaduan" class="btn btn-pri">Buka antrean laporan <span aria-hidden="true">→</span></a>
            </section>

            <section class="stats-grid dashboard-stats" aria-label="Statistik pengaduan">
                <div class="stat-card"><div class="stat-ic pri">☷</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$total_laporan; ?></div><div class="stat-lbl">Total Pengaduan</div></div></div>
                <div class="stat-card"><div class="stat-ic wrn">◷</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$menunggu; ?></div><div class="stat-lbl">Menunggu Ditinjau</div></div></div>
                <div class="stat-card"><div class="stat-ic inf">↻</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$proses; ?></div><div class="stat-lbl">Sedang Diproses</div></div></div>
                <div class="stat-card"><div class="stat-ic suc">✓</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$selesai; ?></div><div class="stat-lbl">Selesai</div></div></div>
            </section>

            <section class="card dashboard-table-card" id="daftar-pengaduan">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Pengaduan</div>
                        <p class="text-sm text-muted">Buka detail untuk meninjau bukti dan memperbarui status, atau lanjutkan percakapan melalui chat.</p>
                    </div>
                    <a href="annual_summary.php" class="btn btn-sec">Cetak Summary</a>
                </div>
                <?php if ($query_error): ?>
                    <div class="card-bd"><div class="alert alert-error"><?php echo htmlspecialchars($query_error, ENT_QUOTES, 'UTF-8'); ?></div></div>
                <?php endif; ?>
                <div class="card-bd petugas-filter-card">
                    <form method="GET" action="petugas_reports.php#daftar-pengaduan" class="petugas-filter-form">
                        <input type="hidden" name="tab" value="<?php echo htmlspecialchars($tab, ENT_QUOTES, 'UTF-8'); ?>">
                        <div class="form-group">
                            <label for="search">Cari pengaduan</label>
                            <input id="search" name="search" type="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Nama, NIS, lokasi, kategori, atau ID">
                        </div>
                        <button type="submit" class="btn btn-pri">Cari</button>
                        <?php if ($search !== '' || $tab !== 'all'): ?>
                            <a href="petugas_reports.php#daftar-pengaduan" class="btn btn-gh">Reset</a>
                        <?php endif; ?>
                    </form>
                    <nav class="report-tabs" aria-label="Filter status pengaduan">
                        <a href="petugas_reports.php?tab=all<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'all' ? 'active' : ''; ?>">Semua</a>
                        <a href="petugas_reports.php?tab=unread<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'unread' ? 'active' : ''; ?>">Belum dibaca <span class="tab-count"><?php echo $unread_count; ?></span></a>
                        <a href="petugas_reports.php?tab=menunggu<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'menunggu' ? 'active' : ''; ?>">Menunggu</a>
                        <a href="petugas_reports.php?tab=proses<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'proses' ? 'active' : ''; ?>">Diproses</a>
                        <a href="petugas_reports.php?tab=selesai<?php echo $search !== '' ? '&amp;search=' . urlencode($search) : ''; ?>#daftar-pengaduan" class="<?php echo $tab === 'selesai' ? 'active' : ''; ?>">Selesai</a>
                    </nav>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>NIS</th>
                                <th>Nama Siswa</th>
                                <th>Kelas</th>
                                <th>Kategori</th>
                                <th>Lokasi</th>
                                <th>Urgensi</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (count($filtered_rows) === 0): ?>
                                <tr><td class="empty-table" colspan="9"><div class="empty-state"><span class="empty-state-icon" aria-hidden="true">&#128269;</span><strong><?php echo $search !== '' || $tab !== 'all' ? 'Tidak ada pengaduan yang cocok dengan filter' : 'Belum ada data pengaduan'; ?></strong><small><?php echo $search !== '' || $tab !== 'all' ? 'Coba ubah kata kunci pencarian atau pilih tab lain.' : 'Ajukan pengaduan akan tampil di sini begitu siswa mengirimkannya.'; ?></small></div></td></tr>
                            <?php else: ?>
                                <?php foreach ($filtered_rows as $row): ?>
                                <tr>
                                    <td class="report-id">#<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="urgency-badge urgency-<?php echo strtolower(htmlspecialchars($row['Urgensi'] ?? 'Sedang', ENT_QUOTES, 'UTF-8')); ?>"><?php echo htmlspecialchars($row['Urgensi'] ?? 'Sedang', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <a href="petugas_detail.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-out">Detail</a>
                                        <a href="chat_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-pri">Tanggapan</a>
                                        <a href="petugas_detail.php?id=<?php echo urlencode($row['IDPelaporan']); ?>&amp;print=1" class="btn btn-sm btn-gh">Cetak</a>
                                        <?php
                                        $last_student_feedback_id = (int)($row['LastStudentFeedbackID'] ?? 0);
                                        $last_staff_feedback_id = (int)($row['LastStaffFeedbackID'] ?? 0);
                                        ?>
                                        <?php if ($last_student_feedback_id > max((int)$row['LastStaffReadFeedbackID'], $last_staff_feedback_id)): ?>
                                            <span class="chat-needs-reply" title="Ada pesan siswa yang belum dibaca">Belum dibaca</span>
                                        <?php endif; ?>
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
</body>
</html>