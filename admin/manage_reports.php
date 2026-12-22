<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$success = '';
$error = '';
if (!empty($_SESSION['report_submitted'])) {
    $success = 'Pengaduan berhasil dikirim.';
    unset($_SESSION['report_submitted']);
}

// Hapus laporan
if (isset($_POST['delete_report'])) {
    verify_csrf();
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        $error = "ID laporan tidak valid.";
    } else {
        // Ambil foto untuk dihapus
        $stmt = mysqli_prepare($conn, "SELECT Foto FROM inputaspirasi WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($row && !empty($row['Foto']) && file_exists($row['Foto'])) {
            @unlink($row['Foto']);
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM inputaspirasi WHERE IDPelaporan = ?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Laporan berhasil dihapus!";
            mysqli_stmt_close($stmt);
            header("Location: manage_reports.php?success=1");
            exit();
        } else {
            $error = "Gagal menghapus laporan: " . mysqli_error($conn);
        }
    }
}

$search_input = $_GET['search'] ?? '';
$search = is_string($search_input) ? trim($search_input) : '';
$status_filter = $_GET['status'] ?? '';
$valid_statuses = ['Menunggu', 'Proses', 'Selesai'];
if (!in_array($status_filter, $valid_statuses, true)) {
    $status_filter = '';
}

$query = "SELECT ia.*, s.Nama, s.Kelas, k.Ket_Kategori 
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pengaduan - Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="../assets/js/theme.js"></script>
    <link rel="stylesheet" href="../assets/css/app.css?v=20261222-petugas-mobile">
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
            <a class="profile-logout" href="../logout.php" aria-label="Keluar" title="Keluar">↪</a>
        </div>
    </aside>

    <main class="workspace-main">
        <header class="workspace-topbar">
            <div>
                <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Ruang Kerja</div>
                <h1>Kelola Pengaduan</h1>
            </div>
            <div class="topbar-actions"><a href="../index.php" class="btn btn-bright">🏠 Lihat Aplikasi</a></div>
        </header>

        <div class="workspace-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">RUANG KERJA</span>
                    <h2>Antrean Pengaduan</h2>
                    <p class="section-caption">Tinjau laporan sarana yang dikirim oleh siswa.</p>
                </div>
            </section>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="card dashboard-table-card" id="daftar-pengaduan">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Pengaduan</div>
                        <p class="text-sm text-muted">Buka detail untuk memperbarui status atau meninjau bukti.</p>
                    </div>
                </div>
                <?php if ($query_error): ?>
                    <div class="card-bd"><div class="alert alert-error"><?php echo htmlspecialchars($query_error, ENT_QUOTES, 'UTF-8'); ?></div></div>
                <?php endif; ?>
                <div class="card-bd petugas-filter-card">
                    <form method="GET" action="manage_reports.php#daftar-pengaduan" class="petugas-filter-form">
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
                            <a href="manage_reports.php#daftar-pengaduan" class="btn btn-gh">Reset</a>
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
                                        <a href="detail_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-out">Detail</a>
                                        <a href="../chat_laporan.php?id=<?php echo urlencode($row['IDPelaporan']); ?>" class="btn btn-sm btn-pri">Chat</a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Yakin ingin menghapus laporan ini?')">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="id" value="<?php echo htmlspecialchars($row['IDPelaporan'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="delete_report" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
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
