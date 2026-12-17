
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/jam_operasional.php");
    exit;
}

$id = (int) ($_POST["id_jam"] ?? 0);
$jam_buka = $_POST["jam_buka"] ?? "";
$jam_tutup = $_POST["jam_tutup"] ?? "";
$status_buka = $_POST["status_buka"] ?? "";

if (
    $id <= 0 ||
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam_buka) ||
    !preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $jam_tutup) ||
    !in_array($status_buka, ["0", "1"], true)
) {
    die("Data jam operasional tidak valid.");
}

if ($jam_tutup <= $jam_buka) {
    die("Jam tutup harus lebih besar daripada jam buka.");
}

$stmt = mysqli_prepare(
    $conn,
    "UPDATE operating_hours
     SET jam_buka = ?, jam_tutup = ?, status_buka = ?
     WHERE id_jam = ?"
);

mysqli_stmt_bind_param(
    $stmt,
    "ssii",
    $jam_buka,
    $jam_tutup,
    $status_buka,
    $id
);

if (mysqli_stmt_execute($stmt)) {

    $id_admin = $_SESSION["id_user"];
    $aktivitas = "Mengubah jam operasional";
    $detail = "ID Jam Operasional: " . $id;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if ($log) {
        mysqli_stmt_bind_param($log, "iss", $id_admin, $aktivitas, $detail);
        mysqli_stmt_execute($log);
        mysqli_stmt_close($log);
    }

    header("Location: ../admin/jam_operasional.php?status=berhasil");
    exit;

} else {
    die("Gagal memperbarui jam operasional: " . mysqli_error($conn));
}

mysqli_stmt_close($stmt);
