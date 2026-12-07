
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

$id_pendaftaran = (int) ($_POST['id_pendaftaran'] ?? 0);
$status_baru = $_POST['status'] ?? '';

$pesan_status = [
    'Menunggu' => 'Pendaftaran kamu telah diterima oleh sistem dan sedang dalam proses verifikasi. Silakan pantau status pendaftaran secara berkala.',
    'Diterima' => 'Selamat! Kamu dinyatakan diterima sebagai calon siswa SMK Coding. Selamat bergabung!',
    'Ditolak' => 'Mohon maaf, kamu belum dinyatakan lolos seleksi PPDB SMK Coding. Terima kasih telah mengikuti proses pendaftaran.'
];

if ($id_pendaftaran <= 0 || !isset($pesan_status[$status_baru])) {
    header("Location: index.php?status=invalid");
    exit;
}

$catatan = $pesan_status[$status_baru];

mysqli_begin_transaction($db);

try {
    // Mengambil status sebelumnya
    $cek = mysqli_prepare(
        $db,
        "SELECT status FROM pendaftaran
         WHERE id_pendaftaran = ? FOR UPDATE"
    );

    mysqli_stmt_bind_param($cek, "i", $id_pendaftaran);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);
    $pendaftaran = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($cek);

    if (!$pendaftaran) {
        throw new Exception("Data pendaftaran tidak ditemukan.");
    }

    $status_lama = $pendaftaran['status'];

    // Memperbarui status dan pesan otomatis
    $update = mysqli_prepare(
        $db,
        "UPDATE pendaftaran
         SET status = ?, catatan_admin = ?
         WHERE id_pendaftaran = ?"
    );

    mysqli_stmt_bind_param(
        $update,
        "ssi",
        $status_baru,
        $catatan,
        $id_pendaftaran
    );

    if (!mysqli_stmt_execute($update)) {
        throw new Exception(mysqli_stmt_error($update));
    }

    mysqli_stmt_close($update);

    // Menyimpan riwayat jika status berubah
    if ($status_lama !== $status_baru) {
        $riwayat = mysqli_prepare(
            $db,
            "INSERT INTO riwayat_status (
                id_pendaftaran,
                status_sebelumnya,
                status_baru,
                catatan,
                id_admin
            ) VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $riwayat,
            "isssi",
            $id_pendaftaran,
            $status_lama,
            $status_baru,
            $catatan,
            $_SESSION['user_id']
        );

        if (!mysqli_stmt_execute($riwayat)) {
            throw new Exception(mysqli_stmt_error($riwayat));
        }

        mysqli_stmt_close($riwayat);
    }

    mysqli_commit($db);

    header("Location: index.php?status=berhasil");
    exit;

} catch (Exception $e) {
    mysqli_rollback($db);
    die("Gagal memperbarui status: " . htmlspecialchars($e->getMessage()));
}
?>
