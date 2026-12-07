
<?php
include("config.php");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kontak - SMK Coding</title>

    <link rel="stylesheet" href="assets/css/style.css?v=2">

    <style>
        .kontak-section {
            max-width: 1100px;
            margin: 50px auto;
            padding: 0 20px;
        }

        .kontak-heading {
            text-align: center;
            margin-bottom: 40px;
        }

        .kontak-heading h1 {
            color: #153e75;
            margin-bottom: 12px;
        }

        .kontak-heading p {
            color: #718096;
        }

        .kontak-container {
            display: grid;
            grid-template-columns: 1fr 1.3fr;
            gap: 25px;
        }

        .kontak-card {
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.06);
        }

        .kontak-card h2 {
            color: #153e75;
            margin-bottom: 25px;
        }

        .kontak-item {
            margin-bottom: 22px;
            color: #4a5568;
            line-height: 1.6;
        }

        .kontak-item strong {
            display: block;
            color: #153e75;
            margin-bottom: 5px;
        }

        .maps-container {
            width: 100%;
            height: 350px;
            overflow: hidden;
            border-radius: 10px;
        }

        .maps-container iframe {
            width: 100%;
            height: 100%;
            border: 0;
        }

        @media (max-width: 750px) {
            .kontak-container {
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

<main class="kontak-section">

    <div class="kontak-heading">
        <h1>Hubungi Kami</h1>
        <p>
            Punya pertanyaan mengenai pendaftaran PPDB?
            Hubungi kami melalui informasi berikut.
        </p>
    </div>

    <div class="kontak-container">

        <div class="kontak-card">

            <h2>Informasi Kontak</h2>

            <div class="kontak-item">
                <strong>Alamat Sekolah</strong>
                Jl. Teknologi Digital No. 10,
                Ketintang, Surabaya, Jawa Timur.
            </div>

            <div class="kontak-item">
                <strong>Nomor Telepon</strong>
                (031) 5550-2026
            </div>

            <div class="kontak-item">
                <strong>WhatsApp</strong>
                0812-3456-7890
            </div>

            <div class="kontak-item">
                <strong>Email</strong>
                info@smkcoding.sch.id
            </div>

            <div class="kontak-item">
                <strong>Jam Operasional</strong>
                Senin - Jumat, 08.00 - 16.00 WIB
            </div>

        </div>

        <div class="kontak-card">

            <h2>Lokasi Sekolah</h2>

            <div class="maps-container">
                <iframe
                    src="https://maps.google.com/maps?q=Ketintang%20Surabaya&t=&z=15&ie=UTF8&iwloc=&output=embed"
                    loading="lazy"
                    allowfullscreen>
                </iframe>
            </div>

        </div>

    </div>

</main>

</body>
</html>