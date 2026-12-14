
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (empty($_SESSION['id_user'])) {
    header("Location: ../login.php");
    exit;
}

$idUser = (int)$_SESSION['id_user'];
$idBooking = filter_input(INPUT_GET, 'id_booking', FILTER_VALIDATE_INT);

if (!$idBooking) {
    header("Location: riwayat.php");
    exit;
}

$sqlBooking = "
    SELECT
        id_booking,
        kode_booking,
        nama_penyewa,
        no_hp_penyewa,
        waktu_mulai,
        waktu_selesai,
        jenis_pengambilan,
        total_harga,
        total_deposit,
        status,
        tanggal_pesan,
        (
            SELECT p.status
            FROM payments p
            WHERE p.id_booking = bookings.id_booking
            ORDER BY p.id_payment DESC
            LIMIT 1
        ) AS status_pembayaran
    FROM bookings
    WHERE id_booking = ?
      AND id_user = ?
    LIMIT 1
";

$stmtBooking = mysqli_prepare($conn, $sqlBooking);

if (!$stmtBooking) {
    die("Gagal mengambil informasi pemesanan.");
}

mysqli_stmt_bind_param($stmtBooking, "ii", $idBooking, $idUser);
mysqli_stmt_execute($stmtBooking);

$resultBooking = mysqli_stmt_get_result($stmtBooking);
$booking = mysqli_fetch_assoc($resultBooking);
mysqli_stmt_close($stmtBooking);

if (!$booking) {
    http_response_code(404);
    die("Data pemesanan tidak ditemukan.");
}

$sqlItems = "
    SELECT
        bi.id_sepeda,
        bi.durasi_jam,
        bi.harga_sewa,
        bi.subtotal,
        bi.deposit,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        bc.nama_kategori
    FROM booking_items bi
    JOIN bikes b ON bi.id_sepeda = b.id_sepeda
    JOIN bike_categories bc ON b.id_kategori = bc.id_kategori
    WHERE bi.id_booking = ?
";

$stmtItems = mysqli_prepare($conn, $sqlItems);

if (!$stmtItems) {
    die("Gagal mengambil detail sepeda.");
}

mysqli_stmt_bind_param($stmtItems, "i", $idBooking);
mysqli_stmt_execute($stmtItems);

