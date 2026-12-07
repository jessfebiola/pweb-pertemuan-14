
<?php
session_start();
include("../config.php");

// Proteksi halaman admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// Menghitung jumlah pendaftar berdasarkan status
$total_query = mysqli_query($db, "SELECT COUNT(*) AS total FROM pendaftaran");
$total_siswa = mysqli_fetch_assoc($total_query)['total'];

$menunggu_query = mysqli_query($db, "SELECT COUNT(*) AS total FROM pendaftaran WHERE status = 'Menunggu'");
$menunggu = mysqli_fetch_assoc($menunggu_query)['total'];

$diterima_query = mysqli_query($db, "SELECT COUNT(*) AS total FROM pendaftaran WHERE status = 'Diterima'");
$diterima = mysqli_fetch_assoc($diterima_query)['total'];

$ditolak_query = mysqli_query($db, "SELECT COUNT(*) AS total FROM pendaftaran WHERE status = 'Ditolak'");
$ditolak = mysqli_fetch_assoc($ditolak_query)['total'];

// Mengambil seluruh data pendaftaran
$sql = "SELECT
            p.id_pendaftaran,
            p.id_jurusan,
            s.id_siswa,
            s.nama_lengkap,
            s.foto,
            s.alamat,
            s.jenis_kelamin,
            s.agama,
            s.asal_sekolah,
            p.tanggal_daftar,
            p.status,
            p.catatan_admin,
            j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        ORDER BY p.tanggal_daftar DESC";

$siswa_query = mysqli_query($db, $sql);

