
<?php
session_start();

$pemesanan = $_SESSION['pemesanan'] ?? null;

if (!$pemesanan) {
    header("Location: ../sepeda.html");
    exit;
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$totalSewa = (float)($pemesanan['total_harga'] ?? 0);
$totalDeposit = (float)($pemesanan['total_deposit'] ?? 0);
$totalBayar = $totalSewa + $totalDeposit;
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Konfirmasi Pemesanan - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Poppins,sans-serif;background:#f4f8ff;color:#34445a;padding:25px 15px}
nav{max-width:720px;margin:0 auto 25px;color:#3979cf;font-size:24px;font-weight:800}
.container{max-width:720px;margin:auto}
.card{background:white;padding:30px;border-radius:18px;box-shadow:0 8px 30px rgba(40,90,150,.08)}
.success{display:inline-block;background:#eaf3ff;color:#245da9;padding:9px 16px;border-radius:30px;font-size:13px;font-weight:700;margin-bottom:18px}
h1{color:#245da9;margin-bottom:8px}
.subtitle{color:#718096;line-height:1.7;margin-bottom:22px}
.kode{background:#fff0f6;color:#c44c83;padding:16px;border-radius:11px;font-weight:800;overflow-wrap:anywhere}
#qrcode{display:flex;justify-content:center;margin:25px auto;min-height:150px}
.info{margin-top:20px}
.info div{display:flex;justify-content:space-between;gap:15px;padding:12px 0;border-bottom:1px solid #edf0f5}
.info span{color:#718096}
.info strong{text-align:right;overflow-wrap:anywhere}
.total{background:#eaf3ff;padding:20px;border-radius:12px;margin-top:20px}
.total p{color:#245da9;font-weight:700}
.total h2{color:#df6d9f;margin-top:8px}
.notice{background:#fff0f6;color:#a94f78;padding:14px;border-radius:10px;margin-top:20px;font-size:13px;line-height:1.7}
.btn{display:block;text-align:center;padding:14px;border-radius:9px;text-decoration:none;font-weight:700;margin-top:14px}
.primary{background:#3979cf;color:white}
.secondary{background:#fff0f6;color:#c44c83}
footer{text-align:center;color:#8995a5;padding:25px;font-size:13px}
@media(max-width:520px){.card{padding:20px}.info div{align-items:flex-start;flex-direction:column}.info strong{text-align:left}}
@media print{nav,.buttons,footer{display:none}body{background:white}.card{box-shadow:none}}
</style>
</head>

<body>
<nav>SaVi Ride</nav>

<div class="container">
<div class="card">

<div class="success">Pemesanan Berhasil Dibuat</div>

<h1>Konfirmasi Pemesanan</h1>
<p class="subtitle">
Pemesanan kamu sudah tercatat. Simpan kode booking berikut untuk keperluan pengecekan.
</p>

<div class="kode">
Kode Booking: <?= e($pemesanan['kode_booking'] ?? '-') ?>
</div>

<div id="qrcode"></div>

<div class="info">
    <div><span>Nama Penyewa</span><strong><?= e($pemesanan['nama'] ?? '-') ?></strong></div>
    <div><span>Nomor HP</span><strong><?= e($pemesanan['no_hp'] ?? '-') ?></strong></div>
    <div><span>Sepeda</span><strong><?= e($pemesanan['nama_sepeda'] ?? '-') ?></strong></div>
    <div><span>Kode Sepeda</span><strong><?= e($pemesanan['kode_sepeda'] ?? '-') ?></strong></div>
    <div><span>Tanggal</span><strong><?= e($pemesanan['tanggal'] ?? '-') ?></strong></div>
    <div><span>Jam Mulai</span><strong><?= e($pemesanan['jam'] ?? '-') ?></strong></div>
    <div><span>Durasi</span><strong><?= e($pemesanan['durasi'] ?? '-') ?> jam</strong></div>
    <div><span>Total Sewa</span><strong><?= rupiah($totalSewa) ?></strong></div>
    <div><span>Deposit</span><strong><?= rupiah($totalDeposit) ?></strong></div>
</div>

<div class="total">
    <p>Total yang Perlu Dibayarkan</p>
    <h2><?= rupiah($totalBayar) ?></h2>
</div>

<div class="notice">
    QR Code ini merupakan kode informasi pemesanan, bukan QRIS pembayaran.
    Status pesanan masih menunggu pembayaran.
</div>

<div class="buttons">
    <a href="pembayaran.php" class="btn primary">Lanjut ke Pembayaran</a>
    <a href="../sepeda.html" class="btn secondary">Kembali ke Daftar Sepeda</a>
    <a href="#" onclick="window.print();return false" class="btn secondary">Cetak Konfirmasi</a>
</div>

</div>
</div>

<footer>&copy; 2026 SaVi Ride - Padang Rental Bike</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
const dataBooking = <?= json_encode([
    'kode_booking' => $pemesanan['kode_booking'] ?? '',
    'nama' => $pemesanan['nama'] ?? '',
    'total' => $totalBayar
], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

new QRCode(document.getElementById('qrcode'), {
    text: JSON.stringify(dataBooking),
    width: 180,
    height: 180,
    colorDark: '#245da9',
    colorLight: '#ffffff',
    correctLevel: QRCode.CorrectLevel.H
});
</script>
</body>
</html>
