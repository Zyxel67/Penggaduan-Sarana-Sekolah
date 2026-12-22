<?php
include 'config.php';
include 'auth.php';

require_petugas();

$success = '';
if (!empty($_SESSION['report_submitted'])) {
    $success = 'Pengaduan berhasil dikirim.';
    unset($_SESSION['report_submitted']);
}

$search_input = $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$status_filter = $_GET['status'] ?? '';
$valid_statuses = ['Menunggu', 'Proses', 'Selesai'];
if (!in_array($status_filter, $valid_statuses, true)) {
    $status_filter = '';
}

$total_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Menunggu'"))['total'];
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Proses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM inputaspirasi WHERE Status = 'Selesai'"))['total'];

$query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori,
                 student_chat.LastStudentChatID, staff_chat.LastStaffChatID
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
          LEFT JOIN (
              SELECT IDPelaporan, MAX(IDChat) AS LastStudentChatID
              FROM chat_laporan
              WHERE PengirimRole = 'Siswa'
              GROUP BY IDPelaporan
          ) student_chat ON student_chat.IDPelaporan = ia.IDPelaporan
          LEFT JOIN (
              SELECT IDPelaporan, MAX(IDChat) AS LastStaffChatID
              FROM chat_laporan
              WHERE PengirimRole IN ('Admin', 'Petugas')
              GROUP BY IDPelaporan
          ) staff_chat ON staff_chat.IDPelaporan = ia.IDPelaporan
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
$seen_chats = isset($_SESSION['chat_last_seen']) && is_array($_SESSION['chat_last_seen'])
    ? $_SESSION['chat_last_seen']
    : [];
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
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-petugas-mobile">
</head>
<body class="workspace-layout admin-workspace">
    <aside class="workspace-sidebar">
        <a href="petugas_reports.php" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Panel Petugas</small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi petugas">
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="petugas_reports.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span></a>
            <div class="workspace-section-label">PINTASAN</div>
            <a href="index.php" class="workspace-link"><span class="workspace-link-icon">⌂</span><span>Lihat Aplikasi</span></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? 'P', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Petugas', ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($_SESSION['hak'] ?? 'Petugas', ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="logout.php" aria-label="Keluar" title="Keluar">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Petugas <span>/</span> Pengaduan</div>
                <h1>Kelola Pengaduan</h1>
            </div>
            <div class="topbar-actions"><span class="topbar-date"><span class="online-dot"></span> Sistem aktif</span><a href="index.php" class="btn btn-bright">⌂ Lihat Aplikasi</a></div>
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
                </div>
                <?php if ($query_error): ?>
                    <div class="card-bd"><div class="alert alert-error"><?php echo htmlspecialchars($query_error, ENT_QUOTES, 'UTF-8'); ?></div></div>
                <?php endif; ?>
                <div class="card-bd petugas-filter-card">
                    <form method="GET" action="petugas_reports.php#daftar-pengaduan" class="petugas-filter-form">
                        <div class="form-group">
                            <label for="search">Cari pengaduan</label>
                            <input id="search" name="search" type="search" class="form-control" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Nama, NIS, lokasi, kategori, atau ID">
                        </div>
                        <div class="form-group">
                            <label for="status">Status</label>
                            <select id="status" name="status" class="form-control">
                                <option value="">Semua status</option>
                                <?php foreach ($valid_statuses as $status_option): ?>
                                    <option value="<?php echo htmlspecialchars($status_option, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $status_filter === $status_option ? 'selected' : ''; ?>><?php echo htmlspecialchars($status_option, ENT_QUOTES, 'UTF-8'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-pri">Cari</button>
                        <?php if ($search !== '' || $status_filter !== ''): ?>
                            <a href="petugas_reports.php#daftar-pengaduan" class="btn btn-gh">Reset</a>
                        <?php endif; ?>
                    </form>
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
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result && mysqli_num_rows($result) === 0): ?>
                                <tr><td class="empty-table" colspan="8"><?php echo $search !== '' || $status_filter !== '' ? 'Tidak ada pengaduan yang cocok dengan filter.' : 'Belum ada data pengaduan.'; ?></td></tr>
                            <?php elseif ($result): ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="report-id">#<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <a href="petugas_detail.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-out">Detail</a>
                                        <a href="chat_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-pri">Chat</a>
                                        <?php
                                        $report_id = (int)$row['IDPelaporan'];
                                        $last_seen_chat_id = (int)($seen_chats[$report_id] ?? 0);
                                        $last_student_chat_id = (int)($row['LastStudentChatID'] ?? 0);
                                        $last_staff_chat_id = (int)($row['LastStaffChatID'] ?? 0);
                                        ?>
                                        <?php if ($last_student_chat_id > max($last_seen_chat_id, $last_staff_chat_id)): ?>
                                            <span class="chat-needs-reply" title="Ada pesan siswa yang belum dibaca">Belum dibaca</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td class="empty-table" colspan="8">Data pengaduan tidak dapat dimuat.</td></tr>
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