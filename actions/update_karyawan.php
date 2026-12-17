<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../admin/karyawan.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? "")) {
    die("Permintaan tidak valid. Silakan muat ulang halaman.");
}

$id = (int)($_POST["id_employee"] ?? 0);
$jabatan = trim($_POST["jabatan"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$tanggal_mulai = $_POST["tanggal_mulai_kerja"] ?? "";
$status = $_POST["status_kerja"] ?? "";
$id_admin = (int)$_SESSION["id_user"];

$status_valid = ["aktif", "nonaktif"];

if (
    $id <= 0 ||
    $jabatan === "" ||
    strlen($jabatan) > 100 ||
    $alamat === "" ||
    !in_array($status, $status_valid, true)
) {
    die("Data karyawan tidak valid.");
}

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal_mulai) ||
    !checkdate(
        (int)substr($tanggal_mulai, 5, 2),
        (int)substr($tanggal_mulai, 8, 2),
        (int)substr($tanggal_mulai, 0, 4)
    )
) {
    die("Tanggal mulai kerja tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $stmt = mysqli_prepare($conn, "
        SELECT id_employee, jabatan, alamat,
               tanggal_mulai_kerja, status_kerja
        FROM employees
        WHERE id_employee = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $dataLama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$dataLama) {
        throw new Exception("Data karyawan tidak ditemukan.");
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE employees
        SET jabatan = ?,
            alamat = ?,
            tanggal_mulai_kerja = ?,
            status_kerja = ?
        WHERE id_employee = ?
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ssssi",
        $jabatan,
        $alamat,
        $tanggal_mulai,
        $status,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal memperbarui data karyawan.");
    }

    mysqli_stmt_close($stmt);

    $aktivitas = "Mengubah data karyawan";
    $detail = "ID Karyawan: " . $id .
        ", Jabatan: " . $jabatan .
        ", Status kerja: " . $status;

    $log = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param($log, "iss", $id_admin, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($log);

    mysqli_commit($conn);

    header("Location: ../admin/karyawan.php?status=edit_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die("Perubahan data karyawan gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8"));
}
