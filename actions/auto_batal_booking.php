
<?php
require_once "../config/database.php";

date_default_timezone_set("Asia/Jakarta");

mysqli_begin_transaction($conn);

try {
    $query = "
        SELECT b.id_booking, b.id_user, b.kode_booking
        FROM bookings b
        WHERE b.status = 'menunggu_pembayaran'
          AND b.batas_pembayaran IS NOT NULL
          AND b.batas_pembayaran <= NOW()
          AND NOT EXISTS (
              SELECT 1
              FROM payments p
              WHERE p.id_booking = b.id_booking
                AND p.status = 'berhasil'
          )
        FOR UPDATE
    ";

    $result = mysqli_query($conn, $query);

    if (!$result) {
        throw new Exception(mysqli_error($conn));
    }

    $jumlah_dibatalkan = 0;

    $stmt_update = mysqli_prepare(
        $conn,
        "UPDATE bookings
         SET status = 'dibatalkan'
         WHERE id_booking = ?
           AND status = 'menunggu_pembayaran'"
    );

    $stmt_log = mysqli_prepare(
        $conn,
        "INSERT INTO activity_logs
            (id_user, aktivitas, detail)
         VALUES (?, ?, ?)"
    );

    if (!$stmt_update || !$stmt_log) {
        throw new Exception(mysqli_error($conn));
    }

    while ($booking = mysqli_fetch_assoc($result)) {
        $id_booking = (int) $booking["id_booking"];
        $id_user = (int) $booking["id_user"];
        $kode_booking = $booking["kode_booking"];

        mysqli_stmt_bind_param(
            $stmt_update,
            "i",
            $id_booking
        );

        if (!mysqli_stmt_execute($stmt_update)) {
            throw new Exception(mysqli_stmt_error($stmt_update));
        }

        if (mysqli_stmt_affected_rows($stmt_update) > 0) {
            $aktivitas = "Pembatalan booking otomatis";
            $detail = "Booking " . $kode_booking .
                " dibatalkan karena melewati batas pembayaran.";

            mysqli_stmt_bind_param(
                $stmt_log,
                "iss",
                $id_user,
                $aktivitas,
                $detail
            );

            if (!mysqli_stmt_execute($stmt_log)) {
                throw new Exception(mysqli_stmt_error($stmt_log));
            }

            $jumlah_dibatalkan++;
        }
    }

    mysqli_free_result($result);
    mysqli_stmt_close($stmt_update);
    mysqli_stmt_close($stmt_log);

    mysqli_commit($conn);

    echo "Proses pembatalan otomatis berhasil.<br>";
    echo "Jumlah booking dibatalkan: " . $jumlah_dibatalkan;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die(
        "Pembatalan otomatis gagal: " .
        htmlspecialchars($e->getMessage())
    );
}
