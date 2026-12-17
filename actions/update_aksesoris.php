
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$id = filter_var($_POST["id_aksesori"] ?? null, FILTER_VALIDATE_INT);
$nama = trim($_POST["nama_aksesoris"] ?? "");
$deskripsi = trim($_POST["deskripsi"] ?? "");
$status = $_POST["status"] ?? "";

$hargaInput = $_POST["harga"] ?? null;
$stok = filter_var($_POST["stok"] ?? null, FILTER_VALIDATE_INT);

$status_valid = ["tersedia", "habis", "nonaktif"];

if (
    $id === false ||
    $id === null ||
    $id <= 0 ||
    $nama === "" ||
    mb_strlen($nama) > 100 ||
    !is_numeric($hargaInput) ||
    !is_finite((float) $hargaInput) ||
    (float) $hargaInput < 0 ||
    $stok === false ||
    $stok === null ||
    $stok < 0 ||
    !in_array($status, $status_valid, true)
) {
    die("Data aksesoris tidak valid.");
}

$harga = (float) $hargaInput;

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci stok lama.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT stok, stok_tersedia
         FROM accessories
         WHERE id_aksesori = ?
         FOR UPDATE"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    $result = mysqli_stmt_get_result($stmt);
    $data_lama = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$data_lama) {
        throw new Exception("Aksesoris tidak ditemukan.");
    }

    // Hitung jumlah aksesoris yang sedang dipinjam.
    $sedang_dipinjam =
        (int) $data_lama["stok"] -
        (int) $data_lama["stok_tersedia"];

    if ($stok < $sedang_dipinjam) {
        throw new Exception(
            "Stok baru tidak boleh lebih kecil dari jumlah aksesoris yang sedang dipinjam."
        );
    }

    $stok_tersedia = $stok - $sedang_dipinjam;

    // Update aksesoris.
    $query = "
        UPDATE accessories
        SET nama_aksesori = ?,
            deskripsi = ?,
            harga_sewa = ?,
            stok = ?,
            stok_tersedia = ?,
            status = ?
        WHERE id_aksesori = ?
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssdiisi",
        $nama,
        $deskripsi,
        $harga,
        $stok,
        $stok_tersedia,
        $status,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin.
    $id_user = (int) $_SESSION["id_user"];
    $aktivitas = "Mengubah aksesoris";
    $detail = "Aksesoris: " . $nama;

    $log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs
         (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$log) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $log,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($log)) {
        throw new Exception(mysqli_stmt_error($log));
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/aksesoris.php?status=edit_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal mengubah aksesoris: " . htmlspecialchars($e->getMessage()));
}
