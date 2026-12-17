
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/hari_libur.php");
    exit;
}

$id = (int) ($_POST["id_libur"] ?? 0);

if ($id <= 0) {
    die("ID hari libur tidak valid.");
}

$idAdmin = (int) ($_SESSION["id_user"] ?? 0);

if ($idAdmin <= 0) {
    die("Sesi administrator tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil data hari libur
    $stmt = mysqli_prepare(
        $conn,
        "SELECT tanggal, alasan
         FROM closed_dates
         WHERE id_libur = ?
         FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception("Gagal mengambil data hari libur.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id);
    
    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal membaca data hari libur.");
    }

    $result = mysqli_stmt_get_result($stmt);
    $libur = mysqli_fetch_assoc($result);

    mysqli_stmt_close($stmt);

    if (!$libur) {
        throw new Exception("Data hari libur tidak ditemukan.");
    }

    // Hapus data hari libur
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM closed_dates WHERE id_libur = ?"
    );

    if (!$hapus) {
        throw new Exception("Gagal menyiapkan penghapusan hari libur.");
    }

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (!mysqli_stmt_execute($hapus)) {
        throw new Exception("Gagal menghapus hari libur.");
    }

    mysqli_stmt_close($hapus);

    // Catat aktivitas admin
    $aktivitas = "Menghapus hari libur";
    $detail = "Tanggal: " . $libur["tanggal"]
        . ", Alasan: " . $libur["alasan"];

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$log) {
        throw new Exception("Gagal menyiapkan log aktivitas.");
    }

    mysqli_stmt_bind_param(
        $log,
        "iss",
        $idAdmin,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas admin.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/hari_libur.php?status=hapus_berhasil");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);

    die(htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        "UTF-8"
    ));
}
?>
