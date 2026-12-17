
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/sepeda.php");
    exit;
}

$id_sepeda = (int) ($_POST["id_sepeda"] ?? 0);

if ($id_sepeda <= 0) {
    die("ID sepeda tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Periksa apakah sepeda memiliki riwayat pemesanan
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_booking_item
         FROM booking_items
         WHERE id_sepeda = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cek, "i", $id_sepeda);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        throw new Exception(
            "Sepeda tidak dapat dihapus karena sudah memiliki riwayat pemesanan."
        );
    }

    mysqli_stmt_close($cek);

    // Ambil kode sepeda untuk catatan aktivitas
    $ambil = mysqli_prepare(
        $conn,
        "SELECT kode_sepeda, nama_sepeda
         FROM bikes
         WHERE id_sepeda = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($ambil, "i", $id_sepeda);
    mysqli_stmt_execute($ambil);
    $hasilSepeda = mysqli_stmt_get_result($ambil);
    $sepeda = mysqli_fetch_assoc($hasilSepeda);

    mysqli_stmt_close($ambil);

    if (!$sepeda) {
        throw new Exception("Data sepeda tidak ditemukan.");
    }

    // Hapus data sepeda
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM bikes WHERE id_sepeda = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id_sepeda);

    if (!mysqli_stmt_execute($hapus)) {
        throw new Exception("Gagal menghapus data sepeda.");
    }

    mysqli_stmt_close($hapus);

    // Catat aktivitas admin
    $id_user = $_SESSION["id_user"];
    $aktivitas = "Menghapus data sepeda";
    $detail = "Admin menghapus sepeda " .
              $sepeda["kode_sepeda"] . " - " . $sepeda["nama_sepeda"];

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param($log, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/sepeda.php?status=hapus_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menghapus sepeda: " . htmlspecialchars($e->getMessage()));
}
?>
