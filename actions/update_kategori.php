<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/kategori.php");
    exit;
}

$id_kategori = (int) ($_POST["id_kategori"] ?? 0);
$nama_kategori = trim($_POST["nama_kategori"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if ($id_kategori <= 0 || $nama_kategori === "" || strlen($nama_kategori) > 100) {
    die("Data kategori tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_kategori FROM bike_categories
         WHERE id_kategori = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($cek, "i", $id_kategori);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) === 0) {
        throw new Exception("Kategori tidak ditemukan.");
    }

    mysqli_stmt_close($cek);

    $cekNama = mysqli_prepare(
        $conn,
        "SELECT id_kategori FROM bike_categories
         WHERE nama_kategori = ? AND id_kategori != ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cekNama, "si", $nama_kategori, $id_kategori);
    mysqli_stmt_execute($cekNama);
    $hasilNama = mysqli_stmt_get_result($cekNama);

    if (mysqli_num_rows($hasilNama) > 0) {
        throw new Exception("Nama kategori sudah digunakan.");
    }

    mysqli_stmt_close($cekNama);

    $stmt = mysqli_prepare(
        $conn,
        "UPDATE bike_categories
         SET nama_kategori = ?, deskripsi = ?
         WHERE id_kategori = ?"
    );

    mysqli_stmt_bind_param($stmt, "ssi", $nama_kategori, $deskripsi, $id_kategori);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui kategori.");
    }

    mysqli_stmt_close($stmt);

    $id_user = (int) ($_SESSION["id_user"] ?? 0);
    $aktivitas = "Mengubah kategori sepeda";
    $detail = "Admin mengubah kategori menjadi " . $nama_kategori;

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

    header("Location: ../admin/kategori.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal mengubah kategori: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8"));
}
?>
