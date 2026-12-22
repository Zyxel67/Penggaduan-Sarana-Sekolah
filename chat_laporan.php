<?php
include 'config.php';
include 'auth.php';
require_login();

$is_student = !empty($_SESSION['is_student']);
if (!$is_student) {
    require_petugas();
    sync_staff_feedback_reads($conn);
}

$return_url = $is_student
    ? 'lihat_laporan.php'
    : (($_SESSION['hak'] ?? '') === 'Admin' ? 'admin/manage_reports.php' : 'petugas_reports.php');
$report_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$report_id || $report_id < 1) {
    header('Location: ' . $return_url);
    exit();
}

$sender_id = $is_student ? 1 : 0;
$error = '';
$sent_success = !empty($_SESSION['feedback_sent']);
unset($_SESSION['feedback_sent']);
$report = null;
$messages = [];
$messages_loaded = false;

$report_stmt = mysqli_prepare(
    $conn,
    'SELECT ia.IDPelaporan, ia.NIS, ia.Ket, ia.Lokasi, ia.Status, ia.Foto, s.Nama, s.Kelas
     FROM inputaspirasi ia
     LEFT JOIN siswa s ON s.NIS = ia.NIS
     WHERE ia.IDPelaporan = ?'
);
if (!$report_stmt) {
    $error = 'Gagal menyiapkan data laporan: ' . mysqli_error($conn);
} else {
    mysqli_stmt_bind_param($report_stmt, 'i', $report_id);
    if (!mysqli_stmt_execute($report_stmt)) {
        $error = 'Gagal mengambil data laporan: ' . mysqli_stmt_error($report_stmt);
    } else {
        $report_result = mysqli_stmt_get_result($report_stmt);
        $report = mysqli_fetch_assoc($report_result) ?: null;
    }
    mysqli_stmt_close($report_stmt);
}

if ($report && $is_student && (string)$report['NIS'] !== (string)$_SESSION['user_id']) {
    http_response_code(404);
    $report = null;
    $error = 'Laporan tidak ditemukan.';
} elseif (!$report && $error === '') {
    http_response_code(404);
    $error = 'Laporan tidak ditemukan.';
}