if (!$siswa_query) {
    die("Query gagal: " . mysqli_error($db));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - PPDB SMK Coding</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">
    <link rel="stylesheet" href="admin.css?v=4">
    <style>
        .admin-stats {
            grid-template-columns: repeat(4, 1fr);
        }

        .admin-card.menunggu {
            border-left-color: #eab308;
        }

        .admin-card.diterima {
            border-left-color: #22a06b;
        }

        .admin-card.ditolak {
            border-left-color: #dc2626;
        }

        .status-form {
            min-width: 150px;
        }

        .status-form select {
            width: 100%;
            box-sizing: border-box;
            padding: 9px;
            margin-bottom: 8px;
            border: 1px solid #d5deeb;
            border-radius: 7px;
            font-family: Arial, sans-serif;
        }

        .btn-status {
            background: #153e75;
            color: white;
            border: none;
            padding: 9px 13px;
            border-radius: 7px;
            cursor: pointer;
        }

        .btn-status:hover {
            background: #0f2e58;
        }

        .status-label {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            font-weight: bold;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #fff3cd;
            color: #856404;
        }

        .status-diterima {
            background: #d4edda;
            color: #155724;
        }

        .status-ditolak {
            background: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 900px) {
            .admin-stats {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 500px) {
            .admin-stats {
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
            <li><a href="users.php">Manajemen User</a></li>
            <li><a href="../logout.php" class="nav-login">Logout</a></li>
        </ul>
    </div>
</nav>

<main class="admin-dashboard">

    <div class="admin-heading">
        <h1>Dashboard Admin</h1>
        <p>Selamat datang, <?php echo htmlspecialchars($_SESSION['nama']); ?>!</p>
        <div style="margin-top:18px;">
            <a href="laporan-pdf.php"
               style="display:inline-block;background:#153e75;color:#fff;padding:11px 18px;border-radius:8px;text-decoration:none;font-weight:600;"
               target="_blank" rel="noopener">
                Download Laporan PDF
            </a>
        </div>
    </div>

    <?php if (($_GET['status'] ?? '') === 'berhasil'): ?>
        <div class="status-message">
            Status pendaftaran berhasil diperbarui!
        </div>
    <?php elseif (($_GET['status'] ?? '') === 'edit_berhasil'): ?>
        <div class="status-message">
            Data siswa berhasil diperbarui!
        </div>
    <?php elseif (($_GET['status'] ?? '') === 'hapus_berhasil'): ?>
        <div class="status-message">
            Data pendaftaran berhasil dihapus!
        </div>
    <?php elseif (($_GET['status'] ?? '') === 'gagal'): ?>
        <div class="status-message" style="background:#fdeaea;color:#a12626;">
            Terjadi kesalahan. Silakan coba kembali.
        </div>
    <?php endif; ?>

    <!-- Statistik pendaftar -->
    <section class="admin-stats">

        <div class="admin-card">
            <h3>Total Pendaftar</h3>
            <p><?php echo $total_siswa; ?></p>
        </div>

        <div class="admin-card menunggu">
            <h3>Menunggu</h3>
            <p><?php echo $menunggu; ?></p>
        </div>

        <div class="admin-card diterima">
            <h3>Diterima</h3>
            <p><?php echo $diterima; ?></p>
        </div>

        <div class="admin-card ditolak">
            <h3>Ditolak</h3>
            <p><?php echo $ditolak; ?></p>
        </div>

    </section>

    <!-- Tabel pendaftar -->
    <section class="admin-table-section">
        <h2>Data Seluruh Pendaftar</h2>

        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Alamat</th>
                        <th>Jenis Kelamin</th>
                        <th>Agama</th>
                        <th>Asal Sekolah</th>
                        <th>Jurusan</th>
                        <th>Tanggal Daftar</th>
                        <th>Status</th>
                        <th>Ubah Status</th>
                        <th>Kelola</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($siswa_query) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($siswa = mysqli_fetch_assoc($siswa_query)): ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td>
                                    <?php if (!empty($siswa['foto'])): ?>
                                        <a href="../<?php echo htmlspecialchars($siswa['foto']); ?>" target="_blank" rel="noopener">
                                            <img src="../<?php echo htmlspecialchars($siswa['foto']); ?>"
                                                 alt="Pas foto"
                                                 style="width:48px;height:64px;object-fit:cover;border-radius:5px;">
                                        </a>
                                    <?php else: ?>
                                        -
                                    <?php endif; ?>
                                </td>
                                <td><?php echo htmlspecialchars($siswa['nama_lengkap']); ?></td>
                                <td><?php echo htmlspecialchars($siswa['alamat']); ?></td>
                                <td><?php echo htmlspecialchars($siswa['jenis_kelamin']); ?></td>
                                <td><?php echo htmlspecialchars($siswa['agama'] ?? '-'); ?></td>
                                <td><?php echo htmlspecialchars($siswa['asal_sekolah']); ?></td>
                                <td><?php echo htmlspecialchars($siswa['nama_jurusan']); ?></td>
                                <td><?php echo htmlspecialchars($siswa['tanggal_daftar']); ?></td>

                                <td>
                                    <span class="status-label status-<?php echo strtolower($siswa['status']); ?>">
                                        <?php echo htmlspecialchars($siswa['status']); ?>
                                    </span>
                                </td>

                                <td>
                                    <form action="ubah-status.php" method="POST" class="status-form">
                                        <input type="hidden" name="id_pendaftaran"
                                               value="<?php echo $siswa['id_pendaftaran']; ?>">

                                        <select name="status" required>
                                            <option value="Menunggu" <?php echo $siswa['status'] === 'Menunggu' ? 'selected' : ''; ?>>Menunggu</option>
                                            <option value="Diterima" <?php echo $siswa['status'] === 'Diterima' ? 'selected' : ''; ?>>Diterima</option>
                                            <option value="Ditolak" <?php echo $siswa['status'] === 'Ditolak' ? 'selected' : ''; ?>>Ditolak</option>
                                        </select>

                                        <button type="submit" class="btn-status">Simpan Status</button>
                                    </form>
                                </td>

                                <td>
                                    <div class="action-buttons">
                                        <a href="edit-siswa.php?id=<?php echo $siswa['id_pendaftaran']; ?>"
                                           class="btn-edit">Edit</a>

                                        <form action="hapus-pendaftaran.php" method="POST"
                                              onsubmit="return confirm('Yakin ingin menghapus pendaftaran siswa ini?');">
                                            <input type="hidden" name="id_pendaftaran"
                                                   value="<?php echo $siswa['id_pendaftaran']; ?>">
                                            <button type="submit" class="btn-delete">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="12" class="empty-data">
                                Belum ada calon siswa yang mendaftar.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>
