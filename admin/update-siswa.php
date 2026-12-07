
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
$id_siswa = (int)($_POST['id_siswa'] ?? 0);

$nisn = trim($_POST['nisn'] ?? '');
$nama = trim($_POST['nama_lengkap'] ?? '');
$jenis_kelamin = $_POST['jenis_kelamin'] ?? '';
$tempat_lahir = trim($_POST['tempat_lahir'] ?? '');
$tanggal_lahir = $_POST['tanggal_lahir'] ?? '';
$alamat = trim($_POST['alamat'] ?? '');
$agama = trim($_POST['agama'] ?? '');
$asal_sekolah = trim($_POST['asal_sekolah'] ?? '');
$no_hp = trim($_POST['no_hp'] ?? '');
$id_jurusan = (int)($_POST['id_jurusan'] ?? 0);

if (
    $id_pendaftaran <= 0 ||
    $id_siswa <= 0 ||
    $nama === '' ||
    !in_array($jenis_kelamin, ['L', 'P'], true) ||
    $alamat === '' ||
    $asal_sekolah === '' ||
    $id_jurusan <= 0
) {
    header("Location: index.php?status=gagal");
    exit;
}

// Pastikan siswa dan pendaftaran memang saling terhubung
$cek = mysqli_prepare(
    $db,
    "SELECT s.id_user
     FROM siswa s
     JOIN pendaftaran p ON p.id_siswa = s.id_siswa
     WHERE s.id_siswa = ? AND p.id_pendaftaran = ?"
);

mysqli_stmt_bind_param($cek, "ii", $id_siswa, $id_pendaftaran);
mysqli_stmt_execute($cek);
$hasil = mysqli_stmt_get_result($cek);
$relasi = mysqli_fetch_assoc($hasil);
mysqli_stmt_close($cek);

if (!$relasi) {
    header("Location: index.php?status=gagal");
    exit;
}

// Pastikan jurusan tersedia
$cek_jurusan = mysqli_prepare(
    $db,
    "SELECT id_jurusan FROM jurusan
     WHERE id_jurusan = ? AND status_aktif = 1"
);
mysqli_stmt_bind_param($cek_jurusan, "i", $id_jurusan);
mysqli_stmt_execute($cek_jurusan);
$hasil_jurusan = mysqli_stmt_get_result($cek_jurusan);
$jurusan_valid = mysqli_fetch_assoc($hasil_jurusan);
mysqli_stmt_close($cek_jurusan);

if (!$jurusan_valid) {
    header("Location: index.php?status=gagal");
    exit;
}

// Kosongkan nilai opsional menjadi NULL
$nisn = $nisn === '' ? null : $nisn;
$tempat_lahir = $tempat_lahir === '' ? null : $tempat_lahir;
$tanggal_lahir = $tanggal_lahir === '' ? null : $tanggal_lahir;
$agama = $agama === '' ? null : $agama;
$no_hp = $no_hp === '' ? null : $no_hp;

mysqli_begin_transaction($db);

try {
    // Memperbarui biodata siswa
    $update_siswa = mysqli_prepare(
        $db,
        "UPDATE siswa
         SET nisn = ?,
             nama_lengkap = ?,
             jenis_kelamin = ?,
             tempat_lahir = ?,
             tanggal_lahir = ?,
             alamat = ?,
             agama = ?,
             asal_sekolah = ?,
             no_hp = ?
         WHERE id_siswa = ?"
    );

    mysqli_stmt_bind_param(
        $update_siswa,
        "sssssssssi",
        $nisn,
        $nama,
        $jenis_kelamin,
        $tempat_lahir,
        $tanggal_lahir,
        $alamat,
        $agama,
        $asal_sekolah,
        $no_hp,
        $id_siswa
    );

    if (!mysqli_stmt_execute($update_siswa)) {
        throw new Exception(mysqli_stmt_error($update_siswa));
    }
    mysqli_stmt_close($update_siswa);

    // Menyinkronkan nama akun siswa
    $update_user = mysqli_prepare(
        $db,
        "UPDATE users u
         JOIN siswa s ON u.id_user = s.id_user
         SET u.nama = ?
         WHERE s.id_siswa = ?"
    );

    mysqli_stmt_bind_param($update_user, "si", $nama, $id_siswa);

    if (!mysqli_stmt_execute($update_user)) {
        throw new Exception(mysqli_stmt_error($update_user));
    }
    mysqli_stmt_close($update_user);

    // Memperbarui jurusan pilihan
    $update_pendaftaran = mysqli_prepare(
        $db,
        "UPDATE pendaftaran
         SET id_jurusan = ?
         WHERE id_pendaftaran = ? AND id_siswa = ?"
    );

    mysqli_stmt_bind_param(
        $update_pendaftaran,
        "iii",
        $id_jurusan,
        $id_pendaftaran,
        $id_siswa
    );

    if (!mysqli_stmt_execute($update_pendaftaran)) {
        throw new Exception(mysqli_stmt_error($update_pendaftaran));
    }
    mysqli_stmt_close($update_pendaftaran);

    mysqli_commit($db);

    // Memperbarui nama pada session jika admin sedang mengedit akunnya sendiri
    // Tidak diperlukan untuk session admin, karena yang diedit adalah akun siswa.

    header("Location: index.php?status=edit_berhasil");
    exit;

} catch (Exception $e) {
    mysqli_rollback($db);
    die("Gagal memperbarui data: " . htmlspecialchars($e->getMessage()));
}
?>
