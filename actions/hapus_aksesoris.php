
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/aksesoris.php");
    exit;
}

$id = filter_var($_POST["id_aksesori"] ?? null, FILTER_VALIDATE_INT);

if ($id === false || $id === null || $id <= 0) {
    die("ID aksesoris tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci data aksesoris.
    $stmt = mysqli_prepare(
        $conn,
        "SELECT nama_aksesori, stok, stok_tersedia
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
    $data = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$data) {
        throw new Exception("Aksesoris tidak ditemukan.");
    }

    // Pastikan tidak ada aksesoris yang sedang dipinjam.
    if ((int) $data["stok"] !== (int) $data["stok_tersedia"]) {
        throw new Exception(
            "Aksesoris tidak dapat dihapus karena masih ada yang dipinjam."
        );
    }

    // Hapus data aksesoris.
    $stmt = mysqli_prepare(
        $conn,
        "DELETE FROM accessories WHERE id_aksesori = ?"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas admin.
    $id_user = (int) $_SESSION["id_user"];
    $aktivitas = "Menghapus aksesoris";
    $detail = "Aksesoris: " . $data["nama_aksesori"];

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

    header("Location: ../admin/aksesoris.php?status=hapus_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Gagal menghapus aksesoris: " . htmlspecialchars($e->getMessage()));
}
