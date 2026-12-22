<?php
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
$reports = [];
unset($_SESSION['report_submitted']);

$stmt = mysqli_prepare($conn, "SELECT ia.*, k.Ket_Kategori FROM inputaspirasi ia LEFT JOIN kategori k ON ia.IDK = k.IDK WHERE ia.NIS = ? ORDER BY ia.IDPelaporan DESC");
if ($stmt) {
    mysqli_stmt_bind_param($stmt, 's', $student_nis);
    if (mysqli_stmt_execute($stmt)) {
        $result = mysqli_stmt_get_result($stmt);
        while ($row = mysqli_fetch_assoc($result)) {
            $reports[] = $row;
        }
    } else {
        $error = 'Gagal mengambil data pengaduan: ' . mysqli_stmt_error($stmt);
    }
    mysqli_stmt_close($stmt);
} else {
    $error = 'Gagal menyiapkan data pengaduan: ' . mysqli_error($conn);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaduan Saya - Sistem Pengaduan Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
</head>
<body class="pg">
    <header class="app-header">
        <div class="cont">
            <div class="brand">
                <span>🏫</span>
                <div><div>Sistem Pengaduan Sarana Sekolah</div><small>SMP/SMA Gibran</small></div>
            </div>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-badge"><?php echo htmlspecialchars($_SESSION['hak'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <a href="logout.php" class="btn btn-gh btn-sm">🚪 Keluar</a>
            </div>
        </div>
    </header>

    <main class="pmn flex-1">
        <div class="cont">
            <div class="flex flex-col gap-4 mb-6">
                <div>
                    <h1 class="text-2xl font-bold text-primary">Pengaduan Saya</h1>
                    <p class="text-muted text-sm">Daftar laporan yang Anda kirim akan tampil di sini secara otomatis.</p>
                </div>
                <a href="index.php" class="btn btn-gh">← Kembali ke Beranda</a>
            </div>

            <?php if ($submitted_success): ?>
                <div class="alert alert-success">Pengaduan berhasil dikirim. Laporan terbaru sudah tampil di bawah.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <div class="card mb-6">
                <div class="card-bd flex items-center justify-between gap-4">
                    <div><strong>Menampilkan laporan untuk akun Anda</strong><p class="text-muted text-sm mt-4">NIS: <?php echo htmlspecialchars($student_nis, ENT_QUOTES, 'UTF-8'); ?></p></div>
                    <a href="laporan.php" class="btn btn-pri">＋ Buat pengaduan baru</a>
                </div>
            </div>

            <?php if (!empty($reports)): ?>
                <div class="mb-4">
                    <h2 class="text-lg font-semibold text-primary mb-4">Riwayat Pengaduan</h2>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead><tr><th>ID Pelaporan</th><th>Kategori</th><th>Lokasi</th><th>Keterangan</th><th>Status</th><th>Foto / Chat</th></tr></thead>
                            <tbody>
                                <?php foreach ($reports as $report): ?>
                                <tr>
                                    <td>#<?php echo htmlspecialchars($report['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($report['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($report['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($report['Ket'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="status-badge status-<?php echo htmlspecialchars($report['Status'] ?? '', ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($report['Status'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <div class="report-photo-actions">
                                        <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                                            <img src="<?php echo htmlspecialchars($report['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto bukti laporan">
                                        <?php else: ?>
                                            <span class="text-muted text-xs">Tidak ada foto</span>
                                        <?php endif; ?>
                                            <a href="chat_laporan.php?id=<?php echo urlencode($report['IDPelaporan']); ?>" class="btn btn-sm btn-out">Chat</a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php else: ?>
                <div class="card"><div class="card-bd text-center py-8"><p class="text-muted">Belum ada pengaduan. Laporan yang Anda kirim akan muncul di halaman ini.</p></div></div>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>