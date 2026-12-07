
<?php
session_start();
include("../config.php");



// Proteksi halaman siswa
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'siswa') {
    header("Location: ../login.php");
    exit;
}

// Mengambil data siswa dan pendaftaran
$sql = "SELECT
            s.id_siswa,
            s.nama_lengkap,
            s.foto,
            p.id_pendaftaran,
            p.tahun_ajaran,
            p.status,
            p.catatan_admin,
            p.tanggal_daftar,
            j.nama_jurusan
        FROM users u
        LEFT JOIN siswa s ON u.id_user = s.id_user
        LEFT JOIN pendaftaran p ON s.id_siswa = p.id_siswa
        LEFT JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        WHERE u.id_user = ?
        ORDER BY p.tanggal_daftar DESC
        LIMIT 1";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "i", $_SESSION['user_id']);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

$sudah_daftar = $data && !empty($data['id_pendaftaran']);
$success = "";
    if (isset($_GET['status']) && $_GET['status'] === 'pendaftaran_sukses') {
        $success = "Pendaftaran berhasil dikirim! Silakan pantau status seleksi kamu.";
}
?>



<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Siswa - PPDB SMK Coding</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">

    <style>
        .siswa-dashboard {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .siswa-heading {
            margin-bottom: 30px;
        }

        .siswa-heading h1 {
            color: #153e75;
            margin-bottom: 10px;
        }

        .siswa-heading p {
            color: #718096;
        }

        .siswa-card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            margin-bottom: 25px;
        }

        .siswa-card h2 {
            color: #153e75;
            margin-bottom: 15px;
        }

        .status {
            display: inline-block;
            padding: 8px 15px;
            border-radius: 20px;
            background: #fff3cd;
            color: #856404;
            font-weight: bold;
        }

        .btn-daftar {
            display: inline-block;
            background: #153e75;
            color: white;
            padding: 12px 22px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: bold;
            margin-top: 15px;
        }

        .btn-daftar:hover {
            background: #0f2e58;
        }

        .info-item {
            margin: 12px 0;
            color: #4a5568;
        }

        .form-group input[type="file"] {
            display: block;
            width: 100%;
            max-width: 420px;
            padding: 10px;
            border: 1px solid #d5deeb;
            border-radius: 8px;
            box-sizing: border-box;
        }

        .form-note {
            color: #718096;
            font-size: 13px;
            margin-top: 6px;
        }

        .status-label {
        display: inline-block;
        padding: 6px 12px;
        border-radius: 20px;
        font-size: 13px;
        font-weight: 600;
        }

        .status-menunggu {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-diterima {
            background-color: #d4edda;
            color: #155724;
        }

        .status-ditolak {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container nav-content">
        <div class="logo">SMK <span>CODING.</span></div>

        <ul class="nav-links">
            <li>
                <a href="../logout.php" class="nav-login">Logout</a>
            </li>
        </ul>
    </div>
</nav>

<main class="siswa-dashboard">
    <?php if ($success): ?>
    <p style="color: green; margin-bottom: 20px;">
        <?php echo htmlspecialchars($success); ?>
    </p>
<?php endif; ?>

    <div class="siswa-heading">
        <h1>Dashboard Siswa</h1>
        <p>
            Selamat datang,
            <?php echo htmlspecialchars($_SESSION['nama']); ?>!
        </p>
    </div>

    <section class="siswa-card">
        <h2>Informasi Pendaftaran</h2>

        <?php if ($sudah_daftar): ?>

            <a href="bukti-pendaftaran.php" class="btn-daftar" target="_blank" rel="noopener">
                Download Bukti Pendaftaran (PDF)
            </a>

            <p class="info-item">
                <strong>Nama:</strong>
                <?php echo htmlspecialchars($data['nama_lengkap']); ?>
            </p>

            <p class="info-item">
                <strong>Jurusan Pilihan:</strong>
                <?php echo htmlspecialchars($data['nama_jurusan']); ?>
            </p>

            <p class="info-item">
                <strong>Tahun Ajaran:</strong>
                <?php echo htmlspecialchars($data['tahun_ajaran']); ?>
            </p>

            <p class="info-item">
                <strong>Tanggal Pendaftaran:</strong>
                <?php echo htmlspecialchars($data['tanggal_daftar']); ?>
            </p>

            <p class="info-item">
                <strong>Status Seleksi:</strong>
                <span class="status-label status-<?php echo strtolower($data['status']); ?>">
                    <?php echo htmlspecialchars($data['status']); ?>
                </span>
            </p>

            <p class="info-item">
                <strong>Pesan dari Admin:</strong>
            </p>

            <div style="
                background: #eaf3ff;
                border: 1px solid #c5dcf7;
                border-radius: 10px;
                padding: 15px;
                margin-top: 10px;
            ">
                <?php
                echo htmlspecialchars(
                    $data['catatan_admin'] ?? 'Belum ada pesan.'
                );
                ?>
            </div>

        <?php else: ?>

            <p>
                Kamu belum menyelesaikan pendaftaran PPDB.
                Silakan lengkapi biodata dan pilih jurusan
                untuk melanjutkan proses pendaftaran.
            </p>

            <a href="pendaftaran.php" class="btn-daftar">
                Daftar Sekarang
            </a>

        <?php endif; ?>

    </section>


    <?php if ($sudah_daftar): ?>
        <section class="siswa-card">
            <h2>Pas Foto</h2>
            <?php if (!empty($data['foto'])): ?>
                <img src="../<?php echo htmlspecialchars($data['foto']); ?>"
                     alt="Pas foto siswa"
                     style="width:120px;height:160px;object-fit:cover;border-radius:8px;border:1px solid #d5deeb;display:block;margin-bottom:15px;">
                <p class="info-item">Pas foto sudah tersimpan. Kamu dapat menggantinya melalui formulir berikut.</p>
            <?php else: ?>
                <p class="info-item">Belum ada pas foto yang diunggah. Silakan unggah pas foto.</p>
            <?php endif; ?>

            <?php if (isset($_GET['foto']) && $_GET['foto'] === 'berhasil'): ?>
                <p style="color:#16803c;font-weight:bold;">Pas foto berhasil diperbarui.</p>
            <?php elseif (isset($_GET['foto']) && $_GET['foto'] === 'gagal'): ?>
                <p style="color:#b42318;font-weight:bold;">Pas foto gagal diperbarui. Periksa format dan ukuran file.</p>
            <?php endif; ?>

            <form action="update-foto.php" method="POST" enctype="multipart/form-data">
                <div class="form-group" style="margin:15px 0;">
                    <label class="form-label" for="pas_foto">Pilih pas foto baru</label>
                    <input type="file" id="pas_foto" name="pas_foto"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                    <p class="form-note">Format JPG, JPEG, atau PNG. Ukuran maksimal 2 MB.</p>
                </div>
                <button type="submit" class="btn-daftar">Upload / Update Pas Foto</button>
            </form>
        </section>
    <?php endif; ?>

</main>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
