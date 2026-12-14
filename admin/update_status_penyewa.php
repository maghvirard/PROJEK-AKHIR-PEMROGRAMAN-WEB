@'
<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: penyewa.php");
    exit;
}

if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? null)) {
    header("Location: penyewa.php?status=token_tidak_valid");
    exit;
}

$id_user = (int) ($_POST["id_user"] ?? 0);
$status = trim($_POST["status"] ?? "");
$id_admin = (int) ($_SESSION["id_user"] ?? 0);

if (
    $id_user <= 0 ||
    $id_admin <= 0 ||
    !in_array($status, ["aktif", "nonaktif"], true)
) {
    header("Location: penyewa.php?status=data_tidak_valid");
    exit;
}

try {
    $conn->begin_transaction();

    $stmt = $conn->prepare("
        SELECT status
        FROM users
        WHERE id_user = ?
          AND role = 'penyewa'
        FOR UPDATE
    ");

    $stmt->bind_param("i", $id_user);
    $stmt->execute();

    $penyewa = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$penyewa) {
        throw new Exception("Data penyewa tidak ditemukan.");
    }

    $statusLama = $penyewa["status"];

    if ($statusLama === $status) {
        $conn->commit();
        header("Location: penyewa.php?status=tidak_berubah");
        exit;
    }

    $update = $conn->prepare("
        UPDATE users
        SET status = ?
        WHERE id_user = ?
          AND role = 'penyewa'
    ");

    $update->bind_param("si", $status, $id_user);
    $update->execute();
    $update->close();

    $aktivitas = "Mengubah status akun penyewa";
    $detail = "ID penyewa: $id_user, status sebelumnya: $statusLama, status baru: $status";

    $log = $conn->prepare("
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    $log->bind_param("iss", $id_admin, $aktivitas, $detail);
    $log->execute();
    $log->close();

    $conn->commit();

    header("Location: penyewa.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    $conn->rollback();
    error_log("Gagal mengubah status penyewa: " . $e->getMessage());

    header("Location: penyewa.php?status=gagal");
    exit;
}
?>
