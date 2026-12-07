
<?php
include("config.php");

// Data akun admin
$nama = "Admin SMK Coding";
$email = "admin@smkcoding.sch.id";
$password = "admin123";
$role = "admin";

// Cek apakah email sudah terdaftar
$cek = mysqli_prepare(
    $db,
    "SELECT id_user FROM users WHERE email = ?"
);

mysqli_stmt_bind_param($cek, "s", $email);
mysqli_stmt_execute($cek);

$hasil = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($hasil) > 0) {
    die("Akun admin sudah tersedia!");
}

// Enkripsi password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

// Simpan akun admin
$sql = "INSERT INTO users (nama, email, password_hash, role)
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
    echo "Akun admin berhasil dibuat!";
    echo "<br>Email: " . htmlspecialchars($email);
    echo "<br>Password: " . htmlspecialchars($password);
} else {
    echo "Gagal membuat akun admin: " . mysqli_error($db);
}

mysqli_stmt_close($stmt);
mysqli_stmt_close($cek);
?>
