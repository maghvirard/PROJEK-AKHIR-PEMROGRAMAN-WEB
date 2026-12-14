
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/kategori.php");
    exit;
}

$id_kategori = (int) ($_POST["id_kategori"] ?? 0);

if ($id_kategori <= 0) {
    die("ID kategori tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci data kategori
    $ambil = mysqli_prepare(
        $conn,
        "SELECT nama_kategori
         FROM bike_categories
         WHERE id_kategori = ?
         LIMIT 1
         FOR UPDATE"
    );

    mysqli_stmt_bind_param($ambil, "i", $id_kategori);
    mysqli_stmt_execute($ambil);

    $hasil = mysqli_stmt_get_result($ambil);
    $kategori = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($ambil);

    if (!$kategori) {
        throw new Exception("Kategori tidak ditemukan.");
    }

    // Periksa apakah kategori masih digunakan sepeda
    $cekSepeda = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM bikes
         WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($cekSepeda, "i", $id_kategori);
    mysqli_stmt_execute($cekSepeda);

    $hasilSepeda = mysqli_stmt_get_result($cekSepeda);
    $dataSepeda = mysqli_fetch_assoc($hasilSepeda);

    mysqli_stmt_close($cekSepeda);

    if ((int) $dataSepeda["total"] > 0) {
        throw new Exception(
            "Kategori tidak dapat dihapus karena masih digunakan oleh sepeda."
        );
    }

    // Periksa apakah kategori masih memiliki tarif
    $cekTarif = mysqli_prepare(
        $conn,
        "SELECT COUNT(*) AS total
         FROM category_rates
         WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($cekTarif, "i", $id_kategori);
    mysqli_stmt_execute($cekTarif);

    $hasilTarif = mysqli_stmt_get_result($cekTarif);
    $dataTarif = mysqli_fetch_assoc($hasilTarif);

    mysqli_stmt_close($cekTarif);

    if ((int) $dataTarif["total"] > 0) {
        throw new Exception(
            "Kategori tidak dapat dihapus karena masih memiliki data tarif."
        );
    }

    // Hapus kategori
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM bike_categories
         WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($hapus, "i", $id_kategori);

    if (!mysqli_stmt_execute($hapus)) {
        throw new Exception("Gagal menghapus kategori.");
    }

    mysqli_stmt_close($hapus);

    // Catat aktivitas admin
    $id_user = (int) $_SESSION["id_user"];
    $aktivitas = "Menghapus kategori sepeda";
    $detail = "Admin menghapus kategori " . $kategori["nama_kategori"];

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

    header("Location: ../admin/kategori.php?status=hapus_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die(
        "Gagal menghapus kategori: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
