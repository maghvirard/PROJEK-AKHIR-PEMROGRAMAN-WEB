<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/syarat_ketentuan.php");
    exit;
}

$id = (int) ($_POST["id_terms"] ?? 0);
$versi = trim($_POST["versi"] ?? "");
$isi = trim($_POST["isi_ketentuan"] ?? "");
$status = $_POST["status"] ?? "";

$idAdmin = (int) ($_SESSION["id_user"] ?? 0);

if (
    $id <= 0 ||
    $versi === "" ||
    strlen($versi) > 20 ||
    $isi === "" ||
    !in_array($status, ["aktif", "tidak_aktif"], true) ||
    $idAdmin <= 0
) {
    die("Data perubahan syarat dan ketentuan tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci data ketentuan
    $cek = mysqli_prepare(
        $conn,
        "SELECT
            tv.versi,
            tv.isi_ketentuan,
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
    $dataLama = mysqli_fetch_assoc($hasil);
    mysqli_stmt_close($cek);

    if (!$dataLama) {
        throw new Exception("Data ketentuan tidak ditemukan.");
    }

    $pernahDisetujui = (int) $dataLama["jumlah_persetujuan"] > 0;

    // Kunci versi dan isi jika sudah pernah disetujui
    if ($pernahDisetujui) {
        if (
            $versi !== $dataLama["versi"] ||
            $isi !== $dataLama["isi_ketentuan"]
        ) {
            throw new Exception(
                "Versi dan isi ketentuan tidak dapat diubah karena sudah pernah disetujui penyewa."
            );
        }

        $versi = $dataLama["versi"];
        $isi = $dataLama["isi_ketentuan"];
    }

    // Periksa nomor versi agar tidak duplikat
    $cekVersi = mysqli_prepare(
        $conn,
        "SELECT id_terms FROM terms_versions
         WHERE versi = ? AND id_terms <> ?
         LIMIT 1"
    );

    if (!$cekVersi) {
        throw new Exception("Gagal memeriksa nomor versi.");
    }

    mysqli_stmt_bind_param($cekVersi, "si", $versi, $id);

    if (!mysqli_stmt_execute($cekVersi)) {
        throw new Exception("Gagal memeriksa nomor versi.");
    }

    $hasilVersi = mysqli_stmt_get_result($cekVersi);

    if (mysqli_num_rows($hasilVersi) > 0) {
        mysqli_stmt_close($cekVersi);
        throw new Exception("Nomor versi tersebut sudah digunakan.");
    }

    mysqli_stmt_close($cekVersi);

    // Jika versi dipilih aktif, nonaktifkan versi aktif sebelumnya
    if ($status === "aktif") {
        $nonaktif = mysqli_prepare(
            $conn,
            "UPDATE terms_versions
             SET status = 'tidak_aktif'
             WHERE status = 'aktif' AND id_terms <> ?"
        );

        if (!$nonaktif) {
            throw new Exception("Gagal menyiapkan perubahan status.");
        }

        mysqli_stmt_bind_param($nonaktif, "i", $id);

        if (!mysqli_stmt_execute($nonaktif)) {
            throw new Exception("Gagal menonaktifkan versi sebelumnya.");
        }

        mysqli_stmt_close($nonaktif);
    }

    // Perbarui data ketentuan
    $update = mysqli_prepare(
        $conn,
        "UPDATE terms_versions
         SET versi = ?, isi_ketentuan = ?, status = ?
         WHERE id_terms = ?"
    );

    if (!$update) {
        throw new Exception("Gagal menyiapkan perubahan ketentuan.");
    }

    mysqli_stmt_bind_param(
        $update,
        "sssi",
        $versi,
        $isi,
        $status,
        $id
    );

    if (!mysqli_stmt_execute($update)) {
        throw new Exception("Gagal memperbarui ketentuan.");
    }

    mysqli_stmt_close($update);

    // Catat aktivitas admin
    $aktivitas = "Memperbarui syarat dan ketentuan";
    $detail = "Versi ketentuan: " . $versi .
              ", status: " . $status;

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

    header("Location: ../admin/syarat_ketentuan.php?status=update_berhasil");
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