if ($report && isset($_POST['send_message'])) {
    verify_csrf();
    $message_input = $_POST['message'] ?? '';
    $message = is_string($message_input) ? trim($message_input) : '';
    $character_count = preg_match_all('/./us', $message, $message_characters);
    $uploaded_image = $_FILES['image'] ?? null;
    $has_image = is_array($uploaded_image)
        && ($uploaded_image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $stored_image_path = '';
    $upload_target = '';

    if ($message === '' && !$has_image) {
        $error = 'Tulis tanggapan atau pilih gambar untuk dikirim.';
    } elseif ($character_count === false || $character_count > 50) {
        $error = 'Tanggapan tidak boleh lebih dari 50 karakter.';
    }

    if ($error === '' && $has_image) {
        if (($uploaded_image['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            $error = 'Upload gambar gagal. Pastikan ukuran maksimal 5 MB.';
        } elseif (
            !isset($uploaded_image['tmp_name'], $uploaded_image['size'])
            || !is_string($uploaded_image['tmp_name'])
            || !is_int($uploaded_image['size'])
            || $uploaded_image['size'] < 1
            || $uploaded_image['size'] > 5 * 1024 * 1024
            || !is_uploaded_file($uploaded_image['tmp_name'])
        ) {
            $error = 'Gambar tidak valid atau ukurannya melebihi 5 MB.';
        } else {
            $file_info = finfo_open(FILEINFO_MIME_TYPE);
            if ($file_info === false) {
                $error = 'Validasi gambar tidak tersedia di server.';
            } else {
                $mime_type = finfo_file($file_info, $uploaded_image['tmp_name']);
                finfo_close($file_info);
                $image_info = getimagesize($uploaded_image['tmp_name']);
                $allowed_images = [
                    'image/jpeg' => 'jpg',
                    'image/png' => 'png',
                    'image/gif' => 'gif',
                    'image/webp' => 'webp',
                ];

                if (
                    !is_string($mime_type)
                    || !isset($allowed_images[$mime_type])
                    || $image_info === false
                    || ($image_info['mime'] ?? '') !== $mime_type
                ) {
                    $error = 'Format gambar harus JPG, PNG, GIF, atau WebP.';
                } elseif (
                    (int)$image_info[0] < 1
                    || (int)$image_info[1] < 1
                    || (int)$image_info[0] > 8000
                    || (int)$image_info[1] > 8000
                    || (int)$image_info[0] * (int)$image_info[1] > 25000000
                ) {
                    $error = 'Resolusi gambar terlalu besar.';
                } else {
                    $upload_directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'chat';
                    if (!is_dir($upload_directory) && !mkdir($upload_directory, 0755, true)) {
                        $error = 'Folder penyimpanan gambar tidak dapat dibuat.';
                    } else {
                        $filename = bin2hex(random_bytes(16)) . '.' . $allowed_images[$mime_type];
                        $upload_target = $upload_directory . DIRECTORY_SEPARATOR . $filename;
                        $stored_image_path = 'uploads/chat/' . $filename;
                        if (!move_uploaded_file($uploaded_image['tmp_name'], $upload_target)) {
                            $error = 'Gambar gagal disimpan.';
                            $upload_target = '';
                            $stored_image_path = '';
                        }
                    }
                }
            }
        }
    }

    if ($error === '') {
        $message_stmt = mysqli_prepare(
            $conn,
            "INSERT INTO aspirasi (IDPelaporan, IDA, Feedback, Foto)
             VALUES (?, ?, ?, NULLIF(?, ''))"
        );
        if (!$message_stmt) {
            $error = 'Gagal menyiapkan tanggapan: ' . mysqli_error($conn);
        } else {
            if (!mysqli_stmt_bind_param($message_stmt, 'iiss', $report_id, $sender_id, $message, $stored_image_path)) {
                $error = 'Gagal menyiapkan data tanggapan: ' . mysqli_stmt_error($message_stmt);
            } elseif (!mysqli_stmt_execute($message_stmt)) {
                $error = 'Gagal menyimpan tanggapan: ' . mysqli_stmt_error($message_stmt);
            } else {
                mysqli_stmt_close($message_stmt);
                $_SESSION['feedback_sent'] = true;
                header('Location: chat_laporan.php?id=' . urlencode((string)$report_id));
                exit();
            }
            mysqli_stmt_close($message_stmt);
        }
    }

    if ($error !== '' && $upload_target !== '' && is_file($upload_target) && !unlink($upload_target)) {
        error_log('Gagal membersihkan gambar tanggapan setelah penyimpanan gagal: ' . $upload_target);
    }
}

if ($report) {
    $messages_stmt = mysqli_prepare(
        $conn,
        'SELECT IDFeedback, IDA, Feedback, Foto
         FROM aspirasi
         WHERE IDPelaporan = ?
         ORDER BY IDFeedback ASC'
    );
    if (!$messages_stmt) {
        $error = 'Gagal menyiapkan tanggapan: ' . mysqli_error($conn);
    } else {
        mysqli_stmt_bind_param($messages_stmt, 'i', $report_id);
        if (mysqli_stmt_execute($messages_stmt)) {
            $messages_result = mysqli_stmt_get_result($messages_stmt);
            while ($chat_message = mysqli_fetch_assoc($messages_result)) {
                $chat_message['PengirimRole'] = (int)$chat_message['IDA'] === 1 ? 'Siswa' : 'Admin/Petugas';
                $chat_message['NamaPengirim'] = (int)$chat_message['IDA'] === 1
                    ? ($report['Nama'] ?? 'Siswa')
                    : 'Admin/Petugas';
                $chat_message['Pesan'] = $chat_message['Feedback'];
                $messages[] = $chat_message;
            }
            $messages_loaded = true;
        } else {
            $error = 'Gagal mengambil tanggapan: ' . mysqli_stmt_error($messages_stmt);
        }
        mysqli_stmt_close($messages_stmt);
    }
}

$latest_message = $messages ? $messages[count($messages) - 1] : null;
$needs_staff_reply = !$is_student && $latest_message && $latest_message['PengirimRole'] === 'Siswa';
if ($messages_loaded) {
    $last_seen_feedback_id = 0;
    $last_student_feedback_id = 0;
    foreach ($messages as $chat_message) {
        $last_seen_feedback_id = max($last_seen_feedback_id, (int)$chat_message['IDFeedback']);
        if ((int)$chat_message['IDA'] === 1) {
            $last_student_feedback_id = max($last_student_feedback_id, (int)$chat_message['IDFeedback']);
        }
    }

    if ($is_student) {
        if (!isset($_SESSION['aspirasi_last_seen']) || !is_array($_SESSION['aspirasi_last_seen'])) {
            $_SESSION['aspirasi_last_seen'] = [];
        }
        $_SESSION['aspirasi_last_seen'][$report_id] = $last_seen_feedback_id;
    } elseif ($last_student_feedback_id > 0) {
        $read_stmt = mysqli_prepare(
            $conn,
            'UPDATE inputaspirasi
             SET LastStaffReadFeedbackID = GREATEST(LastStaffReadFeedbackID, ?)
             WHERE IDPelaporan = ?'
        );
        if (!$read_stmt) {
            $error = 'Gagal menyiapkan status baca tanggapan: ' . mysqli_error($conn);
        } else {
            mysqli_stmt_bind_param($read_stmt, 'ii', $last_student_feedback_id, $report_id);
            if (!mysqli_stmt_execute($read_stmt)) {
                $error = 'Gagal menyimpan status baca tanggapan: ' . mysqli_stmt_error($read_stmt);
            }
            mysqli_stmt_close($read_stmt);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tanggapan Laporan #<?php echo htmlspecialchars((string)$report_id, ENT_QUOTES, 'UTF-8'); ?> - Sistem Pengaduan Sekolah</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="assets/js/theme.js"></script>
    <link rel="stylesheet" href="assets/css/app.css?v=20261222-chat-images">
</head>
<body class="pg chat-page">
    <header class="app-header">
        <div class="cont">
            <div class="brand">
                <span>🏫</span>
                <div><div>Sistem Pengaduan Sarana Sekolah</div><small>SMP/SMA Gibran</small></div>
            </div>
            <div class="user-info">
                <span>Halo, <?php echo htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                <span class="user-badge"><?php echo htmlspecialchars($_SESSION['hak'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
            </div>
        </div>
    </header>

    <main class="pmn flex-1 chat-main">
        <div class="cont chat-container">
            <div class="flex flex-col gap-4 mb-6 chat-page-heading">
                <div class="chat-title-copy">
                    <span class="chat-eyebrow">RUANG PENGADUAN</span>
                    <h1 class="text-2xl font-bold text-primary">Tanggapan Pengaduan #<?php echo htmlspecialchars((string)$report_id, ENT_QUOTES, 'UTF-8'); ?></h1>
                    <p class="text-muted text-sm">Tanggapan antara pelapor dan admin/petugas mengenai laporan ini.</p>
                </div>
                <a href="<?php echo htmlspecialchars($return_url, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-gh chat-back-link"><span aria-hidden="true">←</span> Kembali</a>
            </div>

            <?php if ($sent_success): ?>
                <div class="alert alert-success">Tanggapan berhasil dikirim.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
            <?php endif; ?>

            <?php if ($report): ?>
                <section class="card mb-6 chat-report-card">
                    <div class="card-hdr">
                        <div>
                            <div class="card-ttl"><?php echo htmlspecialchars($report['Nama'] ?? 'Siswa', ENT_QUOTES, 'UTF-8'); ?> · NIS <?php echo htmlspecialchars($report['NIS'], ENT_QUOTES, 'UTF-8'); ?></div>
                            <p class="text-sm text-muted"><?php echo htmlspecialchars($report['Lokasi'], ENT_QUOTES, 'UTF-8'); ?> · Status <?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?> · Urgensi <?php echo htmlspecialchars($report['Urgensi'] ?? 'Sedang', ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <span class="status-badge status-<?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars($report['Status'], ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                    <div class="card-bd">
                        <p class="chat-report-description"><?php echo nl2br(htmlspecialchars($report['Ket'], ENT_QUOTES, 'UTF-8')); ?></p>
                        <?php if (!empty($report['Foto']) && file_exists($report['Foto'])): ?>
                            <img src="<?php echo htmlspecialchars($report['Foto'], ENT_QUOTES, 'UTF-8'); ?>" alt="Foto bukti laporan" class="chat-report-photo js-image-zoom" role="button" tabindex="0">
                        <?php endif; ?>
                    </div>
                </section>

                <section class="card chat-card">
                    <div class="card-hdr">
                        <div>
                            <div class="card-ttl">Tanggapan</div>
                            <p class="text-sm text-muted">Balasan dari admin atau petugas akan muncul di sini.</p>
                        </div>
                    </div>
                    <div class="card-bd">
                        <?php if ($needs_staff_reply): ?>
                            <div class="chat-needs-reply-note" role="status">Tanggapan terbaru dari siswa ini menunggu balasan petugas.</div>
                        <?php endif; ?>
                        <div class="chat-thread" aria-live="polite">
                            <?php if (!$messages): ?>
                                <div class="chat-empty">Belum ada tanggapan. Kirim tanggapan pertama di bawah.</div>
                            <?php else: ?>
                                <?php foreach ($messages as $chat_message): ?>
                                    <?php $is_own_message = (int)$chat_message['IDA'] === $sender_id; ?>
                                    <article class="chat-message <?php echo $is_own_message ? 'chat-message-own' : 'chat-message-other'; ?>">
                                        <div class="chat-message-meta">
                                            <strong><?php echo htmlspecialchars($chat_message['NamaPengirim'], ENT_QUOTES, 'UTF-8'); ?></strong>
                                            <span><?php echo htmlspecialchars($chat_message['PengirimRole'], ENT_QUOTES, 'UTF-8'); ?></span>
                                        </div>
                                        <?php if ($chat_message['Pesan'] !== ''): ?>
                                            <p class="chat-message-text"><?php echo nl2br(htmlspecialchars($chat_message['Pesan'], ENT_QUOTES, 'UTF-8')); ?></p>
                                        <?php endif; ?>
                                        <?php if (!empty($chat_message['Foto'])): ?>
                                            <img
                                                src="chat_attachment.php?id=<?php echo (int)$chat_message['IDFeedback']; ?>"
                                                alt="Gambar lampiran tanggapan"
                                                class="chat-message-image js-image-zoom"
                                                role="button"
                                                tabindex="0"
                                            >
                                        <?php endif; ?>
                                    </article>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <form method="POST" enctype="multipart/form-data" action="chat_laporan.php?id=<?php echo urlencode((string)$report_id); ?>" class="chat-compose">
                            <?php csrf_field(); ?>
                            <label for="message">Tanggapan Anda (maksimal 50 karakter, opsional jika mengirim gambar)</label>
                            <textarea id="message" name="message" class="form-control" rows="3" maxlength="50" placeholder="Tulis tanggapan..."><?php echo isset($_POST['message']) && is_string($_POST['message']) ? htmlspecialchars($_POST['message'], ENT_QUOTES, 'UTF-8') : ''; ?></textarea>
                            <label for="image">Gambar (JPG, PNG, GIF, atau WebP; maksimal 5 MB)</label>
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" class="form-control chat-image-input">
                            <div class="chat-compose-actions">
                                <span class="text-xs text-muted">Kirim teks, gambar, atau keduanya. Jangan sertakan kata sandi atau informasi rahasia.</span>
                                <button type="submit" name="send_message" class="btn btn-pri">Kirim Tanggapan</button>
                            </div>
                        </form>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>
    <?php if (($_GET['print'] ?? '') === '1'): ?>
    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
    <?php endif; ?>
    <script src="assets/js/image-zoom.js"></script>
</body>
</html>
