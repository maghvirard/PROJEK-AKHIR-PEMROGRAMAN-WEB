<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";

wajibRole("penyewa");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: keranjang.php");
    exit;
}

$token = $_POST["csrf_token"] ?? "";

if (!verifikasiTokenCSRF($token)) {
    die("Permintaan tidak valid. Silakan muat ulang halaman.");
}

$id_sepeda = (int)($_POST["id_sepeda"] ?? 0);

if ($id_sepeda > 0 && isset($_SESSION["keranjang_sepeda"][$id_sepeda])) {
    unset($_SESSION["keranjang_sepeda"][$id_sepeda]);
}

header("Location: keranjang.php?pesan=dihapus");
exit;
?>
