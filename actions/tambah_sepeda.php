<?php
require_once "../includes/auth.php";
require_once "../config/database.php";
require_once "../includes/cloudinary.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/sepeda.php");
    exit;
}

$kode_sepeda = trim($_POST["kode_sepeda"] ?? "");
$nama_sepeda = trim($_POST["nama_sepeda"] ?? "");
$merek = trim($_POST["merek"] ?? "");
$id_kategori = (int) ($_POST["id_kategori"] ?? 0);
$kondisi = trim($_POST["kondisi"] ?? "");
$status = trim($_POST["status"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if (
    $kode_sepeda === "" ||
    $nama_sepeda === "" ||
    $merek === "" ||
    $id_kategori <= 0 ||
    !in_array($kondisi, ["baik", "perawatan", "rusak"], true) ||
    !in_array($status, ["tersedia", "nonaktif"], true)
) {
    die("Data sepeda tidak valid. Silakan periksa kembali form.");
}

$foto = null;

mysqli_begin_transaction($conn);

try {
    // Periksa kode sepeda
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_sepeda FROM bikes WHERE kode_sepeda = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($cek, "s", $kode_sepeda);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);

    if (mysqli_num_rows($hasil) > 0) {
        throw new Exception("Kode sepeda sudah digunakan.");
    }

    mysqli_stmt_close($cek);

    // Periksa kategori
    $cekKategori = mysqli_prepare(
        $conn,
        "SELECT id_kategori FROM bike_categories WHERE id_kategori = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($cekKategori, "i", $id_kategori);
    mysqli_stmt_execute($cekKategori);
    $hasilKategori = mysqli_stmt_get_result($cekKategori);

    if (mysqli_num_rows($hasilKategori) === 0) {
        throw new Exception("Kategori sepeda tidak ditemukan.");
    }

    mysqli_stmt_close($cekKategori);

    // Upload foto ke Cloudinary jika ada
    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
            throw new Exception(
                "Foto gagal diunggah. Periksa ukuran dan file foto."
            );
        }

        if ($_FILES["foto"]["size"] > 5 * 1024 * 1024) {
            throw new Exception("Ukuran foto maksimal 5 MB.");
        }

        $tmpFile = $_FILES["foto"]["tmp_name"];

        if (!is_uploaded_file($tmpFile)) {
            throw new Exception("File foto tidak valid.");
        }

        $mime = mime_content_type($tmpFile);

        $ekstensiDiizinkan = [
            "image/jpeg",
            "image/png",
            "image/webp"
        ];

        if (
            !in_array($mime, $ekstensiDiizinkan, true) ||
            getimagesize($tmpFile) === false
        ) {
            throw new Exception(
                "Format foto harus JPG, PNG, atau WEBP."
            );
        }

        $foto = unggahFotoCloudinary($tmpFile);
    }

    // Simpan data sepeda
    $query = "
        INSERT INTO bikes
        (
            id_kategori,
            kode_sepeda,
            nama_sepeda,
            merek,
            kondisi,
            status,
            foto,
            deskripsi
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param(
        $stmt,
        "isssssss",
        $id_kategori,
        $kode_sepeda,
        $nama_sepeda,
        $merek,
        $kondisi,
        $status,
        $foto,
        $deskripsi
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $id_user = (int) $_SESSION["id_user"];
    $aktivitas = "Menambahkan sepeda";
    $detail = "Admin menambahkan sepeda "
        . $kode_sepeda . " - " . $nama_sepeda;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $log,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/sepeda.php?status=tambah_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    error_log("[SaViRide Cloudinary] " . $e->getMessage());

    die(
        "Gagal menambahkan sepeda: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}
