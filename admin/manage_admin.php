?<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$success = '';
$error = '';

// Tambah admin
if (isset($_POST['add_admin'])) {
    verify_csrf();
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $telp = trim($_POST['telp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $hak = trim($_POST['hak'] ?? '');

    if ($username === '' || $password === '' || $telp === '' || $email === '' || $hak === '') {
        $error = "Semua field wajib diisi.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($conn, "INSERT INTO admin (Username, Password, Telp, Email, Hak) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sssss", $username, $hash, $telp, $email, $hak);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Admin berhasil ditambahkan!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal menambahkan admin: " . mysqli_error($conn);
        }
    }
}

// Edit admin
if (isset($_POST['edit_admin'])) {
    verify_csrf();
    $ida = (int)($_POST['ida'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $telp = trim($_POST['telp'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $hak = trim($_POST['hak'] ?? '');

    if ($ida <= 0 || $username === '' || $telp === '' || $email === '' || $hak === '') {
        $error = "Data admin tidak valid.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($conn, "UPDATE admin SET Username = ?, Password = ?, Telp = ?, Email = ?, Hak = ? WHERE IDA = ?");
            mysqli_stmt_bind_param($stmt, "sssssi", $username, $hash, $telp, $email, $hak, $ida);
        } else {
            $stmt = mysqli_prepare($conn, "UPDATE admin SET Username = ?, Telp = ?, Email = ?, Hak = ? WHERE IDA = ?");
            mysqli_stmt_bind_param($stmt, "ssssi", $username, $telp, $email, $hak, $ida);
        }
        if (mysqli_stmt_execute($stmt)) {
            $success = "Admin berhasil diperbarui!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal memperbarui admin: " . mysqli_error($conn);
        }
    }
}

// Hapus admin
if (isset($_POST['delete_admin'])) {
    verify_csrf();
    $ida = (int)($_POST['ida'] ?? 0);

    // Jangan izinkan menghapus diri sendiri
    if ($ida == $_SESSION['user_id']) {
        $error = "Tidak dapat menghapus akun Anda sendiri!";
    } elseif ($ida <= 0) {
        $error = "ID admin tidak valid.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "DELETE FROM admin WHERE IDA = ?");
        mysqli_stmt_bind_param($stmt, "i", $ida);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Admin berhasil dihapus!";
            mysqli_stmt_close($stmt);
            header("Location: manage_admin.php?success=1");
            exit();
        } else {
            $error = "Gagal menghapus admin: " . mysqli_error($conn);
        }
    }
}

// Ambil semua admin
$query = "SELECT * FROM admin ORDER BY IDA ASC";
$result = mysqli_query($conn, $query);

// Data untuk edit (prepared statement)
$edit_data = null;
if (isset($_GET['edit'])) {
    $ida = (int)($_GET['edit'] ?? 0);
    if ($ida > 0) {
        $stmt = mysqli_prepare($conn, "SELECT * FROM admin WHERE IDA = ?");
        mysqli_stmt_bind_param($stmt, "i", $ida);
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
    <title>Kelola Admin - Admin Panel</title>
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
            <a href="manage_admin.php" class="workspace-link active" aria-current="page"><span class="workspace-link-icon">♧</span><span>Kelola Admin</span></a>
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
                <h1>Kelola Admin & Petugas</h1>
            </div>
        </header>

        <div class="workspace-content">
            <section class="section-heading">
                <div>
                    <span class="eyebrow muted-eyebrow">DATA SEKOLAH</span>
                    <h2>Manajemen Admin</h2>
                    <p class="section-caption">Kelola akun administrator dan petugas sekolah.</p>
                </div>
                <a href="#form-admin" class="btn btn-pri">＋ Tambah Admin</a>
            </section>

            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <section class="card mb-6" id="form-admin">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl"><?php echo $edit_data ? 'Edit Admin' : 'Tambah Admin'; ?></div>
                        <p class="text-sm text-muted"><?php echo $edit_data ? 'Perbarui informasi akun yang dipilih.' : 'Isi informasi untuk membuat akun admin atau petugas baru.'; ?></p>
                    </div>
                </div>
                <div class="card-bd">
                    <form method="POST" action="" class="form-row">
                        <?php csrf_field(); ?>
                        <?php if ($edit_data): ?>
                            <input type="hidden" name="ida" value="<?php echo $edit_data['IDA']; ?>">
                        <?php endif; ?>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input id="username" type="text" name="username" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Username'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan username">
                        </div>
                        <div class="form-group">
                            <label for="password">Password <?php echo $edit_data ? '<span class="text-muted text-xs">(opsional)</span>' : ''; ?></label>
                            <input id="password" type="password" name="password" class="form-control" <?php echo $edit_data ? '' : 'required'; ?> placeholder="<?php echo $edit_data ? 'Kosongkan jika tidak ingin mengubah password' : 'Masukkan password'; ?>">
                        </div>
                        <div class="form-group">
                            <label for="telp">Telepon</label>
                            <input id="telp" type="text" name="telp" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Telp'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan nomor telepon">
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input id="email" type="email" name="email" required class="form-control" value="<?php echo $edit_data ? htmlspecialchars($edit_data['Email'], ENT_QUOTES, 'UTF-8') : ''; ?>" placeholder="Masukkan email">
                        </div>
                        <div class="form-group">
                            <label for="hak">Hak Akses</label>
                            <select id="hak" name="hak" required class="form-control">
                                <option value="Admin" <?php echo ($edit_data && $edit_data['Hak'] == 'Admin') ? 'selected' : ''; ?>>Admin</option>
                                <option value="Petugas" <?php echo ($edit_data && $edit_data['Hak'] == 'Petugas') ? 'selected' : ''; ?>>Petugas</option>
                            </select>
                        </div>
                        <div class="form-group w-full">
                            <button type="submit" name="<?php echo $edit_data ? 'edit_admin' : 'add_admin'; ?>" class="btn btn-pri btn-lg">
                                <?php echo $edit_data ? 'Simpan Perubahan' : 'Simpan Admin'; ?>
                            </button>
                            <?php if ($edit_data): ?>
                                <a href="manage_admin.php" class="btn btn-gh btn-lg ml-3">Batal</a>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </section>

            <section class="card dashboard-table-card">
                <div class="card-hdr">
                    <div>
                        <div class="card-ttl">Daftar Admin & Petugas</div>
                        <p class="text-sm text-muted">Akun yang memiliki akses ke panel administrasi.</p>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Telepon</th>
                                <th>Email</th>
                                <th>Hak Akses</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (mysqli_num_rows($result) === 0): ?>
                                <tr><td class="empty-table" colspan="6"><div class="empty-state"><span class="empty-state-icon" aria-hidden="true">&#128737;</span><strong>Belum ada data admin atau petugas</strong><small>Tambahkan akun untuk mengelola pengaduan sekolah.</small></div></td></tr>
                            <?php else: ?>
                                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                                <tr>
                                    <td class="report-id"><?php echo htmlspecialchars($row['IDA'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Username'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Telp'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><?php echo htmlspecialchars($row['Email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                    <td><span class="badge bg-primary"><?php echo htmlspecialchars($row['Hak'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                                    <td>
                                        <a href="manage_admin.php?edit=<?php echo urlencode($row['IDA']); ?>" class="btn btn-sm btn-out">Edit</a>
                                        <?php if ($row['IDA'] != $_SESSION['user_id']): ?>
                                            <form method="POST" action="" class="inline" onsubmit="return confirm('Yakin ingin menghapus admin ini?')">
                                                <?php csrf_field(); ?>
                                                <input type="hidden" name="ida" value="<?php echo htmlspecialchars($row['IDA'], ENT_QUOTES, 'UTF-8'); ?>">
                                                <button type="submit" name="delete_admin" class="btn btn-sm btn-danger">Hapus</button>
                                            </form>
                                        <?php else: ?>
                                            <span class="text-muted text-xs">Akun Anda</span>
                                        <?php endif; ?>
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
