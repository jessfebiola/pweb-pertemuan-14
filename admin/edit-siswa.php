
<?php
session_start();
include("../config.php");

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$id = (int)($_GET['id'] ?? 0);

$sql = "SELECT
            p.id_pendaftaran,
            p.id_jurusan,
            s.id_siswa,
            s.nisn,
            s.nama_lengkap,
            s.jenis_kelamin,
            s.tempat_lahir,
            s.tanggal_lahir,
            s.alamat,
            s.agama,
            s.asal_sekolah,
            s.no_hp
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        WHERE p.id_pendaftaran = ?";

$stmt = mysqli_prepare($db, $sql);
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$data) {
    die("Data pendaftaran tidak ditemukan.");
}

$jurusan_query = mysqli_query(
    $db,
    "SELECT id_jurusan, nama_jurusan FROM jurusan WHERE status_aktif = 1"
);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Data Siswa - SMK Coding</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">

    <style>
        .edit-container {
            max-width: 800px;
            margin: 45px auto;
            padding: 30px;
            background: white;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .edit-container h1 {
            color: #153e75;
            margin-top: 0;
        }

        .edit-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .edit-form .full {
            grid-column: 1 / -1;
        }

        .edit-form label {
            display: block;
            margin-bottom: 7px;
            font-weight: bold;
            color: #4a5568;
        }

        .edit-form input,
        .edit-form select,
        .edit-form textarea {
            width: 100%;
            padding: 11px;
            border: 1px solid #d5deeb;
            border-radius: 7px;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        .edit-form textarea {
            min-height: 90px;
            resize: vertical;
        }

        .edit-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }

        .btn-save {
            background: #153e75;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
        }

        .btn-cancel {
            background: #eaf3ff;
            color: #2463a6;
            padding: 12px 20px;
            border-radius: 7px;
            text-decoration: none;
        }

        @media (max-width: 600px) {
            .edit-container {
                margin: 25px 15px;
                padding: 20px;
            }

            .edit-form {
                grid-template-columns: 1fr;
            }

            .edit-form .full,
            .edit-actions {
                grid-column: 1;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <div class="container nav-content">
        <div class="logo">SMK <span>CODING.</span></div>
        <ul class="nav-links">
            <li><a href="index.php" class="nav-login">Kembali</a></li>
        </ul>
    </div>
</nav>

<main class="edit-container">
    <h1>Edit Data Siswa</h1>
    <p>Perbarui informasi pendaftaran siswa di bawah ini.</p>

    <form action="update-siswa.php" method="POST" class="edit-form">
        <input type="hidden" name="id_pendaftaran"
               value="<?php echo $data['id_pendaftaran']; ?>">
        <input type="hidden" name="id_siswa"
               value="<?php echo $data['id_siswa']; ?>">

        <div>
            <label>NISN</label>
            <input type="text" name="nisn"
                   value="<?php echo htmlspecialchars($data['nisn'] ?? ''); ?>">
        </div>

        <div>
            <label>Nama Lengkap</label>
            <input type="text" name="nama_lengkap" required
                   value="<?php echo htmlspecialchars($data['nama_lengkap']); ?>">
        </div>

        <div>
            <label>Jenis Kelamin</label>
            <select name="jenis_kelamin" required>
                <option value="L" <?php echo $data['jenis_kelamin'] === 'L' ? 'selected' : ''; ?>>Laki-laki</option>
                <option value="P" <?php echo $data['jenis_kelamin'] === 'P' ? 'selected' : ''; ?>>Perempuan</option>
            </select>
        </div>

        <div>
            <label>Agama</label>
            <input type="text" name="agama"
                   value="<?php echo htmlspecialchars($data['agama'] ?? ''); ?>">
        </div>

        <div>
            <label>Tempat Lahir</label>
            <input type="text" name="tempat_lahir"
                   value="<?php echo htmlspecialchars($data['tempat_lahir'] ?? ''); ?>">
        </div>

        <div>
            <label>Tanggal Lahir</label>
            <input type="date" name="tanggal_lahir"
                   value="<?php echo htmlspecialchars($data['tanggal_lahir'] ?? ''); ?>">
        </div>

        <div>
            <label>Nomor HP</label>
            <input type="text" name="no_hp"
                   value="<?php echo htmlspecialchars($data['no_hp'] ?? ''); ?>">
        </div>

        <div>
            <label>Asal Sekolah</label>
            <input type="text" name="asal_sekolah" required
                   value="<?php echo htmlspecialchars($data['asal_sekolah']); ?>">
        </div>

        <div class="full">
            <label>Alamat</label>
            <textarea name="alamat" required><?php echo htmlspecialchars($data['alamat']); ?></textarea>
        </div>

        <div class="full">
            <label>Jurusan Pilihan</label>
            <select name="id_jurusan" required>
                <?php while ($jurusan = mysqli_fetch_assoc($jurusan_query)): ?>
                    <option value="<?php echo $jurusan['id_jurusan']; ?>"
                        <?php echo $data['id_jurusan'] == $jurusan['id_jurusan'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($jurusan['nama_jurusan']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="edit-actions">
            <button type="submit" class="btn-save">Simpan Perubahan</button>
            <a href="index.php" class="btn-cancel">Batal</a>
        </div>
    </form>
</main>

</body>
</html>