$resultItems = mysqli_stmt_get_result($stmtItems);

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function tanggalIndonesia($tanggal) {
    return date('d-m-Y H:i', strtotime($tanggal));
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$status = ucwords(str_replace('_', ' ', $booking['status']));
$kodeBooking = $booking['kode_booking'];

$totalPembayaran = (float)$booking['total_harga']
                 + (float)$booking['total_deposit'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Detail Pemesanan - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box;margin:0;padding:0}
body{font-family:Poppins,sans-serif;background:#f4f8ff;color:#293b59;padding:30px 16px}
.container{max-width:850px;margin:auto}
.header{margin-bottom:25px}
.header h1{color:#245da9;font-size:27px}
.header p{color:#7b8798;margin-top:5px}
.card{background:white;padding:25px;border-radius:17px;margin-bottom:20px;box-shadow:0 5px 22px rgba(40,90,150,.07)}
.booking-code{background:#eaf3ff;border-left:5px solid #3979cf}
.booking-code small{color:#718096}
.booking-code h2{color:#245da9;margin-top:5px;overflow-wrap:anywhere}
.section-title{color:#245da9;font-size:18px;margin-bottom:17px}
.detail-row{display:flex;justify-content:space-between;gap:15px;padding:11px 0;border-bottom:1px solid #edf1f7}
.detail-row:last-child{border-bottom:none}
.detail-row span:first-child{color:#718096}
.detail-row span:last-child{text-align:right;font-weight:600;overflow-wrap:anywhere}
.bike-item{padding:15px 0;border-bottom:1px solid #edf1f7}
.bike-item:last-child{border-bottom:none}
.bike-item h3{color:#245da9;margin-bottom:6px}
.bike-item p{color:#718096;font-size:14px;line-height:1.9}
.total{background:#fff0f6}
.total .grand-total{color:#d65f93;font-size:23px;font-weight:800;margin-top:12px}
.status{display:inline-block;padding:7px 14px;border-radius:30px;background:#fff0f6;color:#c44c83;font-size:13px;font-weight:700}
.qr-area{text-align:center}
#qrcode{display:flex;justify-content:center;margin:20px auto}
.qr-area p{color:#718096;font-size:13px}
.note{color:#718096;font-size:13px;margin-top:12px}
.actions{display:flex;gap:12px;flex-wrap:wrap}
.btn{display:inline-block;padding:12px 20px;border-radius:9px;text-decoration:none;font-weight:600;text-align:center;border:0;font:inherit;cursor:pointer}
.btn-primary{background:#3979cf;color:white}
.btn-secondary{background:#fff0f6;color:#c44c83}
@media(max-width:550px){.detail-row{flex-direction:column;gap:4px}.detail-row span:last-child{text-align:left}.actions .btn{width:100%}.card{padding:20px}}
@media print{body{background:white;padding:0}.actions{display:none}.card{box-shadow:none;border:1px solid #ddd}}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Detail Pemesanan</h1>
        <p>Informasi lengkap pemesanan sepeda SaVi Ride.</p>
    </div>

    <div class="card booking-code">
        <small>KODE BOOKING</small>
        <h2><?= e($kodeBooking) ?></h2>
        <br>
        <span class="status"><?= e($status) ?></span>
    </div>

    <div class="card">
        <h2 class="section-title">Informasi Penyewa</h2>

        <div class="detail-row">
            <span>Nama Penyewa</span>
            <span><?= e($booking['nama_penyewa']) ?></span>
        </div>

        <div class="detail-row">
            <span>Nomor HP</span>
            <span><?= e($booking['no_hp_penyewa']) ?></span>
        </div>

        <div class="detail-row">
            <span>Tanggal Pemesanan</span>
            <span><?= tanggalIndonesia($booking['tanggal_pesan']) ?></span>
        </div>
    </div>

    <div class="card">
        <h2 class="section-title">Sepeda yang Dipesan</h2>

        <?php if (mysqli_num_rows($resultItems) > 0): ?>

            <?php while ($item = mysqli_fetch_assoc($resultItems)): ?>

                <div class="bike-item">
                    <h3><?= e($item['nama_sepeda']) ?></h3>

                    <p>
                        Kode sepeda: <?= e($item['kode_sepeda']) ?><br>
                        Kategori: <?= e($item['nama_kategori']) ?><br>
                        Merek: <?= e($item['merek'] ?? '-') ?><br>
                        Durasi: <?= (int)$item['durasi_jam'] ?> jam<br>
                        Harga per jam: <?= rupiah($item['harga_sewa']) ?><br>
                        Subtotal: <?= rupiah($item['subtotal']) ?><br>
                        Deposit: <?= rupiah($item['deposit']) ?>
                    </p>
                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>Detail sepeda tidak ditemukan.</p>

        <?php endif; ?>
    </div>

    <div class="card">
        <h2 class="section-title">Jadwal Penyewaan</h2>

        <div class="detail-row">
            <span>Waktu Mulai</span>
            <span><?= tanggalIndonesia($booking['waktu_mulai']) ?></span>
        </div>

        <div class="detail-row">
            <span>Waktu Selesai</span>
            <span><?= tanggalIndonesia($booking['waktu_selesai']) ?></span>
        </div>

        <div class="detail-row">
            <span>Pengambilan</span>
            <span>
                <?= $booking['jenis_pengambilan'] === 'sekarang'
                    ? 'Ambil Sekarang'
                    : 'Ambil Nanti' ?>
            </span>
        </div>
    </div>

    <div class="card total">
        <h2 class="section-title">Rincian Pembayaran</h2>

        <div class="detail-row">
            <span>Total Sewa</span>
            <span><?= rupiah($booking['total_harga']) ?></span>
        </div>

        <div class="detail-row">
            <span>Total Deposit</span>
            <span><?= rupiah($booking['total_deposit']) ?></span>
        </div>

        <div class="grand-total">
            Total: <?= rupiah($totalPembayaran) ?>
        </div>
    </div>

    <?php if (($booking["status_pembayaran"] ?? "") === "berhasil"): ?>
    <div class="card qr-area">
        <h2 class="section-title">QR Code Pemesanan</h2>
        <div id="qrcode"></div>
        <p>Gunakan kode booking ini sebagai identitas pemesanan.</p>
        <p class="note">
            QR Code ini bukan QRIS dan bukan bukti pembayaran.
        </p>
    </div>
    <?php else: ?>
    <div class="card qr-area">
        <h2 class="section-title">QR Code Pemesanan</h2>
        <p class="note">
            QR Code belum tersedia. Silakan selesaikan pembayaran
            dan tunggu verifikasi admin.
        </p>
    </div>
    <?php endif; ?>

    <div class="actions">
        <a href="riwayat.php" class="btn btn-primary">
            Kembali ke Riwayat
        </a>

        <button onclick="window.print()" class="btn btn-secondary">
            Cetak Detail
        </button>
    </div>

</div>

<?php if (($booking["status_pembayaran"] ?? "") === "berhasil"): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
new QRCode(document.getElementById("qrcode"), {
    text: <?= json_encode("SaVi Ride | Booking: " . $kodeBooking) ?>,
    width: 180,
    height: 180,
    colorDark: "#245da9",
    colorLight: "#ffffff",
    correctLevel: QRCode.CorrectLevel.H
});
</script>
<?php endif; ?>

</body>
</html>

<?php
mysqli_stmt_close($stmtItems);
?>

