
<?php
session_start();
include("config.php");

$error = "";
$success = "";

if (isset($_GET['status']) && $_GET['status'] === 'registrasi_sukses') {
    $success = "Registrasi berhasil! Silakan login menggunakan akun kamu.";
}

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $sql = "SELECT * FROM users WHERE email = ?";
    $stmt = mysqli_prepare($db, $sql);

    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $user = mysqli_fetch_assoc($result);

        if ($user && password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id_user'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['role'] = $user['role'];

            mysqli_stmt_close($stmt);

            if ($user['role'] === 'admin') {
                header("Location: admin/index.php");
                exit;
            } else {
                header("Location: siswa/index.php");
                exit;
            }
        } else {
            $error = "Email atau password salah!";
        }

        mysqli_stmt_close($stmt);
    } else {
        $error = "Terjadi kesalahan. Silakan coba lagi.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - PPDB SMK Coding</title>
    <link rel="stylesheet" href="assets/css/style.css?v=2">
</head>
<body>

    <section class="form-section">
        <div class="form-container">
            <div class="form-heading">
                <h1>Login PPDB</h1>
                <p>Masuk ke akun PPDB SMK Coding</p>
            </div>

            <div style="
                background: #eaf3ff;
                border: 1px solid #c5dcf7;
                border-radius: 10px;
                padding: 16px;
                margin: 20px 0;
            ">
                <h3 style="color: #153e75; margin-bottom: 10px;">
                    Akun Demo Admin
                </h3>

                <p style="margin: 6px 0;">
                    <strong>Email:</strong> admin@smkcoding.sch.id
                </p>

                <p style="margin: 6px 0;">
                    <strong>Password:</strong> admin123
                </p>

                <small style="color: #555;">
                    Data untuk mencoba fitur Admin.
                </small>
            </div>

            <?php if ($success): ?>
                <p style="color: green; text-align: center;">
                    <?php echo htmlspecialchars($success); ?>
                </p>
            <?php endif; ?>

            <?php if ($error): ?>
                <p style="color: red; text-align: center;">
                    <?php echo htmlspecialchars($error); ?>
                </p>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group login-group">
                    <label class="login-label">Email</label>
                    <input
                        type="email"
                        name="email"
                        class="login-input"
                        placeholder="Masukkan email"
                        required
                        style="width: 100%; height: 48px; box-sizing: border-box; padding: 12px 15px; border: 1px solid #d5deeb; border-radius: 9px; font-size: 15px;"
                    >
                </div>

                <div class="form-group login-group">
                    <label class="login-label">Password</label>
                    <input
                        type="password"
                        name="password"
                        class="login-input"
                        placeholder="Masukkan password"
                        required
                        style="width: 100%; height: 48px; box-sizing: border-box; padding: 12px 15px; border: 1px solid #d5deeb; border-radius: 9px; font-size: 15px;"
                    >
                </div>

                <div class="form-actions">
                    <button type="submit" name="login" class="btn-submit">
                        Login
                    </button>
                </div>
            </form>

            <p style="text-align: center; margin-top: 20px;">
                Belum punya akun?
                <a href="registrasi.php">Daftar di sini</a>
            </p>

            <p style="text-align: center;">
                <a href="index.php">Kembali ke Beranda</a>
            </p>
        </div>
    </section>

</body>
</html>
