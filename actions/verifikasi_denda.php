
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/denda.php");
    exit;
}

$id_denda = (int)($_POST["id_denda"] ?? 0);
$id_user = (int)$_SESSION["id_user"];

if ($id_denda <= 0) {
    die("ID denda tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "
        SELECT
            id_denda,
            jenis_denda,
            jumlah_denda,
            status_pembayaran
        FROM fines
        WHERE id_denda = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_denda);
    mysqli_stmt_execute($stmt);

    $denda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$denda) {
        throw new Exception("Data denda tidak ditemukan.");
    }

    if ($denda["status_pembayaran"] === "dipotong_deposit") {
        throw new Exception("Denda sudah dibayar melalui pemotongan deposit.");
    }

    if ($denda["status_pembayaran"] !== "belum_dibayar") {
        throw new Exception("Denda sudah pernah diproses.");
    }

    $status = "sudah_dibayar";

    $stmt = mysqli_prepare($conn, "
        UPDATE fines
        SET
            status_pembayaran = ?,
            tanggal_pembayaran = NOW()
        WHERE id_denda = ?
          AND status_pembayaran = 'belum_dibayar'
    ");

    mysqli_stmt_bind_param($stmt, "si", $status, $id_denda);

    if (!mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Gagal memperbarui status denda.");
    }

    mysqli_stmt_close($stmt);

    $aktivitas = "Verifikasi pembayaran denda";

    $detail = "Denda " . $denda["jenis_denda"] .
        " ID " . $id_denda .
        " sebesar Rp " .
        number_format((float)$denda["jumlah_denda"], 0, ",", ".") .
        " telah ditandai sudah dibayar.";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../admin/denda.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die("Verifikasi denda gagal: " .
        htmlspecialchars($e->getMessage()));
}
