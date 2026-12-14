@'
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/kategori.php");
    exit;
}

$nama_kategori = trim($_POST["nama_kategori"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");

if ($nama_kategori === "" || strlen($nama_kategori) > 100) {
    die("Nama kategori wajib diisi dan maksimal 100 karakter.");
}

mysqli_begin_transaction($conn);

try {
    $cek = mysqli_prepare(
        $conn,
        "SELECT id_kategori FROM bike_categories
         WHERE nama_kategori = ? LIMIT 1"
    );

    mysqli_stmt_bind_param($cek, "s", $nama_kategori);
    mysqli_stmt_execute($cek);
    $hasil = mysqli_stmt_get_result($cek);
    $sudahAda = mysqli_num_rows($hasil) > 0;
    mysqli_stmt_close($cek);

    if ($sudahAda) {
        throw new Exception("Nama kategori sudah digunakan.");
    }

    $stmt = mysqli_prepare(
        $conn,
        "INSERT INTO bike_categories (nama_kategori, deskripsi)
         VALUES (?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "ss", $nama_kategori, $deskripsi);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan kategori.");
    }

    mysqli_stmt_close($stmt);

    $id_user = (int) ($_SESSION["id_user"] ?? 0);
    $aktivitas = "Menambahkan kategori sepeda";
    $detail = "Admin menambahkan kategori " . $nama_kategori;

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
    die("Gagal menambahkan kategori: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8"));
}
?>
'@ | Set-Content -Path .\actions\tambah_kategori.php -Encoding UTF8