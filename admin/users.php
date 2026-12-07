<?php
session_start();
require_once("../config.php");

// Halaman ini hanya dapat diakses oleh Admin.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

if (empty($_SESSION['csrf_users'])) {
    $_SESSION['csrf_users'] = bin2hex(random_bytes(32));
}

$pesan = "";
$jenis_pesan = "success";
$edit_user = null;

// Ambil data untuk form edit.
if (isset($_GET['edit'])) {
    $id_edit = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
    if ($id_edit) {
        $stmt = mysqli_prepare($db, "SELECT id_user, nama, email, role FROM users WHERE id_user = ?");
        mysqli_stmt_bind_param($stmt, "i", $id_edit);
        mysqli_stmt_execute($stmt);
        $edit_user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);
        if (!$edit_user) {
            $pesan = "Akun yang akan diedit tidak ditemukan.";
            $jenis_pesan = "error";
        }
    }
}

// Proses tambah, ubah, dan hapus akun.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_users'], $token)) {
        $pesan = "Permintaan tidak valid. Muat ulang halaman dan coba lagi.";
        $jenis_pesan = "error";
    } else {
        $aksi = $_POST['aksi'] ?? '';

        if ($aksi === 'tambah' || $aksi === 'ubah') {
            $nama = trim($_POST['nama'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $role = $_POST['role'] ?? 'siswa';
            $password_baru = $_POST['password'] ?? '';
            $id_user = (int)($_POST['id_user'] ?? 0);

            if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $pesan = "Nama wajib diisi dan alamat email harus valid.";
                $jenis_pesan = "error";
            } elseif (!in_array($role, ['admin', 'siswa'], true)) {
                $pesan = "Role yang dipilih tidak valid.";
                $jenis_pesan = "error";
            } elseif ($aksi === 'tambah' && strlen($password_baru) < 8) {
                $pesan = "Password akun baru minimal 8 karakter.";
                $jenis_pesan = "error";
            } elseif ($aksi === 'ubah' && $id_user <= 0) {
                $pesan = "ID akun tidak valid.";
                $jenis_pesan = "error";
            } else {
                // Pastikan email tidak dipakai akun lain.
                $cek = mysqli_prepare($db, "SELECT id_user FROM users WHERE email = ? AND id_user <> ?");
                $id_pengecualian = $aksi === 'ubah' ? $id_user : 0;
                mysqli_stmt_bind_param($cek, "si", $email, $id_pengecualian);
                mysqli_stmt_execute($cek);
                $email_dipakai = mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0;
                mysqli_stmt_close($cek);

                if ($email_dipakai) {
                    $pesan = "Email tersebut sudah digunakan oleh akun lain.";
                    $jenis_pesan = "error";
                } else {
                    // Akun yang sedang dipakai tidak boleh mengubah role dirinya sendiri.
                    if ($aksi === 'ubah' && $id_user === (int)$_SESSION['user_id']) {
                        $role = 'admin';
                    }

                    if ($aksi === 'tambah') {
                        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
                        $stmt = mysqli_prepare($db, "INSERT INTO users (nama, email, password_hash, role) VALUES (?, ?, ?, ?)");
                        mysqli_stmt_bind_param($stmt, "ssss", $nama, $email, $hash, $role);
                        $ok = mysqli_stmt_execute($stmt);
                        mysqli_stmt_close($stmt);
                        $pesan = $ok ? "Akun pengguna berhasil ditambahkan." : "Akun gagal ditambahkan.";
                        $jenis_pesan = $ok ? "success" : "error";
                    } else {
                        // Cek role lama agar jumlah admin tidak menjadi nol.
                        $cek_role = mysqli_prepare($db, "SELECT role FROM users WHERE id_user = ?");
                        mysqli_stmt_bind_param($cek_role, "i", $id_user);
                        mysqli_stmt_execute($cek_role);
                        $akun_lama = mysqli_fetch_assoc(mysqli_stmt_get_result($cek_role));
                        mysqli_stmt_close($cek_role);

                        if (!$akun_lama) {
                            $pesan = "Akun tidak ditemukan.";
                            $jenis_pesan = "error";
                        } else {
                            $admin_tersisa = true;
                            if ($akun_lama['role'] === 'admin' && $role !== 'admin') {
                                $q_admin = mysqli_query($db, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'admin'");
                                $jumlah_admin = (int)mysqli_fetch_assoc($q_admin)['jumlah'];
                                $admin_tersisa = $jumlah_admin > 1;
                            }

                            if (!$admin_tersisa) {
                                $pesan = "Role admin terakhir tidak dapat diubah menjadi siswa.";
                                $jenis_pesan = "error";
                            } else {
                                if ($password_baru !== '') {
                                    if (strlen($password_baru) < 8) {
                                        $pesan = "Password baru minimal 8 karakter.";
                                        $jenis_pesan = "error";
                                    } else {
                                        $hash = password_hash($password_baru, PASSWORD_DEFAULT);
                                        $stmt = mysqli_prepare($db, "UPDATE users SET nama = ?, email = ?, password_hash = ?, role = ? WHERE id_user = ?");
                                        mysqli_stmt_bind_param($stmt, "ssssi", $nama, $email, $hash, $role, $id_user);
                                        $ok = mysqli_stmt_execute($stmt);
                                        mysqli_stmt_close($stmt);
                                        $pesan = $ok ? "Data akun berhasil diperbarui." : "Data akun gagal diperbarui.";
                                        $jenis_pesan = $ok ? "success" : "error";
                                    }
                                } else {
                                    $stmt = mysqli_prepare($db, "UPDATE users SET nama = ?, email = ?, role = ? WHERE id_user = ?");
                                    mysqli_stmt_bind_param($stmt, "sssi", $nama, $email, $role, $id_user);
                                    $ok = mysqli_stmt_execute($stmt);
                                    mysqli_stmt_close($stmt);
                                    $pesan = $ok ? "Data akun berhasil diperbarui." : "Data akun gagal diperbarui.";
                                    $jenis_pesan = $ok ? "success" : "error";
                                }
                            }
                        }
                    }
                }
            }
            $edit_user = null;
        } elseif ($aksi === 'hapus') {
            $id_hapus = (int)($_POST['id_user'] ?? 0);
            if ($id_hapus <= 0 || $id_hapus === (int)$_SESSION['user_id']) {
                $pesan = "Akun yang sedang digunakan tidak dapat dihapus.";
                $jenis_pesan = "error";
            } else {
                $cek = mysqli_prepare($db, "SELECT role FROM users WHERE id_user = ?");
                mysqli_stmt_bind_param($cek, "i", $id_hapus);
                mysqli_stmt_execute($cek);
                $akun = mysqli_fetch_assoc(mysqli_stmt_get_result($cek));
                mysqli_stmt_close($cek);

                if (!$akun) {
                    $pesan = "Akun tidak ditemukan.";
                    $jenis_pesan = "error";
                } else {
                    $boleh_hapus = true;
                    if ($akun['role'] === 'admin') {
                        $q_admin = mysqli_query($db, "SELECT COUNT(*) AS jumlah FROM users WHERE role = 'admin'");
                        $boleh_hapus = (int)mysqli_fetch_assoc($q_admin)['jumlah'] > 1;
                    }

                    if (!$boleh_hapus) {
                        $pesan = "Admin terakhir tidak dapat dihapus.";
                        $jenis_pesan = "error";
                    } else {
                        $stmt = mysqli_prepare($db, "DELETE FROM users WHERE id_user = ?");
                        mysqli_stmt_bind_param($stmt, "i", $id_hapus);
                        $ok = mysqli_stmt_execute($stmt);
                        $errno = mysqli_stmt_errno($stmt);
                        mysqli_stmt_close($stmt);

                        if ($ok) {
                            $pesan = "Akun berhasil dihapus.";
                            $jenis_pesan = "success";
                        } elseif ($errno === 1451) {
                            $pesan = "Akun tidak dapat dihapus karena masih terhubung dengan data siswa atau pendaftaran. Data terkait perlu dikelola terlebih dahulu.";
                            $jenis_pesan = "error";
                        } else {
                            $pesan = "Akun gagal dihapus. Periksa kembali database.";
                            $jenis_pesan = "error";
                        }
                    }
                }
            }
        }
    }
}

// Ambil daftar akun.
$daftar = mysqli_query($db, "SELECT id_user, nama, email, role FROM users ORDER BY id_user DESC");
if (!$daftar) {
    die("Gagal mengambil data pengguna: " . htmlspecialchars(mysqli_error($db)));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen User - PPDB SMK Coding</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">
    <link rel="stylesheet" href="admin.css?v=5">
    <style>
        .user-page{max-width:1200px;margin:45px auto;padding:0 20px}
        .user-panel{background:#fff;padding:25px;border-radius:14px;box-shadow:0 4px 15px rgba(0,0,0,.06);margin-bottom:25px}
        .user-panel h2{color:#153e75;margin:0 0 18px}
        .user-form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
        .user-field label{display:block;font-weight:600;color:#344054;margin-bottom:7px}
        .user-field input,.user-field select{width:100%;box-sizing:border-box;padding:11px 12px;border:1px solid #d5deeb;border-radius:8px;font:inherit}
        .user-actions{display:flex;gap:10px;align-items:center;margin-top:18px;flex-wrap:wrap}
        .user-btn{border:0;border-radius:8px;padding:10px 16px;background:#153e75;color:#fff;text-decoration:none;font-weight:600;cursor:pointer}
        .user-btn.secondary{background:#eaf3ff;color:#153e75}
        .user-btn.danger{background:#b42318}
        .role-pill{display:inline-block;padding:5px 10px;border-radius:20px;font-size:12px;font-weight:700}
        .role-admin{background:#eaf3ff;color:#153e75}.role-siswa{background:#e8f5e9;color:#256029}
        .user-alert{padding:12px 15px;border-radius:8px;margin-bottom:20px}
        .user-alert.success{background:#e8f5e9;color:#256029}.user-alert.error{background:#fdeaea;color:#a12626}
        .user-table{width:100%;border-collapse:collapse;min-width:700px}
        .user-table th,.user-table td{padding:13px 12px;border-bottom:1px solid #edf0f5;text-align:left}
        .user-table th{background:#f4f7fc;color:#153e75}
        .user-table td{color:#4a5568}
        .user-table tr:hover{background:#f8faff}
        @media(max-width:650px){.user-form-grid{grid-template-columns:1fr}.user-panel{padding:18px}}
    </style>
</head>
<body>
<nav class="navbar">
    <div class="container nav-content">
        <div class="logo">SMK <span>CODING.</span></div>
        <ul class="nav-links">
            <li><a href="index.php">Dashboard</a></li>
            <li><a href="../logout.php" class="nav-login">Logout</a></li>
        </ul>
    </div>
</nav>

<main class="user-page">
    <div class="admin-heading">
        <h1>Manajemen User</h1>
        <p>Kelola akun Admin dan Siswa yang terdaftar pada website PPDB.</p>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="user-alert <?php echo $jenis_pesan === 'success' ? 'success' : 'error'; ?>">
            <?php echo htmlspecialchars($pesan); ?>
        </div>
    <?php endif; ?>

    <section class="user-panel">
        <h2><?php echo $edit_user ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna'; ?></h2>
        <form method="POST" action="users.php">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_users']); ?>">
            <input type="hidden" name="aksi" value="<?php echo $edit_user ? 'ubah' : 'tambah'; ?>">
            <?php if ($edit_user): ?>
                <input type="hidden" name="id_user" value="<?php echo (int)$edit_user['id_user']; ?>">
            <?php endif; ?>

            <div class="user-form-grid">
                <div class="user-field">
                    <label for="nama">Nama</label>
                    <input id="nama" name="nama" type="text" required maxlength="100"
                           value="<?php echo htmlspecialchars($edit_user['nama'] ?? ''); ?>">
                </div>
                <div class="user-field">
                    <label for="email">Email</label>
                    <input id="email" name="email" type="email" required maxlength="150"
                           value="<?php echo htmlspecialchars($edit_user['email'] ?? ''); ?>">
                </div>
                <div class="user-field">
                    <label for="password"><?php echo $edit_user ? 'Password Baru (opsional)' : 'Password'; ?></label>
                    <input id="password" name="password" type="password" minlength="8"
                           <?php echo $edit_user ? '' : 'required'; ?>
                           placeholder="<?php echo $edit_user ? 'Kosongkan jika tidak diganti' : 'Minimal 8 karakter'; ?>">
                </div>
                <div class="user-field">
                    <label for="role">Role / Hak Akses</label>
                    <select id="role" name="role" required>
                        <option value="siswa" <?php echo (($edit_user['role'] ?? 'siswa') === 'siswa') ? 'selected' : ''; ?>>Siswa</option>
                        <option value="admin" <?php echo (($edit_user['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin</option>
                    </select>
                    <?php if ($edit_user && (int)$edit_user['id_user'] === (int)$_SESSION['user_id']): ?>
                        <small style="color:#718096">Role akun yang sedang digunakan tetap Admin.</small>
                    <?php endif; ?>
                </div>
            </div>

            <div class="user-actions">
                <button class="user-btn" type="submit"><?php echo $edit_user ? 'Simpan Perubahan' : 'Tambah User'; ?></button>
                <?php if ($edit_user): ?>
                    <a class="user-btn secondary" href="users.php">Batal Edit</a>
                <?php endif; ?>
            </div>
        </form>
    </section>

    <section class="user-panel">
        <h2>Daftar Pengguna</h2>
        <div class="table-responsive">
            <table class="user-table">
                <thead><tr><th>No.</th><th>Nama</th><th>Email</th><th>Role</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php if (mysqli_num_rows($daftar) > 0): $no = 1; ?>
                    <?php while ($u = mysqli_fetch_assoc($daftar)): ?>
                    <tr>
                        <td><?php echo $no++; ?></td>
                        <td><?php echo htmlspecialchars($u['nama']); ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><span class="role-pill role-<?php echo htmlspecialchars($u['role']); ?>"><?php echo ucfirst(htmlspecialchars($u['role'])); ?></span></td>
                        <td>
                            <div class="action-buttons">
                                <a class="btn-edit" href="users.php?edit=<?php echo (int)$u['id_user']; ?>">Edit</a>
                                <?php if ((int)$u['id_user'] !== (int)$_SESSION['user_id']): ?>
                                <form method="POST" action="users.php" onsubmit="return confirm('Yakin ingin menghapus akun ini?');">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_users']); ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <input type="hidden" name="id_user" value="<?php echo (int)$u['id_user']; ?>">
                                    <button type="submit" class="btn-delete">Hapus</button>
                                </form>
                                <?php else: ?>
                                    <small style="color:#718096">Akun aktif</small>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="5" class="empty-data">Belum ada pengguna.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>
</body>
</html>
