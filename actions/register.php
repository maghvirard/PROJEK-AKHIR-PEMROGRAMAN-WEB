
<?php
session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.html");
    exit;
}

// Mengambil data dari form registrasi
$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");
$password = $_POST["password"] ?? "";
$konfirmasi_password = $_POST["konfirmasi_password"] ?? "";

// Validasi input
if (
    $nama === "" ||
    $email === "" ||
    $no_hp === "" ||
    $password === "" ||
    $konfirmasi_password === ""
) {
    die("Semua kolom wajib diisi.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

if (strlen($password) < 8) {
    die("Password minimal 8 karakter.");
}

if ($password !== $konfirmasi_password) {
    die("Konfirmasi password tidak sesuai.");
}

// Memulai transaksi database
mysqli_begin_transaction($conn);

try {

    // Memeriksa apakah email sudah terdaftar
    $stmt = mysqli_prepare(
        $conn,
        "SELECT id_user FROM users WHERE email = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if ($user) {
        throw new Exception("Email sudah terdaftar.");
    }

    // Mengamankan password
    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    // Menyimpan akun ke tabel users
    $role = "penyewa";
    $status = "aktif";

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO users (nama, email, password, no_hp, role, status)
         VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $nama,
        $email,
        $password_hash,
        $no_hp,
        $role,
        $status
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal membuat akun: " . mysqli_stmt_error($stmt));
    }

    $id_user = mysqli_insert_id($conn);

    mysqli_stmt_close($stmt);

    // Menyimpan data pelanggan ke tabel customers
    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO customers (id_user) VALUES (?)"
    );

    mysqli_stmt_bind_param($stmt, "i", $id_user);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data pelanggan: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // Menyimpan seluruh perubahan
    mysqli_commit($conn);

    header("Location: ../login.php?status=registrasi_berhasil");
    exit;

} catch (Exception $e) {

    mysqli_rollback($conn);

    die("Registrasi gagal: " . htmlspecialchars($e->getMessage()));
}
?>
