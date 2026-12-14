<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/riwayat_deposit.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? "")) {
    die("Permintaan tidak valid. Silakan muat ulang halaman.");
}

$id_deposit = (int)($_POST["id_deposit"] ?? 0);
$input_pengembalian = $_POST["jumlah_dikembalikan"] ?? "";
$keterangan = trim($_POST["keterangan"] ?? "");
$id_user = (int)$_SESSION["id_user"];

if (
    $id_deposit <= 0 ||
    !is_numeric($input_pengembalian) ||
    $id_user <= 0
) {
    die("Data deposit tidak valid.");
}

$jumlah_dikembalikan = round((float)$input_pengembalian, 2);

mysqli_begin_transaction($conn);

try {
    // 1. Kunci data deposit.
    $stmt = mysqli_prepare($conn, "
        SELECT id_deposit, id_booking_item, jumlah_deposit, status
        FROM deposits
        WHERE id_deposit = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_deposit);
    mysqli_stmt_execute($stmt);

    $deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$deposit) {
        throw new Exception("Data deposit tidak ditemukan.");
    }

    if ($deposit["status"] !== "ditahan") {
        throw new Exception("Deposit tidak berstatus ditahan atau sudah diproses.");
    }

    $jumlah_awal = round((float)$deposit["jumlah_deposit"], 2);

    if (
        $jumlah_awal <= 0 ||
        $jumlah_dikembalikan < 0 ||
        $jumlah_dikembalikan > $jumlah_awal
    ) {
        throw new Exception("Nominal pengembalian tidak valid.");
    }

    $jumlah_dipotong = round(
        $jumlah_awal - $jumlah_dikembalikan,
        2
    );

    // 2. Pastikan sepeda sudah memiliki catatan pengembalian.
    $id_booking_item = (int)$deposit["id_booking_item"];

    $stmt = mysqli_prepare($conn, "
        SELECT id_return
        FROM returns
        WHERE id_booking_item = ?
        LIMIT 1
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $data_return = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$data_return) {
        throw new Exception(
            "Deposit belum dapat diproses karena sepeda belum tercatat dikembalikan."
        );
    }

    $id_return = (int)$data_return["id_return"];

    // 3. Ambil dan kunci seluruh denda yang belum dibayar.
    $stmt = mysqli_prepare($conn, "
        SELECT id_denda, jumlah_denda
        FROM fines
        WHERE id_return = ?
          AND status_pembayaran = 'belum_dibayar'
        ORDER BY id_denda ASC
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_return);
    mysqli_stmt_execute($stmt);

    $result_denda = mysqli_stmt_get_result($stmt);
    $total_denda = 0;
    $daftar_denda = [];

    while ($denda = mysqli_fetch_assoc($result_denda)) {
        $nilai_denda = round((float)$denda["jumlah_denda"], 2);

        if ($nilai_denda <= 0) {
            throw new Exception("Terdapat nominal denda yang tidak valid.");
        }

        $total_denda = round($total_denda + $nilai_denda, 2);
        $daftar_denda[] = $denda;
    }

    mysqli_stmt_close($stmt);

    // 4. Potongan wajib sama dengan total denda yang belum dibayar.
    if ($total_denda > $jumlah_awal) {
        throw new Exception(
            "Total denda melebihi deposit. Deposit tidak dapat diproses otomatis."
        );
    }

    if (abs($jumlah_dipotong - $total_denda) > 0.01) {
        throw new Exception(
            "Nominal potongan harus sama dengan total denda yang belum dibayar."
        );
    }

    if ($jumlah_dipotong > 0 && $keterangan === "") {
        throw new Exception("Alasan pemotongan deposit wajib diisi.");
    }

    if ($jumlah_dipotong === 0.0 && $keterangan === "") {
        $keterangan = "Deposit dikembalikan penuh oleh admin.";
    }

    // 5. Tandai denda sebagai dipotong dari deposit.
    foreach ($daftar_denda as $denda) {
        $id_denda = (int)$denda["id_denda"];

        $update = mysqli_prepare($conn, "
            UPDATE fines
            SET
                status_pembayaran = 'dipotong_deposit',
                tanggal_pembayaran = NOW()
            WHERE id_denda = ?
              AND status_pembayaran = 'belum_dibayar'
        ");

        mysqli_stmt_bind_param($update, "i", $id_denda);

        if (
            !mysqli_stmt_execute($update) ||
            mysqli_stmt_affected_rows($update) !== 1
        ) {
            mysqli_stmt_close($update);
            throw new Exception("Gagal memperbarui status denda.");
        }

        mysqli_stmt_close($update);
    }

    // 6. Tentukan status akhir deposit.
    $status = ($jumlah_dipotong > 0)
        ? "dipotong"
        : "dikembalikan";

    // 7. Perbarui deposit.
    $stmt = mysqli_prepare($conn, "
        UPDATE deposits
        SET
            jumlah_dikembalikan = ?,
            status = ?,
            tanggal_pengembalian = NOW(),
            keterangan = ?
        WHERE id_deposit = ?
          AND status = 'ditahan'
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "dssi",
        $jumlah_dikembalikan,
        $status,
        $keterangan,
        $id_deposit
    );

    if (
        !mysqli_stmt_execute($stmt) ||
        mysqli_stmt_affected_rows($stmt) !== 1
    ) {
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal memperbarui data deposit.");
    }

    mysqli_stmt_close($stmt);

    // 8. Catat aktivitas admin.
    $aktivitas = "Memproses pengembalian deposit";

    $detail = "Deposit ID " . $id_deposit .
        ", dikembalikan Rp " .
        number_format($jumlah_dikembalikan, 0, ",", ".") .
        ", dipotong Rp " .
        number_format($jumlah_dipotong, 0, ",", ".");

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "iss", $id_user, $aktivitas, $detail);

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    mysqli_commit($conn);

    header(
        "Location: ../admin/detail_deposit.php?id=" .
        $id_deposit . "&status=berhasil"
    );
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    error_log("Proses deposit gagal: " . $e->getMessage());

    die(
        "Proses deposit gagal. Tidak ada perubahan yang disimpan. " .
        "Periksa data pengembalian dan denda terlebih dahulu."
    );
}
?>
