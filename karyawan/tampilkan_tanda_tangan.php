<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

$id_booking_item = filter_input(
    INPUT_GET,
    "id_booking_item",
    FILTER_VALIDATE_INT
);

$jenis = $_GET["jenis"] ?? "";

if (
    !$id_booking_item ||
    !in_array($jenis, ["penyewa", "karyawan"], true)
) {
    http_response_code(400);
    exit("Permintaan tidak valid.");
}

$stmt = mysqli_prepare($conn, "
    SELECT
        ds.data_tanda_tangan,
        ds.mime_tanda_tangan
    FROM digital_signatures ds
    INNER JOIN booking_items bi
        ON ds.id_booking_item = bi.id_booking_item
    WHERE ds.id_booking_item = ?
      AND ds.jenis_penanda_tangan = ?
    LIMIT 1
");

if (!$stmt) {
    http_response_code(500);
    exit("Gagal menyiapkan data tanda tangan.");
}

mysqli_stmt_bind_param(
    $stmt,
    "is",
    $id_booking_item,
    $jenis
);

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$data = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (
    !$data ||
    empty($data["data_tanda_tangan"]) ||
    !in_array(
        $data["mime_tanda_tangan"],
        ["image/png", "image/jpeg"],
        true
    )
) {
    http_response_code(404);
    exit("Gambar tanda tangan tidak ditemukan.");
}

header("Content-Type: " . $data["mime_tanda_tangan"]);
header("X-Content-Type-Options: nosniff");
header("Cache-Control: private, no-store");

echo $data["data_tanda_tangan"];
exit;
