
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/penyewa.php");
    exit;
}

$id_user = (int)($_POST["id_user"] ?? 0);
$status = $_POST["status"] ?? "";

if ($id_user <= 0 || !in_array($status, ["aktif", "nonaktif"], true)) {
    die("Data perubahan status tidak valid.");
}

// Pastikan akun merupakan penyewa
$stmt = mysqli_prepare($conn, "
    SELECT id_user
    FROM users
    WHERE id_user = ?
      AND role = 'penyewa'
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$penyewa = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$penyewa) {
    die("Data penyewa tidak ditemukan.");
}

// Perbarui status akun penyewa
$stmt = mysqli_prepare($conn, "
    UPDATE users
    SET status = ?
    WHERE id_user = ?
      AND role = 'penyewa'
");

mysqli_stmt_bind_param($stmt, "si", $status, $id_user);

if (!mysqli_stmt_execute($stmt)) {
    die("Gagal memperbarui status penyewa.");
}

mysqli_stmt_close($stmt);

header("Location: ../admin/penyewa.php?status=berhasil");
exit;
?>
