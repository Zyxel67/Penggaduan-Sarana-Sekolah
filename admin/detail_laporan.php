<?php
include '../config.php';
include '../auth.php';

// Seluruh aplikasi wajib login
require_admin();

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id == 0) {
    header("Location: manage_reports.php");
    exit();
}

$success = '';
$error = '';

// Ambil detail laporan
$query = "SELECT ia.*, s.Nama, s.Kelas, s.Telepon, k.Ket_Kategori 
          FROM inputaspirasi ia 
          LEFT JOIN siswa s ON ia.NIS = s.NIS 
          LEFT JOIN kategori k ON ia.IDK = k.IDK 
          WHERE ia.IDPelaporan = '$id'";
$result = mysqli_query($conn, $query);
$report = mysqli_fetch_assoc($result);

if (!$report) {
    header("Location: manage_reports.php");
    exit();
}

// Tambah feedback/aspirasi
if (isset($_POST['add_feedback'])) {
    verify_csrf();
    $feedback = trim($_POST['feedback'] ?? '');

    if ($feedback === '') {
        $error = "Feedback wajib diisi.";
    } else {
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "INSERT INTO aspirasi (IDPelaporan, IDA, Feedback) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "iis", $id, $_SESSION['user_id'], $feedback);
        if (mysqli_stmt_execute($stmt)) {
            $success = "Feedback berhasil ditambahkan!";
            mysqli_stmt_close($stmt);
        } else {
            $error = "Gagal menambahkan feedback: " . mysqli_error($conn);
        }
    }
}

// Ambil feedback
$feedback_query = "SELECT a.*, admin.Username 
                   FROM aspirasi a 
                   LEFT JOIN admin ON a.IDA = admin.IDA 
                   WHERE a.IDPelaporan = '$id' 
                   ORDER BY a.IDFeedback DESC";
$feedback_result = mysqli_query($conn, $feedback_query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Laporan - Admin Panel</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/app.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #f4f6f9; }
        .sidebar { background: #2c3e50; color: white; height: 100vh; position: fixed; width: 250px; padding: 20px; }
        .sidebar h2 { font-size: 1.5rem; margin-bottom: 30px; text-align: center; }
        .sidebar ul { list-style: none; }
        .sidebar ul li { margin-bottom: 15px; }
        .sidebar ul li a { color: #bdc3c7; text-decoration: none; padding: 10px; display: block; border-radius: 8px; transition: all 0.3s; }
        .sidebar ul li a:hover, .sidebar ul li a.active { background: #34495e; color: white; }
        .main-content { margin-left: 250px; padding: 30px; }
        header { background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center; }
        header h1 { color: #333; font-size: 1.5rem; }
        .user-info { color: #666; font-size: 0.9rem; }
        .success-msg { background: #e6ffe6; color: #006600; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #00cc00; }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #cc0000; }
        .detail-card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 30px; margin-bottom: 30px; }
        .detail-card h2 { color: #333; margin-bottom: 20px; font-size: 1.5rem; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .detail-row { margin-bottom: 15px; display: flex; }
        .detail-label { font-weight: 600; color: #555; width: 150px; }
        .detail-value { color: #333; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-Menunggu { background: #fff3cd; color: #856404; }
        .status-Proses { background: #cce5ff; color: #004085; }
        .status-Selesai { background: #d4edda; color: #155724; }
        .foto-img { max-width: 200px; max-height: 200px; border-radius: 8px; margin-top: 10px; }
        .feedback-card { background: white; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); padding: 30px; }
        .feedback-card h2 { color: #333; margin-bottom: 20px; font-size: 1.5rem; border-bottom: 2px solid #667eea; padding-bottom: 10px; }
        .feedback-item { border-bottom: 1px solid #e1e5e9; padding: 15px 0; }
        .feedback-item:last-child { border-bottom: none; }
        .feedback-admin { font-weight: 600; color: #667eea; }
        .feedback-text { margin-top: 5px; color: #555; }
        .feedback-form { margin-top: 30px; }
        .feedback-form textarea { width: 100%; padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; height: 100px; resize: vertical; margin-bottom: 15px; }
        .feedback-form button { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; }
        .back-btn { background: #667eea; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; display: inline-block; margin-bottom: 20px; }
        .back-btn:hover { background: #5568d3; }
        .logout-btn { background: #e74c3c; color: white; padding: 10px 20px; border-radius: 8px; text-decoration: none; }
        .logout-btn:hover { background: #c0392b; }
    </style>
</head>
<body>
    <div class="sidebar">
        <h2>🏫 Admin Panel</h2>
        <ul>
            <li><a href="dashboard.php">📊 Dashboard</a></li>
            <li><a href="manage_reports.php" class="active">📋 Kelola Pengaduan</a></li>
            <li><a href="manage_kategori.php">🏷️ Kelola Kategori</a></li>
            <li><a href="manage_admin.php">👥 Kelola Admin</a></li>
            <li><a href="../logout.php" class="logout-btn" style="display:block; text-align:center; margin-top:30px;">🚪 Keluar</a></li>
        </ul>
    </div>

    <div class="main-content">
        <header>
            <h1>Detail Laporan #<?php echo $id; ?></h1>
            <a href="manage_reports.php" class="back-btn">← Kembali</a>
        </header>

        <?php if ($success): ?>
            <div class="success-msg"><?php echo $success; ?></div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="detail-card">
            <h2>Informasi Pengaduan</h2>
            <div class="detail-row">
                <span class="detail-label">ID Pelaporan:</span>
                <span class="detail-value">#<?php echo $report['IDPelaporan']; ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">NIS:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['NIS']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Nama Siswa:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['Nama'] ?? '-'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Kelas:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['Kelas'] ?? '-'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Telepon:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['Telepon'] ?? '-'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Kategori:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['Ket_Kategori'] ?? '-'); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Lokasi:</span>
                <span class="detail-value"><?php echo htmlspecialchars($report['Lokasi']); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Keterangan:</span>
                <span class="detail-value"><?php echo nl2br(htmlspecialchars($report['Ket'])); ?></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Status:</span>
                <span class="detail-value"><span class="status-badge status-<?php echo $report['Status']; ?>"><?php echo htmlspecialchars($report['Status']); ?></span></span>
            </div>
            <div class="detail-row">
                <span class="detail-label">Foto Bukti:</span>
                <span class="detail-value">
                    <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                        <img src="<?php echo htmlspecialchars($report['Foto']); ?>" alt="Foto Bukti" class="foto-img">
                    <?php else: ?>
                        <span style="color: #999;">Tidak ada foto</span>
                    <?php endif; ?>
                </span>
            </div>
        </div>

        <div class="feedback-card">
            <h2>Feedback Admin</h2>
            
            <?php if (mysqli_num_rows($feedback_result) > 0): ?>
                <?php while ($fb = mysqli_fetch_assoc($feedback_result)): ?>
                <div class="feedback-item">
                    <div class="feedback-admin"><?php echo htmlspecialchars($fb['Username'] ?? 'Admin'); ?></div>
                    <div class="feedback-text"><?php echo nl2br(htmlspecialchars($fb['Feedback'])); ?></div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <p style="color: #999;">Belum ada feedback.</p>
            <?php endif; ?>

            <form method="POST" action="" class="feedback-form">
                <?php csrf_field(); ?>
                <textarea name="feedback" required placeholder="Ketikkan feedback Anda..."></textarea>
                <button type="submit" name="add_feedback">Tambah Feedback</button>
            </form>
        </div>
    </div>
</body>
</html>
</write_to_file>