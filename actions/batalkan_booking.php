
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../penyewa/riwayat_pemesanan.php");
    exit;
}

$id_booking = (int) ($_POST["id_booking"] ?? 0);
$id_user = (int) $_SESSION["id_user"];

if ($id_booking <= 0) {
    die("ID pemesanan tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil booking milik penyewa dan kunci datanya
    $query = "
        SELECT status
        FROM bookings
        WHERE id_booking = ? AND id_user = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $booking = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$booking) {
        throw new Exception("Pemesanan tidak ditemukan.");
    }

    // Hanya booking yang belum dibayar yang boleh dibatalkan
    if ($booking["status"] !== "menunggu_pembayaran") {
        throw new Exception(
            "Pemesanan tidak dapat dibatalkan karena statusnya bukan menunggu pembayaran."
        );
    }

    // Ubah status booking menjadi dibatalkan
    $query = "
        UPDATE bookings
        SET status = 'dibatalkan'
        WHERE id_booking = ? AND id_user = ?
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Ubah pembayaran yang masih menunggu menjadi gagal
    $query = "
        UPDATE payments
        SET status = 'gagal'
        WHERE id_booking = ?
        AND status = 'menunggu'
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_booking);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Catat aktivitas pembatalan
    $aktivitas = "Membatalkan pemesanan";
    $detail = "Penyewa membatalkan booking dengan ID " . $id_booking;

    $query = "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../penyewa/riwayat_pemesanan.php?status=berhasil_dibatalkan");
    exit;

} catch (Exception $e) {
    mysqli_rollback($conn);
    die("Pembatalan gagal: " . htmlspecialchars($e->getMessage()));
}
?>
