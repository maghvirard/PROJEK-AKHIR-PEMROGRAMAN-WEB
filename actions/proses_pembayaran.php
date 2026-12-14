<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/pembayaran.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? "")) {
    header("Location: ../admin/pembayaran.php?status=gagal");
    exit;
}

$idPayment = (int)($_POST["id_payment"] ?? 0);
$aksi = $_POST["aksi"] ?? "";
$idAdmin = (int)($_SESSION["id_user"] ?? 0);

if (
    $idPayment <= 0 ||
    $idAdmin <= 0 ||
    !in_array($aksi, ["setujui", "tolak"], true)
) {
    header("Location: ../admin/pembayaran.php?status=gagal");
    exit;
}

mysqli_begin_transaction($conn);

try {
    // Ambil dan kunci pembayaran beserta booking.
    $query = "
        SELECT
            p.id_payment,
            p.id_booking,
            p.metode_pembayaran,
            p.jumlah_bayar,
            p.bukti_pembayaran,
            p.status AS status_payment,
            p.created_at AS waktu_pengajuan,
            b.total_harga,
            b.total_deposit,
            b.status AS status_booking,
            b.batas_pembayaran,
            CASE
                WHEN b.batas_pembayaran IS NULL
                  OR p.created_at <= b.batas_pembayaran
                THEN 1
                ELSE 0
            END AS pengajuan_tepat_waktu,
            CASE
                WHEN b.batas_pembayaran IS NOT NULL
                 AND b.batas_pembayaran < NOW()
                THEN 1
                ELSE 0
            END AS waktu_habis
        FROM payments p
        JOIN bookings b ON p.id_booking = b.id_booking
        WHERE p.id_payment = ?
        FOR UPDATE
    ";

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan pemeriksaan pembayaran.");
    }

    mysqli_stmt_bind_param($stmt, "i", $idPayment);
    mysqli_stmt_execute($stmt);

    $payment = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$payment) {
        throw new Exception("Data pembayaran tidak ditemukan.");
    }

    if ($payment["status_payment"] !== "menunggu") {
        throw new Exception("Pembayaran sudah pernah diverifikasi.");
    }

    if ($payment["status_booking"] !== "menunggu_pembayaran") {
        throw new Exception("Booking tidak lagi menunggu pembayaran.");
    }

    // Validasi nominal tagihan.
    $totalTagihan =
        (float)$payment["total_harga"] +
        (float)$payment["total_deposit"];

    $jumlahBayar = (float)$payment["jumlah_bayar"];

    if (
        $totalTagihan <= 0 ||
        abs($jumlahBayar - $totalTagihan) > 0.01
    ) {
        throw new Exception("Jumlah pembayaran tidak sesuai tagihan.");
    }

    // Pembayaran transfer dan QRIS harus memiliki bukti.
    if (
        $aksi === "setujui" &&
        in_array($payment["metode_pembayaran"], ["transfer", "qris"], true) &&
        empty($payment["bukti_pembayaran"])
    ) {
        throw new Exception("Bukti pembayaran belum tersedia.");
    }

    // Pembayaran yang diajukan terlambat tidak boleh disetujui.
    $tepatWaktu = (int)$payment["pengajuan_tepat_waktu"] === 1;
    $waktuHabis = (int)$payment["waktu_habis"] === 1;

    if ($aksi === "setujui" && !$tepatWaktu) {
        throw new Exception("Pengajuan pembayaran melewati batas waktu.");
    }

    if ($aksi === "setujui") {
        $statusPayment = "berhasil";
        $statusBooking = "dikonfirmasi";
    } else {
        $statusPayment = "gagal";
        $statusBooking = $waktuHabis
            ? "dibatalkan"
            : "menunggu_pembayaran";
    }

    // Perbarui status pembayaran.
    $stmt = mysqli_prepare($conn, "
        UPDATE payments
        SET status = ?,
            tanggal_bayar = NOW()
        WHERE id_payment = ?
          AND status = 'menunggu'
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan perubahan pembayaran.");
    }

    mysqli_stmt_bind_param($stmt, "si", $statusPayment, $idPayment);

    if (
        !mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1
    ) {
        throw new Exception("Status pembayaran gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    // Perbarui status booking.
    $idBooking = (int)$payment["id_booking"];

    $stmt = mysqli_prepare($conn, "
        UPDATE bookings
        SET status = ?
        WHERE id_booking = ?
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan perubahan booking.");
    }

    mysqli_stmt_bind_param($stmt, "si", $statusBooking, $idBooking);

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Status booking gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    // Jika disetujui, buat deposit untuk setiap sepeda.
    if ($aksi === "setujui") {
        $stmt = mysqli_prepare($conn, "
            SELECT id_booking_item, deposit
            FROM booking_items
            WHERE id_booking = ?
            FOR UPDATE
        ");

        if (!$stmt) {
            throw new Exception("Gagal mengambil detail booking.");
        }

        mysqli_stmt_bind_param($stmt, "i", $idBooking);
        mysqli_stmt_execute($stmt);

        $resultItems = mysqli_stmt_get_result($stmt);
        $jumlahItem = 0;

        while ($item = mysqli_fetch_assoc($resultItems)) {
            $jumlahItem++;

            $idBookingItem = (int)$item["id_booking_item"];
            $jumlahDeposit = (float)$item["deposit"];

            if ($jumlahDeposit < 0) {
                throw new Exception("Nominal deposit tidak valid.");
            }

            if ($jumlahDeposit <= 0) {
                continue;
            }

            // Periksa apakah deposit sudah pernah dibuat.
            $cek = mysqli_prepare($conn, "
                SELECT id_deposit
                FROM deposits
                WHERE id_booking_item = ?
                LIMIT 1
                FOR UPDATE
            ");

            if (!$cek) {
                throw new Exception("Gagal memeriksa data deposit.");
            }

            mysqli_stmt_bind_param($cek, "i", $idBookingItem);
            mysqli_stmt_execute($cek);

            $depositLama = mysqli_fetch_assoc(
                mysqli_stmt_get_result($cek)
            );

            mysqli_stmt_close($cek);

            if (!$depositLama) {
                $insert = mysqli_prepare($conn, "
                    INSERT INTO deposits (
                        id_booking_item,
                        jumlah_deposit,
                        jumlah_dikembalikan,
                        status,
                        tanggal_pembayaran
                    )
                    VALUES (?, ?, 0, 'ditahan', NOW())
                ");

                if (!$insert) {
                    throw new Exception("Gagal menyiapkan pencatatan deposit.");
                }

                mysqli_stmt_bind_param(
                    $insert,
                    "id",
                    $idBookingItem,
                    $jumlahDeposit
                );

                if (!mysqli_stmt_execute($insert)) {
                    throw new Exception("Data deposit gagal disimpan.");
                }

                mysqli_stmt_close($insert);
            }
        }

        mysqli_stmt_close($stmt);

        if ($jumlahItem === 0) {
            throw new Exception("Detail sepeda pada booking tidak ditemukan.");
        }
    }

    // Catat aktivitas admin.
    $aktivitas = $aksi === "setujui"
        ? "Menyetujui pembayaran"
        : "Menolak pembayaran";

    $detail = "Pembayaran ID " . $idPayment .
        " untuk booking ID " . $idBooking .
        " diproses dengan status " . $statusPayment . ".";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan log aktivitas.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $idAdmin,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Log aktivitas gagal disimpan.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header("Location: ../admin/pembayaran.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    error_log("Proses pembayaran SaVi Ride: " . $e->getMessage());

    header("Location: ../admin/pembayaran.php?status=gagal");
    exit;
}
?>
