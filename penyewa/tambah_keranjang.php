<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: daftar_sepeda.php");
    exit;
}

$id_sepeda = (int)($_POST["id_sepeda"] ?? 0);

if ($id_sepeda <= 0) {
    header("Location: daftar_sepeda.php?pesan=sepeda_tidak_valid");
    exit;
}

// Pastikan sepeda masih tersedia dan memiliki tarif aktif.
$query = "
    SELECT
        b.id_sepeda,
        b.nama_sepeda,
        b.kode_sepeda,
        b.status,
        b.kondisi,
        cr.harga_per_jam,
        cr.jumlah_deposit
    FROM bikes b
    INNER JOIN category_rates cr
        ON b.id_kategori = cr.id_kategori
       AND cr.status = 'aktif'
    WHERE b.id_sepeda = ?
      AND b.status = 'tersedia'
      AND b.kondisi = 'baik'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal memeriksa sepeda.");
}

mysqli_stmt_bind_param($stmt, "i", $id_sepeda);
mysqli_stmt_execute($stmt);

$sepeda = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$sepeda) {
    header("Location: daftar_sepeda.php?pesan=sepeda_tidak_tersedia");
    exit;
}

if (
    $sepeda["harga_per_jam"] === null ||
    $sepeda["jumlah_deposit"] === null
) {
    header("Location: daftar_sepeda.php?pesan=tarif_tidak_tersedia");
    exit;
}

if (!isset($_SESSION["keranjang_sepeda"])) {
    $_SESSION["keranjang_sepeda"] = [];
}

// Cegah sepeda yang sama masuk dua kali.
if (isset($_SESSION["keranjang_sepeda"][$id_sepeda])) {
    header("Location: keranjang.php?pesan=sudah_ada");
    exit;
}

// Simpan ID saja. Tarif dan deposit akan diperiksa ulang
// dari database saat penyewa melanjutkan pemesanan.
$_SESSION["keranjang_sepeda"][$id_sepeda] = $id_sepeda;

header("Location: keranjang.php?pesan=ditambahkan");
exit;
?>
