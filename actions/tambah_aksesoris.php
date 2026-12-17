
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$nama = trim($_POST["nama_aksesoris"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");
$harga = (float) ($_POST["harga"] ?? 0);
$stok = filter_var($_POST["stok"] ?? null, FILTER_VALIDATE_INT);

if (
    $nama === "" ||
    mb_strlen($nama) > 100 ||
    !is_numeric($_POST["harga"] ?? null) ||
    $harga < 0 ||
    $stok === false ||
    $stok === null ||
    $stok < 0
) {
    die("Data aksesoris tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $query = "
        INSERT INTO accessories
        (
            nama_aksesori,
            deskripsi,
            harga_sewa,
            stok,
            stok_tersedia,
            status
        )
        VALUES (?, ?, ?, ?, ?, 'tersedia')
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssdii",
        $nama,
        $deskripsi,
        $harga,
        $stok,
        $stok
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    $id_user = (int) $_SESSION["id_user"];
    $aktivitas = "Menambahkan aksesoris";
    $detail = "Aksesoris: " . $nama;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$log) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $log,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($log)) {
        throw new Exception(mysqli_stmt_error($log));
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/aksesoris.php?status=tambah_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menambahkan aksesoris: " . htmlspecialchars($e->getMessage()));
}
