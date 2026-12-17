<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/syarat_ketentuan.php");
    exit;
}

$id = (int) ($_POST["id_terms"] ?? 0);
$idAdmin = (int) ($_SESSION["id_user"] ?? 0);

if ($id <= 0 || $idAdmin <= 0) {
    die("Data penghapusan tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci data ketentuan
    $cek = mysqli_prepare(
        $conn,
        "SELECT
            tv.versi,
            tv.status,
            COUNT(bc.id_consent) AS jumlah_persetujuan
         FROM terms_versions tv
         LEFT JOIN booking_consents bc ON bc.id_terms = tv.id_terms
         WHERE tv.id_terms = ?
         GROUP BY tv.id_terms
         FOR UPDATE"
    );

    if (!$cek) {
        throw new Exception("Gagal memeriksa data ketentuan.");
    }

    mysqli_stmt_bind_param($cek, "i", $id);

    if (!mysqli_stmt_execute($cek)) {
        throw new Exception("Gagal mengambil data ketentuan.");
    }

    $hasil = mysqli_stmt_get_result($cek);
    $data = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($cek);

    if (!$data) {
        throw new Exception("Data ketentuan tidak ditemukan.");
    }

    if ($data["status"] === "aktif") {
        throw new Exception(
            "Ketentuan yang sedang aktif tidak boleh dihapus."
        );
    }

    if ((int) $data["jumlah_persetujuan"] > 0) {
        throw new Exception(
            "Ketentuan tidak dapat dihapus karena sudah pernah disetujui penyewa."
        );
    }

    // Hapus ketentuan
    $hapus = mysqli_prepare(
        $conn,
        "DELETE FROM terms_versions WHERE id_terms = ?"
    );

    if (!$hapus) {
        throw new Exception("Gagal menyiapkan penghapusan ketentuan.");
    }

    mysqli_stmt_bind_param($hapus, "i", $id);

    if (!mysqli_stmt_execute($hapus)) {
        throw new Exception("Gagal menghapus ketentuan.");
    }

    if (mysqli_stmt_affected_rows($hapus) !== 1) {
        mysqli_stmt_close($hapus);
        throw new Exception("Data ketentuan tidak berhasil dihapus.");
    }

    mysqli_stmt_close($hapus);

    // Catat aktivitas admin
    $aktivitas = "Menghapus syarat dan ketentuan";
    $detail = "Versi ketentuan yang dihapus: " . $data["versi"];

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
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/syarat_ketentuan.php?status=hapus_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die(htmlspecialchars(
        $e->getMessage(),
        ENT_QUOTES,
        "UTF-8"
    ));
}
?>
