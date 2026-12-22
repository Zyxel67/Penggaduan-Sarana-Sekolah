?<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$success = '';
$error = '';

// Tambah kategori
if (isset($_POST['add_kategori'])) {
    verify_csrf();
    $ket = trim($_POST['ket'] ?? '');

    if ($ket === '') {
        $error = "Kategori wajib diisi.";
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO kategori (Ket_Kategori) VALUES (?)");
        mysqli_stmt_bind_param($stmt, "s", $ket);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil ditambahkan!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal menambahkan kategori: " . mysqli_error($conn);
        }
    }
}

// Edit kategori
if (isset($_POST['edit_kategori'])) {
    verify_csrf();
    $idk = (int)($_POST['idk'] ?? 0);
    $ket = trim($_POST['ket'] ?? '');

    if ($idk <= 0 || $ket === '') {
        $error = "Data kategori tidak valid.";
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE kategori SET Ket_Kategori = ? WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "si", $ket, $idk);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil diperbarui!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal memperbarui kategori: " . mysqli_error($conn);
        }
    }
}

// Hapus kategori
if (isset($_POST['delete_kategori'])) {
    verify_csrf();
    $idk = (int)($_POST['idk'] ?? 0);

    if ($idk <= 0) {
        $error = "ID kategori tidak valid.";
    } else {
        $stmt = mysqli_prepare($conn, "DELETE FROM kategori WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "i", $idk);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Kategori berhasil dihapus!";
            mysqli_stmt_close($stmt);
            header("Location: manage_kategori.php?success=1");
            exit();
        } else {
            $error = "Gagal menghapus kategori: " . mysqli_error($conn);
        }
    }
}

// Ambil semua kategori
$query = "SELECT * FROM kategori ORDER BY IDK ASC";
$result = mysqli_query($conn, $query);

// Data untuk edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $idk = (int)($_GET['edit'] ?? 0);
    if ($idk > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM kategori WHERE IDK = ?");
        mysqli_stmt_bind_param($stmt, "i", $idk);
        mysqli_stmt_execute($stmt);
        $edit_result = mysqli_stmt_get_result($stmt);
        $edit_data = mysqli_fetch_assoc($edit_result);
        mysqli_stmt_close($stmt);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin Panel</title>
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
            <a href="manage_kategori.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">◇</span><span>Kelola Kategori</span></a>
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
                <div class="workspace-breadcrumb">Ruang Admin <span>/</span> Data Sekolah</div>
                <h1>Kelola Kategori</h1>
            </div>
        </header>

        <div class="workspace-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                    <h2>Kategori Pengaduan</h2>
                    <p class="section-caption">Atur jenis masalah yang dapat dipilih siswa saat mengirim laporan.</p>
                </div>
                <a href="#form-kategori" class="btn btn-pri">＋ Tambah Kategori</a>
            </section>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="card mb-6" id="form-kategori">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl"><?php echo $edit_data ? 'Edit Kategori' : 'Tambah Kategori'; ?></div>
                        <p class="text-sm text-muted"><?php echo $edit_data ? 'Perbarui nama kategori yang dipilih.' : 'Tambahkan kategori agar siswa dapat mengelompokkan laporan.'; ?></p>
                    </div>
                </div>
                <div class="card-bd">
                    <form method="POST" action="" class="form-row">
                        <?php csrf_field(); ?>
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="idk" value="<?php echo $edit_data['IDK']; ?>">
                        <?php endif; ?>
                        <div class="form-group w-full">
                            <label for="ket">Nama Kategori</label>
                            <input id="ket" type="text" name="ket" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Ket_Kategori'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Contoh: Kerusakan Kelas, Toilet, dll">
                        </div>
                        <div class="form-group w-full">
                            <button type="submit" name="<?php echo $edit_data ? 'edit_kategori' : 'add_kategori'; ?>" class="btn btn-pri btn-lg">
                                <?php echo $edit_data ? 'Simpan Perubahan' : 'Simpan Kategori'; ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="manage_kategori.php" class="btn btn-gh btn-lg ml-3">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card dashboard-table-card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Kategori</div>
                        <p class="text-sm text-muted">Kategori yang tersedia untuk pelaporan sarana.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nama Kategori</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) === 0): ?>
                                <tr><td class="empty-table" colspan="3"><div class="empty-state"><span class="empty-state-icon" aria-hidden="true">&#127991;</span><strong>Belum ada data kategori</strong><small>Tambahkan kategori agar laporan dapat dikelompokkan.</small></div></td></tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="report-id"><?php echo htmlspecialchars($row['IDK'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Ket_Kategori'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td>
                                        <a href="manage_kategori.php?edit=<?php echo urlencode($row['IDK']); ?>" class="btn btn-sm btn-out">Edit</a>
                                        <form method="POST" action="" class="inline" onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">
                                            <?php csrf_field(); ?>
                                            <input type="hidden" name="idk" value="<?php echo htmlspecialchars($row['IDK'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" name="delete_kategori" class="btn btn-sm btn-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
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
