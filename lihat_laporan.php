<?php
include 'config.php';
include 'auth.php';

// Seluruh aplikasi wajib login
require_login();

$error = '';
$reports = [];

if (isset($_POST['cari_laporan'])) {
    verify_csrf();

    $nis = trim($_POST['nis'] ?? '');
    $query = "SELECT ia.*, k.Ket_Kategori 
              FROM inputaspirasi ia 
              LEFT JOIN kategori k ON ia.IDK = k.IDK 
              WHERE ia.NIS = '$nis' 
              ORDER BY ia.IDPelaporan DESC";
        // Prepared statement - tahan terhadap SQL injection
        $stmt = mysqli_prepare($conn, "SELECT ia.*, k.Ket_Kategori FROM inputaspirasi ia LEFT JOIN kategori k ON ia.IDK = k.IDK WHERE ia.NIS = ? ORDER BY ia.IDPelaporan DESC");
        mysqli_stmt_bind_param($stmt, "s", $nis);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
    
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $reports[] = $row;
        }
    } else {
        $error = "Gagal mengambil data: " . mysqli_error($conn);
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lihat Status Pengaduan - Sistem Pengaduan Sekolah Gibran</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/app.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); min-height: 100vh; padding: 20px; }
        .container { max-width: 1000px; margin: 0 auto; }
        header { background: rgba(255,255,255,0.1); padding: 20px; border-radius: 10px; margin-bottom: 30px; color: white; text-align: center; backdrop-filter: blur(10px); }
        header h1 { font-size: 1.8rem; margin-bottom: 10px; }
        header a { color: white; text-decoration: none; margin-top: 10px; display: inline-block; }
        .search-card { background: rgba(255,255,255,0.95); padding: 30px; border-radius: 15px; box-shadow: 0 10px 40px rgba(0,0,0,0.2); backdrop-filter: blur(10px); margin-bottom: 30px; }
        .search-card h2 { color: #333; margin-bottom: 25px; font-size: 1.5rem; }
        .form-group { margin-bottom: 20px; display: flex; gap: 10px; }
        .form-group label { display: block; margin-bottom: 8px; color: #555; font-weight: 600; }
        .form-group input { padding: 12px; border: 2px solid #e1e5e9; border-radius: 8px; font-size: 1rem; flex: 1; }
        .btn-search { padding: 12px 25px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; border-radius: 8px; font-size: 1rem; font-weight: 600; cursor: pointer; transition: all 0.3s; }
        .btn-search:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.2); }
        .error-msg { background: #ffe6e6; color: #cc0000; padding: 15px; border-radius: 8px; margin-bottom: 20px; text-align: center; border: 1px solid #cc0000; }
        .reports-table { width: 100%; border-collapse: collapse; background: rgba(255,255,255,0.95); border-radius: 15px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.2); backdrop-filter: blur(10px); }
        .reports-table th { background: #667eea; color: white; padding: 15px; text-align: left; font-weight: 600; }
        .reports-table td { padding: 15px; border-bottom: 1px solid #e1e5e9; }
        .reports-table tr:last-child td { border-bottom: none; }
        .reports-table tr:hover { background: #f5f5f5; }
        .status-badge { padding: 6px 12px; border-radius: 20px; font-size: 0.85rem; font-weight: 600; }
        .status-Menunggu { background: #fff3cd; color: #856404; }
        .status-Proses { background: #cce5ff; color: #004085; }
        .status-Selesai { background: #d4edda; color: #155724; }
        .foto-img { max-width: 100px; max-height: 100px; border-radius: 8px; }
        .no-data { text-align: center; padding: 40px; color: #666; }
        .back-link { text-align: center; margin-top: 20px; }
        .back-link a { color: #667eea; text-decoration: none; }
        .back-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="user-bar">
            Hallo, <strong><?php echo htmlspecialchars($_SESSION['username'] ?? ''); ?></strong> |
            <a href="logout.php">🚪 Keluar</a>
        </div>
        <header>
            <h1>📊 Lihat Status Pengaduan</h1>
            <a href="index.php">← Kembali ke Beranda</a>
        </header>

        <div class="search-card">
            <h2>Cari Pengaduan Berdasarkan NIS</h2>
            <?php if ($error): ?>
                <div class="error-msg"><?php echo $error; ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <?php csrf_field(); ?>
                <div class="form-group">
                    <label>Masukkan NIS Anda</label>
                    <input type="text" name="nis" required placeholder="Masukkan NIS" value="<?php echo isset($_POST['nis']) ? htmlspecialchars($_POST['nis']) : ''; ?>">
                    <button type="submit" name="cari_laporan" class="btn-search">Cari</button>
                </div>
            </form>
        </div>

        <?php if (isset($_POST['cari_laporan']) && !empty($reports)): ?>
        <h3 style="color: white; margin-bottom: 20px;">Hasil Pengaduan untuk NIS: <?php echo htmlspecialchars($_POST['nis']); ?></h3>
        <table class="reports-table">
            <thead>
                <tr>
                    <th>ID Pelaporan</th>
                    <th>Kategori</th>
                    <th>Lokasi</th>
                    <th>Keterangan</th>
                    <th>Status</th>
                    <th>Foto</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($reports as $report): ?>
                <tr>
                    <td>#<?php echo $report['IDPelaporan']; ?></td>
                    <td><?php echo htmlspecialchars($report['Ket_Kategori'] ?? '-'); ?></td>
                    <td><?php echo htmlspecialchars($report['Lokasi']); ?></td>
                    <td><?php echo htmlspecialchars($report['Ket']); ?></td>
                    <td><span class="status-badge status-<?php echo $report['Status']; ?>"><?php echo htmlspecialchars($report['Status']); ?></span></td>
                    <td>
                        <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                            <img src="<?php echo htmlspecialchars($report['Foto']); ?>" alt="Foto" class="foto-img">
                        <?php else: ?>
                            <span style="color: #999; font-size: 0.85rem;">Tidak ada foto</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <?php elseif (isset($_POST['cari_laporan']) && empty($reports)): ?>
        <div class="no-data">Tidak ada pengaduan ditemukan untuk NIS ini.</div>
        <?php endif; ?>

        <div class="back-link">
            <a href="index.php">← Kembali ke Beranda</a>
        </div>
    </div>
</body>
</html>
</write_to_file>