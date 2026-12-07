<?php
session_start();
include("../config.php");

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

function simpanPasFotoDashboard($file) {
    if (!isset($file) || $file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload tidak berhasil.");
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        throw new Exception("Ukuran maksimal 2 MB.");
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];

    if (!isset($allowed[$mime]) || @getimagesize($file['tmp_name']) === false) {
        throw new Exception("Format harus JPG, JPEG, atau PNG.");
    }

    $folder = __DIR__ . '/../uploads/pas_foto/';
    if (!is_dir($folder) && !mkdir($folder, 0755, true)) {
        throw new Exception("Folder upload tidak tersedia.");
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($file['tmp_name'], $folder . $filename)) {
        throw new Exception("Gagal menyimpan file.");
    }
    return 'uploads/pas_foto/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$new_photo = '';
try {
    $new_photo = simpanPasFotoDashboard($_FILES['pas_foto'] ?? null);

    $stmt = mysqli_prepare($db, "SELECT foto FROM siswa WHERE id_user = ?");
    mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $student = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$student) {
        throw new Exception("Data siswa tidak ditemukan. Lengkapi pendaftaran terlebih dahulu.");
    }

    $update = mysqli_prepare($db, "UPDATE siswa SET foto = ? WHERE id_user = ?");
    mysqli_stmt_bind_param($update, "si", $new_photo, $_SESSION['user_id']);
    if (!mysqli_stmt_execute($update)) {
        throw new Exception(mysqli_stmt_error($update));
    }
    mysqli_stmt_close($update);

    if (!empty($student['foto'])) {
        $old_path = __DIR__ . '/../' . $student['foto'];
        if (is_file($old_path)) {
            @unlink($old_path);
        }
    }

    header("Location: index.php?foto=berhasil");
    exit;
} catch (Exception $e) {
    if ($new_photo !== '' && is_file(__DIR__ . '/../' . $new_photo)) {
        @unlink(__DIR__ . '/../' . $new_photo);
    }
    error_log("Update pas foto: " . $e->getMessage());
    header("Location: index.php?foto=gagal");
    exit;
}
?>
