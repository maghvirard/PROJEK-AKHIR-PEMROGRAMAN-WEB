
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/sepeda.php");
    exit;
}

$id_sepeda = (int) ($_POST["id_sepeda"] ?? 0);
$kode_sepeda = trim($_POST["kode_sepeda"] ?? "");
$nama_sepeda = trim($_POST["nama_sepeda"] ?? "");
$merek = trim($_POST["merek"] ?? "");
$id_kategori = (int) ($_POST["id_kategori"] ?? 0);
$kondisi = trim($_POST["kondisi"] ?? "");
$status = trim($_POST["status"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if (
    $id_sepeda <= 0 ||
    $kode_sepeda === "" ||
    $nama_sepeda === "" ||
    $merek === "" ||
    $id_kategori <= 0 ||
    !in_array($kondisi, ["baik", "perawatan", "rusak"], true) ||
    !in_array($status, ["tersedia", "disewa", "nonaktif"], true)
) {
    die("Data sepeda tidak valid. Periksa kembali formulir.");
}

$fotoBaru = null;
$lokasiFotoBaru = null;
$fotoLama = null;

mysqli_begin_transaction($conn);

try {
    // Ambil data sepeda yang akan diedit
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_sepeda, foto
         FROM bikes
         WHERE id_sepeda = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cek, "i", $id_sepeda);
    mysqli_stmt_execute($cek);

    $hasil = mysqli_stmt_get_result($cek);
    $dataLama = mysqli_fetch_assoc($hasil);

    mysqli_stmt_close($cek);

    if (!$dataLama) {
        throw new Exception("Data sepeda tidak ditemukan.");
    }

    $fotoLama = $dataLama["foto"];

    // Periksa kode sepeda agar tidak duplikat
    $cekKode = mysqli_prepare(
        $conn,
        "SELECT id_sepeda
         FROM bikes
         WHERE kode_sepeda = ? AND id_sepeda != ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cekKode, "si", $kode_sepeda, $id_sepeda);
    mysqli_stmt_execute($cekKode);

    $hasilKode = mysqli_stmt_get_result($cekKode);

    if (mysqli_num_rows($hasilKode) > 0) {
        mysqli_stmt_close($cekKode);
        throw new Exception("Kode sepeda sudah digunakan sepeda lain.");
    }

    mysqli_stmt_close($cekKode);

    // Periksa kategori
    $cekKategori = mysqli_prepare(
        $conn,
        "SELECT id_kategori
         FROM bike_categories
         WHERE id_kategori = ?
         LIMIT 1"
    );

    mysqli_stmt_bind_param($cekKategori, "i", $id_kategori);
    mysqli_stmt_execute($cekKategori);

    $hasilKategori = mysqli_stmt_get_result($cekKategori);

    if (mysqli_num_rows($hasilKategori) === 0) {
        mysqli_stmt_close($cekKategori);
        throw new Exception("Kategori sepeda tidak ditemukan.");
    }

    mysqli_stmt_close($cekKategori);

    // Foto lama digunakan jika tidak ada foto baru
    $foto = $fotoLama;

    // Proses foto baru jika admin memilih file
    if (
        isset($_FILES["foto"]) &&
        $_FILES["foto"]["error"] !== UPLOAD_ERR_NO_FILE
    ) {
        if ($_FILES["foto"]["error"] !== UPLOAD_ERR_OK) {
            throw new Exception("Foto gagal diunggah.");
        }

        if ($_FILES["foto"]["size"] > 5 * 1024 * 1024) {
            throw new Exception("Ukuran foto maksimal 5 MB.");
        }

        $tmpFile = $_FILES["foto"]["tmp_name"];

        if (!is_uploaded_file($tmpFile)) {
            throw new Exception("File foto tidak valid.");
        }

        $mime = mime_content_type($tmpFile);

        $formatDiizinkan = [
            "image/jpeg" => "jpg",
            "image/png" => "png",
            "image/webp" => "webp"
        ];

        if (
            !isset($formatDiizinkan[$mime]) ||
            getimagesize($tmpFile) === false
        ) {
            throw new Exception("Format foto harus JPG, PNG, atau WEBP.");
        }

        $folderUpload = __DIR__ . "/../uploads/sepeda/";

        if (!is_dir($folderUpload)) {
            if (!mkdir($folderUpload, 0755, true)) {
                throw new Exception("Folder penyimpanan foto gagal dibuat.");
            }
        }

        if (!is_writable($folderUpload)) {
            throw new Exception("Folder penyimpanan foto tidak dapat ditulisi.");
        }

        $namaFile = bin2hex(random_bytes(16)) . "." . $formatDiizinkan[$mime];

        $lokasiFotoBaru = $folderUpload . $namaFile;

        if (!move_uploaded_file($tmpFile, $lokasiFotoBaru)) {
            throw new Exception("Gagal menyimpan foto baru.");
        }

        $foto = "uploads/sepeda/" . $namaFile;
    }

    // Perbarui data sepeda
    $query = "
        UPDATE bikes
        SET
            id_kategori = ?,
            kode_sepeda = ?,
            nama_sepeda = ?,
            merek = ?,
            kondisi = ?,
            status = ?,
            foto = ?,
            deskripsi = ?
        WHERE id_sepeda = ?
    ";

    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param(
        $stmt,
        "isssssssi",
        $id_kategori,
        $kode_sepeda,
        $nama_sepeda,
        $merek,
        $kondisi,
        $status,
        $foto,
        $deskripsi,
        $id_sepeda
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui data sepeda.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin
    $id_user = (int) ($_SESSION["id_user"] ?? 0);

    if ($id_user <= 0) {
        throw new Exception("Identitas admin tidak ditemukan.");
    }

    $aktivitas = "Mengubah data sepeda";
    $detail = "Admin mengubah data sepeda " .
              $kode_sepeda . " - " . $nama_sepeda;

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
        throw new Exception("Gagal mencatat aktivitas admin.");
    }

    mysqli_stmt_close($log);

    // Simpan perubahan database
    mysqli_commit($conn);

    // Hapus foto lama hanya setelah perubahan berhasil
    if (
        $lokasiFotoBaru !== null &&
        !empty($fotoLama)
    ) {
        $folderLama = realpath(__DIR__ . "/../uploads/sepeda");
        $fileLama = realpath(__DIR__ . "/../" . ltrim($fotoLama, "/\\"));

        if (
            $folderLama !== false &&
            $fileLama !== false &&
            strpos($fileLama, $folderLama . DIRECTORY_SEPARATOR) === 0 &&
            is_file($fileLama)
        ) {
            unlink($fileLama);
        }
    }

    header("Location: ../admin/sepeda.php?status=edit_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    // Hapus foto baru jika proses database gagal
    if (
        $lokasiFotoBaru !== null &&
        is_file($lokasiFotoBaru)
    ) {
        unlink($lokasiFotoBaru);
    }

    die(
        "Gagal mengubah data sepeda: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}
?>
