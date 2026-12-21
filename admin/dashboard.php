<?php
include '../config.php';
include '../auth.php';
require_admin();

$total_laporan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi"))['total'];
$menunggu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Menunggu'"))['total'];
$proses = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Proses'"))['total'];
$selesai = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM inputaspirasi WHERE Status = 'Selesai'"))['total'];

$recent_query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori
                 FROM inputaspirasi ia
                 LEFT JOIN siswa s ON ia.NIS = s.NIS
                 LEFT JOIN kategori k ON ia.IDK = k.IDK
                 ORDER BY ia.IDPelaporan DESC
                 LIMIT 10";
$recent_result = mysqli_query($conn, $recent_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Pengaduan Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../assets/js/theme.js"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=20261221-night-mode">
</head>
<body class="workspace-layout admin-workspace">
    <aside class="workspace-sidebar">
        <a href="dashboard.php" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Panel Administrasi</small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi admin">
            <div class="workspace-section-label">RUANG KERJA</div>
            <a href="dashboard.php" class="workspace-link active"><span class="workspace-link-icon">▦</span><span>Dashboard</span></a>
            <a href="manage_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span><span class="nav-count"><?php echo (int)$menunggu; ?></span></a>
            <div class="workspace-section-label">DATA SEKOLAH</div>
            <a href="manage_kategori.php" class="workspace-link"><span class="workspace-link-icon">◇</span><span>Kelola Kategori</span></a>
            <a href="manage_siswa.php" class="workspace-link"><span class="workspace-link-icon">♙</span><span>Kelola Siswa</span></a>
            <a href="manage_admin.php" class="workspace-link"><span class="workspace-link-icon">♧</span><span>Kelola Admin</span></a>
            <a href="manage_status.php" class="workspace-link"><span class="workspace-link-icon">◷</span><span>Status Pengaduan</span></a>
            <div class="workspace-section-label">PINTASAN</div>
            <a href="../index.php" class="workspace-link"><span class="workspace-link-icon">⌂</span><span>Lihat Aplikasi</span></a>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars(strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)), ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($_SESSION['username'] ?? 'Admin', ENT_QUOTES, 'UTF-8'); ?></strong><small>Administrator</small></span>
            <a class="profile-logout" href="../logout.php" aria-label="Keluar" title="Keluar">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Dashboard</div>
                <h1>Ringkasan Pengaduan</h1>
            </div>
            <div class="topbar-actions"><span class="topbar-date"><span class="online-dot"></span> Sistem aktif</span><a href="../index.php" class="btn btn-bright">🏠 Lihat Aplikasi</a></div>
        </header>

        <div class="workspace-content dashboard-content">
            <section class="dashboard-welcome">
                <div><span class="eyebrow muted-eyebrow">PANEL ADMINISTRASI</span><h2>Halo, <?php echo htmlspecialchars($_SESSION['username'], ENT_QUOTES, 'UTF-8'); ?> 👋</h2><p>Berikut ringkasan laporan sarana sekolah terbaru.</p></div>
                <a href="manage_reports.php" class="btn btn-pri">Buka antrean laporan <span aria-hidden="true">→</span></a>
            </section>

            <section class="stats-grid dashboard-stats" aria-label="Statistik pengaduan">
                <div class="stat-card"><div class="stat-ic pri">☷</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$total_laporan; ?></div><div class="stat-lbl">Total Pengaduan</div></div></div>
                <div class="stat-card"><div class="stat-ic wrn">◷</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$menunggu; ?></div><div class="stat-lbl">Menunggu Ditinjau</div></div></div>
                <div class="stat-card"><div class="stat-ic inf">↻</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$proses; ?></div><div class="stat-lbl">Sedang Diproses</div></div></div>
                <div class="stat-card"><div class="stat-ic suc">✓</div><div class="stat-ct"><div class="stat-val"><?php echo (int)$selesai; ?></div><div class="stat-lbl">Selesai</div></div></div>
            </section>

            <section class="card dashboard-table-card">
                <div class="card-hdr"><div><div class="card-ttl">Laporan terbaru</div><p class="text-sm text-muted">10 pengaduan terakhir yang diterima sistem</p></div><a href="manage_reports.php" class="btn btn-sec btn-sm">Lihat semua <span aria-hidden="true">→</span></a></div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead><tr><th>ID</th><th>Siswa</th><th>Kelas</th><th>Kategori</th><th>Lokasi</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if ($recent_result && mysqli_num_rows($recent_result) === 0): ?>
                                <tr><td class="empty-table" colspan="7">Belum ada pengaduan yang masuk.</td></tr>
                            <?php elseif ($recent_result): ?>
                                <?php while ($row = mysqli_fetch_assoc($recent_result)): ?>
                                <tr>
                                    <td class="report-id">#<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><strong><?php echo htmlspecialchars($row['Nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></strong><small class="table-subtext">NIS <?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?></small></td>
                                    <td><?php echo htmlspecialchars($row['Kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($row['Status'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td><a href="detail_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-out">Detail</a></td>
                                </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td class="empty-table" colspan="7">Data laporan tidak dapat dimuat.</td></tr>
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