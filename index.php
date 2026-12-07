
<?php
session_start();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PPDB Online | SMK Coding</title>
    <link rel="stylesheet" href="assets/css/style.css?v=3">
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


    <header class="hero">
        <div class="container hero-content">

            <div class="hero-label">
                Penerimaan Peserta Didik Baru
            </div>

            <h1>Mulai Langkah Masa Depanmu Bersama SMK Coding</h1>

            <p>
                Bergabunglah bersama kami untuk mengembangkan
                keterampilan, kreativitas, dan kemampuan teknologi
                dalam mempersiapkan masa depan yang lebih baik.
            </p>

            <?php if (!isset($_SESSION['user_id'])): ?>

                <a href="registrasi.php" class="btn btn-primary">
                    Daftar Sekarang →
                </a>

                <a href="jurusan.php" class="btn btn-outline">
                    Pelajari Lebih Lanjut
                </a>

            <?php elseif ($_SESSION['role'] === 'siswa'): ?>

                <a href="siswa/index.php" class="btn btn-primary">
                    Dashboard Saya →
                </a>

                <a href="jurusan.php" class="btn btn-outline">
                    Lihat Jurusan
                </a>

            <?php else: ?>

                <a href="admin/index.php" class="btn btn-primary">
                    Dashboard Admin →
                </a>

                <a href="jurusan.php" class="btn btn-outline">
                    Lihat Jurusan
                </a>

            <?php endif; ?>

        </div>
    </header>


    <section class="section" id="informasi">
        <div class="container">

            <div class="section-title">
                <h2>Informasi Pendaftaran</h2>
                <p>
                    Kenali proses pendaftaran dan informasi
                    program keahlian di SMK Coding.
                </p>
            </div>

            <div class="cards">

                <div class="card">
                    <div class="card-icon">📝</div>
                    <h3>Pendaftaran Mudah</h3>
                    <p>
                        Buat akun dan isi formulir pendaftaran
                        secara online dengan data diri yang lengkap
                        dan benar.
                    </p>
                    <a href="registrasi.php">Daftar Sekarang →</a>
                </div>

                <div class="card">
                    <div class="card-icon">💻</div>
                    <h3>Program Keahlian</h3>
                    <p>
                        Kenali berbagai program keahlian di bidang
                        teknologi, perangkat lunak, dan kecerdasan
                        artifisial.
                    </p>
                    <a href="jurusan.php">Lihat Jurusan →</a>
                </div>

                <div class="card">
                    <div class="card-icon">🎓</div>
                    <h3>Pantau Hasil Seleksi</h3>
                    <p>
                        Login ke akun siswa untuk melihat informasi
                        pendaftaran dan memantau hasil seleksi PPDB.
                    </p>
                    <a href="login.php">Login Siswa →</a>
                </div>

            </div>
        </div>
    </section>


    <section class="section">
        <div class="container">

            <div class="section-title">
                <h2>Informasi Lebih Lanjut</h2>
                <p>
                    Temukan informasi mengenai sekolah dan
                    hubungi kami jika memiliki pertanyaan.
                </p>
            </div>

            <div class="cards">

                <div class="card">
                    <div class="card-icon">📍</div>
                    <h3>Lokasi Sekolah</h3>
                    <p>
                        Lihat informasi alamat dan lokasi
                        SMK Coding melalui Google Maps.
                    </p>
                    <a href="kontak.php">Lihat Lokasi →</a>
                </div>

                <div class="card">
                    <div class="card-icon">📞</div>
                    <h3>Hubungi Kami</h3>
                    <p>
                        Temukan informasi kontak sekolah
                        untuk pertanyaan seputar PPDB.
                    </p>
                    <a href="kontak.php">Informasi Kontak →</a>
                </div>

                <div class="card">
                    <div class="card-icon">📚</div>
                    <h3>Informasi Jurusan</h3>
                    <p>
                        Pelajari program Informatika, RPL,
                        dan RKA sebelum memilih jurusan.
                    </p>
                    <a href="jurusan.php">Pelajari Jurusan →</a>
                </div>

            </div>
        </div>
    </section>


    <footer class="footer">
        <p>&copy; 2026 SMK Coding. Pendaftaran Siswa Baru.</p>
    </footer>

</body>
</html>
