
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/hari_libur.php");
    exit;
}

$tanggal = trim($_POST["tanggal"] ?? "");
$alasan = trim($_POST["alasan"] ?? "");

$formatTanggal = DateTime::createFromFormat("!Y-m-d", $tanggal);

if (
    !$formatTanggal ||
    $formatTanggal->format("Y-m-d") !== $tanggal ||
    $alasan === "" ||
    strlen($alasan) > 1000
) {
    die("Tanggal atau alasan hari libur tidak valid.");
}

$idAdmin = (int) ($_SESSION["id_user"] ?? 0);

if ($idAdmin <= 0) {
    die("Sesi administrator tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_libur FROM closed_dates WHERE tanggal = ? FOR UPDATE"
    );

    if (!$cek) {
        throw new Exception("Gagal memeriksa tanggal hari libur.");
    }

    mysqli_stmt_bind_param($cek, "s", $tanggal);

    if (!mysqli_stmt_execute($cek)) {
        throw new Exception("Gagal memeriksa tanggal hari libur.");
    }

    $hasil = mysqli_stmt_get_result($cek);
    $sudahAda = mysqli_num_rows($hasil) > 0;

    mysqli_stmt_close($cek);

    if ($sudahAda) {
        throw new Exception("Tanggal tersebut sudah terdaftar sebagai hari libur.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO closed_dates (tanggal, alasan) VALUES (?, ?)"
    );

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan penyimpanan hari libur.");
    }

    mysqli_stmt_bind_param($stmt, "ss", $tanggal, $alasan);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan hari libur.");
    }

    mysqli_stmt_close($stmt);

    $aktivitas = "Menambahkan hari libur";
    $detail = "Tanggal: " . $tanggal . ", Alasan: " . $alasan;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$log) {
        throw new Exception("Gagal menyiapkan log aktivitas.");
    }

    mysqli_stmt_bind_param($log, "iss", $idAdmin, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas admin.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/hari_libur.php?status=tambah_berhasil");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    die(htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8"));
}
