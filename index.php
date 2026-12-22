<?php
include 'config.php';
include 'auth.php';
require_login();

$is_student = !empty($_SESSION['is_student']);
$is_admin = !$is_student && (($_SESSION['hak'] ?? '') === 'Admin');
$is_petugas = !$is_student && (($_SESSION['hak'] ?? '') === 'Petugas');
$username = $_SESSION['username'] ?? 'Pengguna';
$user_initial = strtoupper(substr($username, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Beranda - Sistem Pengaduan Sarana Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
</head>
<body class="workspace-layout">
    <aside class="workspace-sidebar">
        <a href="index.php" class="workspace-brand">
            <span class="workspace-logo">🏫</span>
            <span><strong>Ruang Sarana</strong><small>Sistem Pengaduan Sekolah</small></span>
        </a>
        <nav class="workspace-nav" aria-label="Navigasi utama">
            <div class="workspace-section-label">MENU UTAMA</div>
            <a href="index.php" class="workspace-link active"><span class="workspace-link-icon">⌂</span><span>Beranda</span></a>
            <a href="laporan.php" class="workspace-link"><span class="workspace-link-icon">＋</span><span>Ajukan Pengaduan</span></a>
            <?php if ($is_student): ?>
                <a href="lihat_laporan.php" class="workspace-link"><span class="workspace-link-icon">▤</span><span>Pengaduan Saya</span></a>
            <?php endif; ?>

            <?php if ($is_admin): ?>
                <div class="workspace-section-label">RUANG ADMIN</div>
                <a href="admin/dashboard.php" class="workspace-link"><span class="workspace-link-icon">▦</span><span>Dashboard Admin</span></a>
                <a href="admin/manage_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Laporan</span></a>
                <a href="admin/manage_siswa.php" class="workspace-link"><span class="workspace-link-icon">♙</span><span>Kelola Siswa</span></a>
            <?php elseif ($is_petugas): ?>
                <div class="workspace-section-label">RUANG PETUGAS</div>
                <a href="petugas_reports.php" class="workspace-link"><span class="workspace-link-icon">☷</span><span>Kelola Laporan</span></a>
            <?php endif; ?>
        </nav>
        <div class="workspace-profile">
            <span class="profile-avatar"><?php echo htmlspecialchars($user_initial, ENT_QUOTES, 'UTF-8'); ?></span>
            <span class="profile-copy"><strong><?php echo htmlspecialchars($username, ENT_QUOTES, 'UTF-8'); ?></strong><small><?php echo htmlspecialchars($_SESSION['hak'] ?? '', ENT_QUOTES, 'UTF-8'); ?></small></span>
            <a class="profile-logout" href="logout.php" aria-label="Keluar" title="Keluar">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Sarana <span>/</span> Beranda</div>
                <h1>Beranda</h1>
            </div>
            <div class="topbar-date"><span class="online-dot"></span> Sistem aktif <span class="date-divider">·</span> <?php echo date('d M Y'); ?></div>
        </header>

        <div class="workspace-content">
            <section class="welcome-panel">
                <div class="welcome-copy">
                    <span class="eyebrow"><span class="eyebrow-dot"></span> LAYANAN SARANA SEKOLAH</span>
                    <h2>Ada fasilitas sekolah yang perlu diperbaiki?</h2>
                    <p>Sampaikan laporan dengan jelas. Tim sekolah akan meninjau dan memperbarui statusnya agar kamu bisa memantau tindak lanjut.</p>
                    <div class="welcome-actions">
                        <a href="laporan.php" class="btn btn-pri btn-lg">＋ Buat pengaduan</a>
                        <?php if ($is_student): ?>
                            <a href="lihat_laporan.php" class="btn btn-bright btn-lg">Pengaduan saya <span aria-hidden="true">→</span></a>
                        <?php endif; ?>
                    <?php if ($is_admin): ?>
                        <a href="admin/dashboard.php" class="btn btn-bright btn-lg">⚙️ Panel Admin</a>
                    <?php elseif ($is_petugas): ?>
                        <a href="petugas_reports.php" class="btn btn-bright btn-lg">📋 Panel Petugas</a>
                    <?php endif; ?>
                    </div>
                </div>
                <div class="report-preview" aria-label="Pratinjau alur status laporan">
                    <div class="preview-head"><span class="preview-icon">☷</span><span><strong>Alur laporan</strong><small>Proses yang transparan</small></span><span class="preview-menu">•••</span></div>
                    <div class="preview-line"><span class="preview-step done">✓</span><span><strong>Dikirim</strong><small>Laporan diterima sistem</small></span><span class="step-time">01</span></div>
                    <div class="preview-line"><span class="preview-step current">2</span><span><strong>Ditinjau</strong><small>Admin memeriksa laporan</small></span><span class="step-tag">PROSES</span></div>
                    <div class="preview-line"><span class="preview-step">3</span><span><strong>Ditindaklanjuti</strong><small>Perbaikan oleh tim sekolah</small></span></div>
                    <div class="preview-note"><span>💡</span> Masuk dengan akun siswa untuk melihat laporanmu.</div>
                </div>
                <div class="welcome-orb orb-one"></div><div class="welcome-orb orb-two"></div>
            </section>

            <section class="workspace-section-block">
                <div class="section-heading"><div><span class="eyebrow muted-eyebrow">AKSES CEPAT</span><h2>Mulai dari sini</h2></div><span class="section-caption">Pilih aktivitas untuk melanjutkan</span></div>
                <div class="quick-grid">
                    <a href="laporan.php" class="quick-card">
                        <span class="quick-icon purple-icon">＋</span><span class="quick-copy"><strong>Buat pengaduan</strong><small>Laporkan fasilitas yang rusak atau bermasalah.</small></span><span class="quick-arrow">→</span>
                    </a>
                    <?php if ($is_student): ?>
                        <a href="lihat_laporan.php" class="quick-card">
                            <span class="quick-icon cyan-icon">⌕</span><span class="quick-copy"><strong>Pengaduan saya</strong><small>Lihat status laporan yang Anda kirim.</small></span><span class="quick-arrow">→</span>
                        </a>
                    <?php endif; ?>
                    <?php if ($is_admin): ?>
                    <a href="admin/dashboard.php" class="quick-card">
                        <span class="quick-icon amber-icon">▦</span><span class="quick-copy"><strong>Dashboard admin</strong><small>Tinjau laporan dan kelola data sekolah.</small></span><span class="quick-arrow">→</span>
                    </a>
                    <?php elseif ($is_petugas): ?>
                    <a href="petugas_reports.php" class="quick-card">
                        <span class="quick-icon amber-icon">☷</span><span class="quick-copy"><strong>Daftar laporan</strong><small>Tinjau laporan yang masuk dari siswa.</small></span><span class="quick-arrow">→</span>
                    </a>
                    <?php endif; ?>
                </div>
            </section>

            <section class="guidance-panel">
                <div class="guidance-heading"><span class="guidance-symbol">i</span><div><strong>Supaya laporan cepat ditindaklanjuti</strong><small>Berikan informasi yang mudah dipahami tim sekolah.</small></div></div>
                <div class="guidance-items"><span><b>01</b> Pilih kategori yang sesuai</span><span><b>02</b> Tulis lokasi dengan spesifik</span><span><b>03</b> Lampirkan foto jika tersedia</span></div>
            </section>
            <footer class="workspace-footer">© <?php echo date('Y'); ?> Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        </div>
    </main>
</body>
</html>