<?php
include 'config.php';
include 'auth.php';
require_login();

if (empty($_SESSION['is_student'])) {
    require_petugas();
}

$feedback_id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$feedback_id || $feedback_id < 1) {
    http_response_code(404);
    exit();
}

$stmt = mysqli_prepare(
    $conn,
    'SELECT ia.NIS, a.Foto
     FROM aspirasi a
     INNER JOIN inputaspirasi ia ON ia.IDPelaporan = a.IDPelaporan
     WHERE a.IDFeedback = ?'
);
if (!$stmt) {
    error_log('Gagal menyiapkan akses gambar tanggapan: ' . mysqli_error($conn));
    http_response_code(500);
    exit();
}

mysqli_stmt_bind_param($stmt, 'i', $feedback_id);
if (!mysqli_stmt_execute($stmt)) {
    error_log('Gagal mengambil gambar tanggapan: ' . mysqli_stmt_error($stmt));
    mysqli_stmt_close($stmt);
    http_response_code(500);
    exit();
}

$result = mysqli_stmt_get_result($stmt);
$attachment = mysqli_fetch_assoc($result) ?: null;
mysqli_stmt_close($stmt);

if (!$attachment || empty($attachment['Foto'])) {
    http_response_code(404);
    exit();
}
if (
    !empty($_SESSION['is_student'])
    && (string)$attachment['NIS'] !== (string)($_SESSION['user_id'] ?? '')
) {
    http_response_code(404);
    exit();
}

$relative_path = (string)$attachment['Foto'];
if (!preg_match('#\Auploads/chat/[a-f0-9]{32}\.(jpg|png|gif|webp)\z#', $relative_path)) {
    http_response_code(404);
    exit();
}

$chat_directory = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'chat');
$file_path = realpath(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative_path));
if (
    $chat_directory === false
    || $file_path === false
    || strpos($file_path, $chat_directory . DIRECTORY_SEPARATOR) !== 0
    || !is_file($file_path)
) {
    http_response_code(404);
    exit();
}

$file_info = finfo_open(FILEINFO_MIME_TYPE);
if ($file_info === false) {
    error_log('Fileinfo tidak dapat dibuka untuk gambar tanggapan.');
    http_response_code(500);
    exit();
}
$mime_type = finfo_file($file_info, $file_path);
finfo_close($file_info);
if (!in_array($mime_type, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
    http_response_code(404);
    exit();
}

header('Content-Type: ' . $mime_type);
header('Content-Length: ' . (string)filesize($file_path));
header('Content-Disposition: inline; filename="' . basename($file_path) . '"');
header('Cache-Control: private, no-store');
header('X-Content-Type-Options: nosniff');
readfile($file_path);
