<?php
include '../config.php';
include '../auth.php';

require_admin();

$status_counts = [
    'Menunggu' => 0,
    'Proses' => 0,
    'Selesai' => 0,
    'Belum ditentukan' => 0,
];
$error = '';

$result = mysqli_query($conn, "SELECT Status, COUNT(*) AS Total FROM inputaspirasi GROUP BY Status");
if (!$result) {
    $error = 'Gagal mengambil ringkasan status: ' . mysqli_error($conn);
} else {
    while ($row = mysqli_fetch_assoc($result)) {
        $status = $row['Status'] === '' ? 'Belum ditentukan' : $row['Status'];
        if (array_key_exists($status, $status_counts)) {
            $status_counts[$status] = (int)$row['Total'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pengaduan - Admin Panel</title>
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
            <a href="dashboard.php" class="workspace-link"><span class="workspace-link-icon">▦</span><span>Dashboard</span></a>
            <a href="manage_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span></a>
            <div class="workspace-section-label">DATA SEKOLAH</div>
            <a href="manage_kategori.php" class="workspace-link"><span class="workspace-link-icon">◇</span><span>Kelola Kategori</span></a>
            <a href="manage_siswa.php" class="workspace-link"><span class="workspace-link-icon">♙</span><span>Kelola Siswa</span></a>
            <a href="manage_admin.php" class="workspace-link"><span class="workspace-link-icon">♧</span><span>Kelola Admin</span></a>
            <a href="manage_status.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">◷</span><span>Status Pengaduan</span></a>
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
                <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Laporan</div>
                <h1>Status Pengaduan</h1>
            </div>
            <div class="topbar-actions"><a href="../index.php" class="btn btn-bright">🏠 Lihat Aplikasi</a></div>
        </header>

        <div class="workspace-content dashboard-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">PEMANTAUAN</span>
                    <h2>Ringkasan Status</h2>
                    <p class="section-caption">Status mengikuti proses penanganan setiap laporan.</p>
                </div>
                <a href="manage_reports.php" class="btn btn-pri">Buka antrean laporan <span aria-hidden="true">→</span></a>
            </section>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php else: ?>
                <section class="stats-grid dashboard-stats" aria-label="Jumlah laporan berdasarkan status">
                    <div class="stat-card"><div class="stat-ic wrn">◷</div><div class="stat-ct"><div class="stat-val"><?php echo $status_counts['Menunggu']; ?></div><div class="stat-lbl">Menunggu Ditinjau</div></div></div>
                    <div class="stat-card"><div class="stat-ic inf">↻</div><div class="stat-ct"><div class="stat-val"><?php echo $status_counts['Proses']; ?></div><div class="stat-lbl">Sedang Diproses</div></div></div>
                    <div class="stat-card"><div class="stat-ic suc">✓</div><div class="stat-ct"><div class="stat-val"><?php echo $status_counts['Selesai']; ?></div><div class="stat-lbl">Selesai</div></div></div>
                    <div class="stat-card"><div class="stat-ic pri">?</div><div class="stat-ct"><div class="stat-val"><?php echo $status_counts['Belum ditentukan']; ?></div><div class="stat-lbl">Belum Ditentukan</div></div></div>
                </section>
                <section class="guidance-panel">
                    <div class="guidance-heading">
                        <span class="guidance-symbol">i</span>
                        <span><strong>Status laporan dikelola saat memproses pengaduan</strong><small>Pilih laporan untuk mengubah statusnya; status tidak ditambahkan sebagai data terpisah.</small></span>
                    </div>
                    <div class="guidance-items">
                        <span><b>MENUNGGU</b> Laporan baru menanti peninjauan.</span>
                        <span><b>PROSES</b> Laporan sedang ditangani.</span>
                        <span><b>SELESAI</b> Penanganan laporan telah selesai.</span>
                    </div>
                </section>
            <?php endif; ?>
            <footer class="workspace-footer">© <?php echo date('Y'); ?> Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        </div>
    </main>
</body>
</html>
