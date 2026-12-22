<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    header("Location: manage_reports.php");
    exit();
}

// Ambil detail laporan
$stmt = mysqli_prepare($conn, "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori
                               FROM inputaspirasi ia
                               LEFT JOIN siswa s ON ia.NIS = s.NIS
                               LEFT JOIN kategori k ON ia.IDK = k.IDK
                               WHERE ia.IDPelaporan = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$report = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$report) {
    header("Location: manage_reports.php");
    exit();
}

// Update status
$success = '';
$error = '';
if (isset($_POST['update_status'])) {
    verify_csrf();
    $status = trim($_POST['status'] ?? '');

    if (!in_array($status, ['Menunggu', 'Proses', 'Selesai'])) {
        $error = "Status tidak valid.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE inputaspirasi SET Status = ? WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Status laporan berhasil diperbarui!";
            // Refresh data
            $stmt2 = mysqli_prepare($conn, "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori
                                           FROM inputaspirasi ia
                                           LEFT JOIN siswa s ON ia.NIS = s.NIS
                                           LEFT JOIN kategori k ON ia.IDK = k.IDK
                                           WHERE ia.IDPelaporan = ?");
            mysqli_stmt_bind_param($stmt2, "i", $id);
            mysqli_stmt_execute($stmt2);
            $result2 = mysqli_stmt_get_result($stmt2);
            $report = mysqli_fetch_assoc($result2);
            mysqli_stmt_close($stmt2);
        } else {
            $error = "Gagal memperbarui status: " . mysqli_error($conn);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan #<?php echo $id; ?> - Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../assets/js/theme.js"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=20261222-print-cleanup">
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
            <a href="manage_reports.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">☷</span><span>Kelola Pengaduan</span></a>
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
            <a class="profile-logout" href="../logout.php" aria-label="Keluar" title="Keluar" onclick="return confirm('Yakin ingin keluar dari akun ini?');">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Pengaduan <span>/</span> Detail</div>
                <h1>Detail Laporan #<?php echo htmlspecialchars($id, ENT_QUOTES, 'UTF-8'); ?></h1>
            </div>
            <div class="topbar-actions">
                <a href="manage_reports.php" class="btn btn-gh">← Kembali ke Pengaduan</a>
                <a href="../chat_laporan.php?id=<?php echo urlencode((string)$id); ?>" class="btn btn-pri">Tanggapan</a>
                <button type="button" class="btn btn-gh" onclick="window.print()">🖨️ Cetak</button>
            </div>
        </header>

        <div class="workspace-content">
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Detail Pengaduan</div>
                        <p class="text-sm text-muted">Informasi laporan dan identitas siswa pelapor.</p>
                    </div>
                </div>
                <div class="card-bd">
                    <div class="form-row">
                        <div class="form-group">
                            <label>ID Pelaporan</label>
                            <p class="text-muted">#<?php echo htmlspecialchars($report['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group">
                            <label>NIS</label>
                            <p class="text-muted"><?php echo htmlspecialchars($report['NIS'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Nama Siswa</label>
                            <p class="text-muted"><?php echo htmlspecialchars($report['Nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Kelas</label>
                            <p class="text-muted"><?php echo htmlspecialchars($report['Kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Kategori</label>
                            <p class="text-muted"><?php echo htmlspecialchars($report['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Lokasi</label>
                            <p class="text-muted"><?php echo htmlspecialchars($report['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div class="form-group w-full">
                            <label>Keterangan / Deskripsi</label>
                            <p class="text-muted"><?php echo nl2br(htmlspecialchars($report['Ket'], ENT_QUOTES, 'UTF-8')); ?></p>
                        </div>
                        <div class="form-group">
                            <label>Status</label>
                            <span class="status-badge status-<?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="form-group">
                            <label>Tingkat Urgensi</label>
                            <span class="urgency-badge urgency-<?php echo strtolower(htmlspecialchars($report['Urgensi'] ?? 'Sedang', ENT_QUOTES, 'UTF-8')); ?>"><?php echo htmlspecialchars($report['Urgensi'] ?? 'Sedang', ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                        <div class="form-group">
                            <label>Foto Bukti</label>
                            <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                                <img src="<?php echo htmlspecialchars($report['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto bukti laporan" class="report-evidence js-image-zoom" role="button" tabindex="0">
                            <?php else: ?>
                                <span class="text-muted text-xs">Tidak ada foto</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </section>

            <section class="card mt-6 no-print">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Perbarui Status</div>
                        <p class="text-sm text-muted">Perubahan status langsung tercermin pada riwayat laporan siswa.</p>
                    </div>
                </div>
                <div class="card-bd">
                    <form method="POST" action="" class="form-row">
                        <?php csrf_field(); ?>
                        <div class="form-group">
                            <label for="status">Status Baru</label>
                            <select id="status" name="status" required class="form-control">
                                <option value="Menunggu" <?php echo $report['Status'] === 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                <option value="Proses" <?php echo $report['Status'] === 'Proses' ? 'selected' : ''; ?>>Proses</option>
                                <option value="Selesai" <?php echo $report['Status'] === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                            </select>
                        </div>
                        <div class="form-group w-full">
                            <button type="submit" name="update_status" class="btn btn-pri btn-lg">Simpan Status</button>
                        </div>
                    </form>
                </div>
            </section>
            <footer class="workspace-footer">© <?php echo date('Y'); ?> Sistem Pengaduan Sarana Sekolah · SMP/SMA Gibran</footer>
        </div>
    </main>
    <?php if (($_GET['print'] ?? '') === '1'): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    <?php endif; ?>
    <script src="../assets/js/image-zoom.js"></script>
</body>
</html>
