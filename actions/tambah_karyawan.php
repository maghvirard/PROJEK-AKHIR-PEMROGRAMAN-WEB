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

$nama = trim($_POST["nama"] ?? "");
$email = trim($_POST["email"] ?? "");
$no_hp = trim($_POST["no_hp"] ?? "");
$password = $_POST["password"] ?? "";
$konfirmasi = $_POST["konfirmasi_password"] ?? "";
$jabatan = trim($_POST["jabatan"] ?? "");
$alamat = trim($_POST["alamat"] ?? "");
$tanggal = $_POST["tanggal_mulai_kerja"] ?? "";
$id_admin = (int)$_SESSION["id_user"];

if (
    $nama === "" ||
    $email === "" ||
    $no_hp === "" ||
    $password === "" ||
    $konfirmasi === "" ||
    $jabatan === "" ||
    $alamat === "" ||
    strlen($nama) > 100 ||
    strlen($email) > 100 ||
    strlen($no_hp) > 20 ||
    strlen($jabatan) > 100
) {
    die("Semua data wajib diisi dengan benar.");
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    die("Format email tidak valid.");
}

if (strlen($password) < 8) {
    die("Password minimal 8 karakter.");
}

if ($password !== $konfirmasi) {
    die("Konfirmasi password tidak sesuai.");
}

if (
    !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal) ||
    !checkdate(
        (int)substr($tanggal, 5, 2),
        (int)substr($tanggal, 8, 2),
        (int)substr($tanggal, 0, 4)
    )
) {
    die("Tanggal mulai kerja tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    $role = "karyawan";
    $status = "aktif";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO users
        (nama, email, password, no_hp, role, status)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $nama,
        $email,
        $passwordHash,
        $no_hp,
        $role,
        $status
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal membuat akun karyawan. Periksa apakah email sudah digunakan.");
    }

    $id_user = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO employees
        (id_user, jabatan, alamat, tanggal_mulai_kerja, status_kerja)
        VALUES (?, ?, ?, ?, 'aktif')
    ");

    mysqli_stmt_bind_param(
        $stmt,
        "isss",
        $id_user,
        $jabatan,
        $alamat,
        $tanggal
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception("Gagal menyimpan data pekerjaan karyawan.");
    }

    $id_employee = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    $aktivitas = "Menambahkan akun dan data karyawan";
    $detail = "ID User: " . $id_user .
        ", ID Karyawan: " . $id_employee .
        ", Nama: " . $nama .
        ", Jabatan: " . $jabatan;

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

    header("Location: ../admin/karyawan.php?status=tambah_berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die("Penambahan karyawan gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8"));
}
