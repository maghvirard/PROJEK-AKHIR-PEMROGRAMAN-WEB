<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/denda.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? "")) {
    die("Permintaan tidak valid. Silakan muat ulang halaman.");
}

$id_return = (int)($_POST["id_return"] ?? 0);
$jumlah_denda = filter_var(
    $_POST["jumlah_denda"] ?? null,
    FILTER_VALIDATE_FLOAT
);
$keterangan = trim($_POST["keterangan"] ?? "");

if (
    $id_return <= 0 ||
    $jumlah_denda === false ||
    $jumlah_denda <= 0 ||
    $jumlah_denda > 9999999999.99 ||
    $keterangan === ""
) {
    die("Data denda kerusakan tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "
        SELECT id_return, kondisi_sepeda
        FROM returns
        WHERE id_return = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_return);
    mysqli_stmt_execute($stmt);
    $retur = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (
        !$retur ||
        !in_array(
            $retur["kondisi_sepeda"],
            ["rusak", "perlu_perawatan"],
            true
        )
    ) {
        throw new Exception("Data pengembalian tidak valid.");
    }

    $stmt = mysqli_prepare($conn, "
        SELECT id_denda
        FROM fines
        WHERE id_return = ?
          AND jenis_denda = 'kerusakan'
        LIMIT 1
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_return);
    mysqli_stmt_execute($stmt);

    $sudahAda = mysqli_num_rows(mysqli_stmt_get_result($stmt)) > 0;
    mysqli_stmt_close($stmt);

    if ($sudahAda) {
        throw new Exception("Denda kerusakan sudah pernah dicatat.");
    }

    $jenis = "kerusakan";
    $status = "belum_dibayar";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO fines (
            id_return,
            jenis_denda,
            jumlah_denda,
            keterangan,
            status_pembayaran
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isdss",
        $id_return,
        $jenis,
        $jumlah_denda,
        $keterangan,
        $status
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan denda kerusakan.");
    }

    $idDendaBaru = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $id_user = (int)$_SESSION["id_user"];
    $aktivitas = "Menambahkan denda kerusakan";
    $detail = "Denda ID " . $idDendaBaru .
        " untuk return ID " . $id_return .
        " sebesar Rp " .
        number_format($jumlah_denda, 0, ",", ".");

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
    error_log("Tambah denda kerusakan: " . $e->getMessage());

    die("Gagal menyimpan denda. Silakan periksa data dan coba kembali.");
}
?>
