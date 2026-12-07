
<?php
include("config.php");

$error = "";

if (isset($_POST['register'])) {
    $nama = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $konfirmasi = $_POST['konfirmasi_password'];

    if ($password !== $konfirmasi) {
        $error = "Konfirmasi password tidak sesuai!";
    } elseif (strlen($password) < 8) {
        $error = "Password minimal 8 karakter!";
    } else {
        $cek = mysqli_prepare(
            $db,
            "SELECT id_user FROM users WHERE email = ?"
        );

        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        $hasil = mysqli_stmt_get_result($cek);

        if (mysqli_num_rows($hasil) > 0) {
            $error = "Email sudah terdaftar!";
        } else {
            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "siswa";

            $sql = "INSERT INTO users
                    (nama, email, password_hash, role)
                    VALUES (?, ?, ?, ?)";

            $stmt = mysqli_prepare($db, $sql);

            mysqli_stmt_bind_param(
                $stmt,
                "ssss",
                $nama,
                $email,
                $password_hash,
                $role
            );

            if (mysqli_stmt_execute($stmt)) {
                header("Location: login.php?status=registrasi_sukses");
                exit;
            } else {
                $error = "Registrasi gagal. Silakan coba lagi.";
            }

            mysqli_stmt_close($stmt);
        }

        mysqli_stmt_close($cek);
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - PPDB SMK Coding</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <section class="form-section">
        <div class="form-container">

            <div class="form-heading">
                <h1>Registrasi Akun</h1>
                <p>Buat akun untuk memulai pendaftaran PPDB SMK Coding</p>
            </div>

            <?php if ($error): ?>
                <p style="color: red; text-align: center; margin-bottom: 20px;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="registrasi.php">

                <div class="form-group login-group">
                    <label class="login-label">Nama Lengkap</label>
                    <input
                        type="text"
                        name="nama"
                        class="login-input"
                        placeholder="Masukkan nama lengkap"
                        required
                        value="<?php echo htmlspecialchars($_POST['nama'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group login-group">
                    <label class="login-label">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="login-input"
                        placeholder="Masukkan email"
                        required
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    >
                </div>

                <div class="form-group login-group">
                    <label class="login-label">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="login-input"
                        placeholder="Minimal 8 karakter"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-group login-group">
                    <label class="login-label">Konfirmasi Password</label>
                    <input
                        type="password"
                        name="konfirmasi_password"
                        class="login-input"
                        placeholder="Masukkan ulang password"
                        minlength="8"
                        required
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" name="register" class="btn-submit">
                        Daftar Akun
                    </button>
                </div>

            </form>

            <p style="text-align: center; margin-top: 20px;">
                Sudah punya akun?
                <a href="login.php">Login di sini</a>
            </p>

            <p style="text-align: center;">
                <a href="index.php">Kembali ke Beranda</a>
            </p>

        </div>
    </section>

</body>
</html>
