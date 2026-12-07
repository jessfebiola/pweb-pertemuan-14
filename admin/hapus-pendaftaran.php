
<?php
session_start();
include("../config.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: index.php");
    exit;
}

$id_pendaftaran = (int)($_POST['id_pendaftaran'] ?? 0);

if ($id_pendaftaran <= 0) {
    header("Location: index.php?status=gagal");
    exit;
}

$stmt = mysqli_prepare(
    $db,
    "DELETE FROM pendaftaran WHERE id_pendaftaran = ?"
);

mysqli_stmt_bind_param($stmt, "i", $id_pendaftaran);

if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
    mysqli_stmt_close($stmt);
    header("Location: index.php?status=hapus_berhasil");
    exit;
}

mysqli_stmt_close($stmt);
header("Location: index.php?status=gagal");
exit;
?>
