
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Pastikan permintaan berasal dari POST
if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/pembayaran.php");
    exit;
}

// Ambil data dari form
$id_payment = (int) ($_POST["id_payment"] ?? 0);
$keputusan = $_POST["keputusan"] ?? "";
$id_admin = (int) $_SESSION["id_user"];

if (
    $id_payment <= 0 ||
    !in_array($keputusan, ["berhasil", "gagal"], true)
) {
    die("Data verifikasi tidak valid.");
}

mysqli_begin_transaction($conn);

try {

    // 1. Ambil data pembayaran dan booking
    $query = "
        SELECT
            p.id_payment,
            p.id_booking,
            p.jumlah_bayar,
            p.status AS status_pembayaran,
            b.status AS status_booking,
            b.total_harga,
            b.total_deposit,
            b.batas_pembayaran
        FROM payments p
        JOIN bookings b
            ON p.id_booking = b.id_booking
        WHERE p.id_payment = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $id_payment);
    mysqli_stmt_execute($stmt);

    $result = mysqli_stmt_get_result($stmt);
    $payment = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    if (!$payment) {
        throw new Exception("Data pembayaran tidak ditemukan.");
    }

    // 2. Pastikan pembayaran belum diverifikasi
    if ($payment["status_pembayaran"] !== "menunggu") {
        throw new Exception(
            "Pembayaran ini sudah pernah diverifikasi."
        );
    }

    // 3. Pastikan booking masih menunggu pembayaran
    if ($payment["status_booking"] !== "menunggu_pembayaran") {
        throw new Exception(
            "Booking tidak sedang menunggu pembayaran."
        );
    }

    // 4. Periksa jumlah pembayaran
    $total_tagihan = (float) $payment["total_harga"]
                   + (float) $payment["total_deposit"];

    if (
        abs((float) $payment["jumlah_bayar"] - $total_tagihan) > 0.01
    ) {
        throw new Exception(
            "Jumlah pembayaran tidak sesuai dengan tagihan."
        );
    }

    // 5. Jika admin menyetujui pembayaran
    if ($keputusan === "berhasil") {

        // Periksa batas waktu pembayaran
        if (
            !empty($payment["batas_pembayaran"]) &&
            strtotime($payment["batas_pembayaran"]) < time()
        ) {
            throw new Exception(
                "Batas pembayaran sudah habis. Pembayaran tidak dapat disetujui."
            );
        }

        // Ubah status pembayaran menjadi berhasil
        $query = "
            UPDATE payments
            SET status = 'berhasil',
                tanggal_bayar = NOW()
            WHERE id_payment = ?
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_payment);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

        // Ubah status booking menjadi dikonfirmasi
        $id_booking = (int) $payment["id_booking"];

        $query = "
            UPDATE bookings
            SET status = 'dikonfirmasi'
            WHERE id_booking = ?
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_booking);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } else {

        // Jika admin menolak pembayaran
        $query = "
            UPDATE payments
            SET status = 'gagal'
            WHERE id_payment = ?
        ";

        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $id_payment);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    // 6. Catat aktivitas admin
    $aktivitas = "Verifikasi pembayaran";

    $detail = "Admin memproses pembayaran ID "
            . $id_payment
            . " dengan keputusan "
            . $keputusan;

    $query = "
        INSERT INTO activity_logs (
            id_user,
            aktivitas,
            detail
        )
        VALUES (?, ?, ?)
    ";

    $stmt = mysqli_prepare($conn, $query);

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_admin,
        $aktivitas,
        $detail
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // 7. Simpan perubahan
    mysqli_commit($conn);

    header(
        "Location: ../admin/pembayaran.php?status=verifikasi_berhasil"
    );
    exit;

} catch (Exception $e) {

    mysqli_rollback($conn);

    die(
        "Verifikasi pembayaran gagal: " .
        htmlspecialchars($e->getMessage())
    );
}
?>
