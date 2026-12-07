
<?php
require_once 'config.php';

$sql = "SELECT
            s.nama_lengkap,
            s.asal_sekolah,
            j.nama_jurusan,
            p.tanggal_daftar,
            p.status
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        ORDER BY p.tanggal_daftar DESC";

$result = mysqli_query($db, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pendaftar | SMK Coding</title>
    <link rel="stylesheet" href="assets/css/style.css?v=4">

    <style>
        .data-section {
            padding: 55px 0;
            min-height: 70vh;
        }

        .data-wrapper {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            overflow-x: auto;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        .data-table th,
        .data-table td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e8edf5;
            font-size: 14px;
        }

        .data-table th {
            background: #f4f7fc;
            color: #153e75;
        }

        .data-table tr:hover {
            background: #fafcff;
        }

        .empty-data {
            text-align: center;
            padding: 35px;
            color: #777;
        }

        html, body {
            min-height: 100%;
            margin: 0;
        }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .data-section {
            flex: 1;
        }
    </style>
</head>

<body>

<nav class="navbar">
        <div class="container nav-content">

            <div class="logo">SMK <span>CODING.</span></div>

            <ul class="nav-links">
                <li><a href="index.php">Beranda</a></li>
                <li><a href="jurusan.php">Informasi Jurusan</a></li>
                <li><a href="kontak.php">Kontak</a></li>
                <li><a href="list-siswa.php">Data Pendaftar</a></li>

                <?php if (isset($_SESSION['user_id'])): ?>

                    <?php if ($_SESSION['role'] === 'admin'): ?>
                        <li><a href="admin/index.php">Dashboard Admin</a></li>
                    <?php else: ?>
                        <li><a href="siswa/index.php">Dashboard Siswa</a></li>
                    <?php endif; ?>

                    <li>
                        <a href="logout.php" class="nav-login">Logout</a>
                    </li>

                <?php else: ?>

                    <li><a href="login.php" class="nav-login">Login</a></li>

                <?php endif; ?>

            </ul>

        </div>
    </nav>

<section class="data-section">
    <div class="container">

        <div class="section-title">
            <h2>Data Pendaftar</h2>
            <p>
                Berikut merupakan daftar calon siswa yang telah
                berhasil melakukan pendaftaran di SMK Coding.
            </p>
        </div>

        <div class="data-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Siswa</th>
                        <th>Asal Sekolah</th>
                        <th>Jurusan</th>
                        <th>Tanggal Daftar</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($result && mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; ?>
                        <?php while ($data = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>
                                <td><?= htmlspecialchars($data['nama_lengkap']); ?></td>
                                <td><?= htmlspecialchars($data['asal_sekolah']); ?></td>
                                <td><?= htmlspecialchars($data['nama_jurusan']); ?></td>
                                <td>
                                    <?= date('d-m-Y', strtotime($data['tanggal_daftar'])); ?>
                                </td>
                                <td>
                                    <span class="status-label status-<?= strtolower($data['status']); ?>">
                                        <?= htmlspecialchars($data['status']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada siswa yang melakukan pendaftaran.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</section>

<footer class="footer">
    <p>&copy; 2026 SMK Coding. Pendaftaran Siswa Baru.</p>
</footer>

</body>
</html>
