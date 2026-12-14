<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/syarat_ketentuan.php");
    exit;
}

$versi = trim($_POST["versi"] ?? "");
$isiKetentuan = trim($_POST["isi_ketentuan"] ?? "");
$status = trim($_POST["status"] ?? "");
$idAdmin = (int) ($_SESSION["id_user"] ?? 0);

if (
    $versi === "" ||
    strlen($versi) > 20 ||
    $isiKetentuan === "" ||
    !in_array($status, ["aktif", "tidak_aktif"], true) ||
    $idAdmin <= 0
) {
    die("Data syarat dan ketentuan tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Periksa apakah versi sudah digunakan
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_terms FROM terms_versions WHERE versi = ?"
    );

    if (!$cek) {
        throw new Exception("Gagal memeriksa versi ketentuan.");
    }

    mysqli_stmt_bind_param($cek, "s", $versi);
    mysqli_stmt_execute($cek);

    $hasil = mysqli_stmt_get_result($cek);
    $duplikat = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($cek);

    if ($duplikat) {
        throw new Exception("Versi ketentuan tersebut sudah tersedia.");
    }

    // Jika versi baru aktif, nonaktifkan versi aktif sebelumnya
    if ($status === "aktif") {
        $nonaktifkan = mysqli_prepare(
            $conn,
            "UPDATE terms_versions SET status = 'tidak_aktif'
             WHERE status = 'aktif'"
        );

        if (!$nonaktifkan) {
            throw new Exception("Gagal memperbarui status ketentuan lama.");
        }

        if (!mysqli_stmt_execute($nonaktifkan)) {
            throw new Exception("Gagal menonaktifkan ketentuan sebelumnya.");
        }

        mysqli_stmt_close($nonaktifkan);
    }

    // Simpan ketentuan baru
    $simpan = mysqli_prepare(
        $conn,
        "INSERT INTO terms_versions (versi, isi_ketentuan, status)
         VALUES (?, ?, ?)"
    );

    if (!$simpan) {
        throw new Exception("Gagal menyiapkan penyimpanan ketentuan.");
    }

    mysqli_stmt_bind_param(
        $simpan,
        "sss",
        $versi,
        $isiKetentuan,
        $status
    );

    if (!mysqli_stmt_execute($simpan)) {
        throw new Exception("Gagal menyimpan syarat dan ketentuan.");
    }

    $idTermsBaru = mysqli_insert_id($conn);
    mysqli_stmt_close($simpan);

    // Catat aktivitas admin
    $aktivitas = "Menambahkan syarat dan ketentuan";
    $detail = "Menambahkan ketentuan versi " . $versi .
              " dengan status " . $status;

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

    header("Location: ../admin/syarat_ketentuan.php?status=tambah_berhasil");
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
