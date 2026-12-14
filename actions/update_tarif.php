
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/tarif.php");
    exit;
}

$id_tarif = filter_var($_POST["id_tarif"] ?? null, FILTER_VALIDATE_INT);
$harga_per_jam = $_POST["harga_per_jam"] ?? "";
$jumlah_deposit = $_POST["jumlah_deposit"] ?? "";
$status = $_POST["status"] ?? "";

if (
    $id_tarif === false ||
    $id_tarif === null ||
    $id_tarif <= 0 ||
    !is_numeric($harga_per_jam) ||
    !is_numeric($jumlah_deposit) ||
    !is_finite((float)$harga_per_jam) ||
    !is_finite((float)$jumlah_deposit) ||
    (float)$harga_per_jam < 0 ||
    (float)$jumlah_deposit < 0 ||
    !in_array($status, ["aktif", "nonaktif"], true)
) {
    die("Data tarif tidak valid.");
}

$harga_per_jam = (float)$harga_per_jam;
$jumlah_deposit = (float)$jumlah_deposit;

$id_user = (int)($_SESSION["id_user"] ?? 0);

if ($id_user <= 0) {
    die("Sesi administrator tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_tarif FROM category_rates WHERE id_tarif = ? FOR UPDATE"
    );

    if (!$cek) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($cek, "i", $id_tarif);
    mysqli_stmt_execute($cek);

    $hasil = mysqli_stmt_get_result($cek);
    $dataTarif = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($cek);

    if (!$dataTarif) {
        throw new Exception("Data tarif tidak ditemukan.");
    }

    $query = "
        UPDATE category_rates
        SET harga_per_jam = ?,
            jumlah_deposit = ?,
            status = ?
        WHERE id_tarif = ?
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ddsi",
        $harga_per_jam,
        $jumlah_deposit,
        $status,
        $id_tarif
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    $aktivitas = "Mengubah tarif sewa";
    $detail = "ID tarif: " . $id_tarif;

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

    header("Location: ../admin/tarif.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    error_log("Update tarif gagal: " . $e->getMessage());
    die("Gagal memperbarui tarif. Silakan periksa kembali data dan coba lagi.");
}
?>
