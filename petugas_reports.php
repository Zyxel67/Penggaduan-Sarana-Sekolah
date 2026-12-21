<?php
include 'config.php';
include 'auth.php';

require_petugas();

$success = '';
$error = '';

if (isset($_POST['update_status'])) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);
    $status = trim($_POST['status'] ?? '');

    if ($id <= 0 || $status === '') {
        $error = "Data status tidak valid.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE inputaspirasi SET Status = ? WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "si", $status, $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Status berhasil diperbarui!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal memperbarui status: " . mysqli_error($conn);
        }
    }
}

$query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori 
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
          ORDER BY ia.IDPelaporan DESC";
$result = mysqli_query($conn, $query);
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
    <link rel="stylesheet" href="assets/css/app.css?v=20261221-night-mode">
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
            <div class="topbar-actions"><a href="index.php" class="btn btn-bright">⌂ Lihat Aplikasi</a></div>
        </header>

        <div class="workspace-content">
        <?php if ($success): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
        <?php endif; ?>

        <section class="section-heading">
            <div>
                <span class="eyebrow muted-eyebrow">RUANG PETUGAS</span>
                <h2>Antrean Pengaduan</h2>
                <p class="section-caption">Tinjau detail laporan dan perbarui status penanganannya.</p>
            </div>
        </section>

        <section class="card dashboard-table-card">
            <div class="card-hdr">
                <div>
                    <div class="card-ttl">Semua Pengaduan</div>
                    <p class="text-sm text-muted">Pembaruan status langsung terlihat oleh siswa.</p>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table petugas-report-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>NIS</th>
                            <th>Nama Siswa</th>
                            <th>Kelas</th>
                            <th>Kategori</th>
                            <th>Lokasi</th>
                            <th>Keterangan</th>
                            <th>Status</th>
                            <th>Foto</th>
                            <th>Chat</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($result && mysqli_num_rows($result) === 0): ?>
                            <tr><td class="empty-table" colspan="10">Belum ada pengaduan yang masuk.</td></tr>
                        <?php elseif ($result): ?>
                            <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="report-id">#<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['NIS'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['Nama'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['Kelas'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['Ket_Kategori'] ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['Lokasi'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['Ket'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td>
                                    <form method="POST" action="" class="status-form">
                                        <?php csrf_field(); ?>
                                        <input type="hidden" name="id" value="<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <select name="status" class="form-control status-select" aria-label="Status laporan #<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <option value="Menunggu" <?php echo $row['Status'] === 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                            <option value="Proses" <?php echo $row['Status'] === 'Proses' ? 'selected' : ''; ?>>Proses</option>
                                            <option value="Selesai" <?php echo $row['Status'] === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
                                        </select>
                                        <button type="submit" name="update_status" class="btn btn-sm btn-pri">Update</button>
                                    </form>
                                </td>
                                <td>
                                    <?php if (!empty($row['Foto']) && file_exists($row['Foto'])): ?>
                                        <img src="<?php echo htmlspecialchars($row['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto bukti laporan" class="report-thumb">
                                    <?php else: ?>
                                        <span class="text-muted text-xs">Tidak ada foto</span>
                                    <?php endif; ?>
                                </td>
                                <td><a href="chat_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-out">Chat</a></td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td class="empty-table" colspan="10">Data pengaduan tidak dapat dimuat.</td></tr>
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