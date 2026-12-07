
<?php
include("config.php");

// Mengambil semua jurusan yang aktif
$sql = "SELECT * FROM jurusan
        WHERE status_aktif = 1
        ORDER BY id_jurusan ASC";

$result = mysqli_query($db, $sql);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informasi Jurusan - SMK Coding</title>

    <link rel="stylesheet" href="assets/css/style.css?v=2">

    <style>
        .jurusan-section {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .jurusan-heading {
            text-align: center;
            margin-bottom: 40px;
        }

        .jurusan-heading h1 {
            color: #153e75;
            margin-bottom: 12px;
        }

        .jurusan-heading p {
            color: #718096;
        }

        .jurusan-container {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 25px;
        }

        .jurusan-card {
            background: white;
            padding: 28px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
            border-top: 5px solid #f2b632;
        }

        .jurusan-card h2 {
            color: #153e75;
            margin-bottom: 15px;
            font-size: 21px;
        }

        .jurusan-card p {
            color: #4a5568;
            line-height: 1.7;
            font-size: 14px;
        }

        .jurusan-kode {
            display: inline-block;
            background: #fff3cd;
            color: #856404;
            padding: 6px 12px;
            border-radius: 20px;
            font-weight: bold;
            font-size: 12px;
            margin-bottom: 15px;
        }

        .jurusan-empty {
            text-align: center;
            color: #718096;
            grid-column: 1 / -1;
        }

        @media (max-width: 900px) {
            .jurusan-container {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 600px) {
            .jurusan-container {
                grid-template-columns: 1fr;
            }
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

<main class="jurusan-section">

    <div class="jurusan-heading">
        <h1>Program Keahlian</h1>
        <p>
            Kenali program keahlian yang tersedia di SMK Coding
            dan temukan bidang yang sesuai dengan minatmu.
        </p>
    </div>

    <div class="jurusan-container">

        <?php if ($result && mysqli_num_rows($result) > 0): ?>

            <?php while ($jurusan = mysqli_fetch_assoc($result)): ?>

                <div class="jurusan-card">

                    <span class="jurusan-kode">
                        <?php echo htmlspecialchars($jurusan['kode_jurusan']); ?>
                    </span>

                    <h2>
                        <?php echo htmlspecialchars($jurusan['nama_jurusan']); ?>
                    </h2>

                    <p>
                        <?php echo nl2br(htmlspecialchars(
                            $jurusan['deskripsi'] ?? ''
                        )); ?>
                    </p>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p class="jurusan-empty">
                Belum ada informasi jurusan yang tersedia.
            </p>

        <?php endif; ?>

    </div>

</main>

</body>
</html>

<?php
mysqli_close($db);
?>
