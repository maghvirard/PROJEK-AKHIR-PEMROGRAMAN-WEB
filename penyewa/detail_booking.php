<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

$id_user = (int) $_SESSION["id_user"];
$id_booking = isset($_GET["id"]) ? (int) $_GET["id"] : 0;

if ($id_booking <= 0) {
    die("ID booking tidak valid.");
}

$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.waktu_mulai,
        b.waktu_selesai,
        b.batas_pembayaran,
        b.total_harga,
        b.total_deposit,
        b.status,
        bi.durasi_jam,
        bi.harga_sewa,
        bi.subtotal,
        bi.deposit,
        s.kode_sepeda,
        s.nama_sepeda,
        k.nama_kategori
    FROM bookings b
    JOIN booking_items bi ON b.id_booking = bi.id_booking
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    JOIN bike_categories k ON s.id_kategori = k.id_kategori
    WHERE b.id_booking = ? AND b.id_user = ?
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "ii", $id_booking, $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) === 0) {
    mysqli_stmt_close($stmt);
    die("Data booking tidak ditemukan.");
}

$booking = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// Periksa pembayaran yang sudah berhasil.
$queryPembayaran = "
    SELECT COUNT(*) AS jumlah
    FROM payments
    WHERE id_booking = ?
      AND status = 'berhasil'
";

$stmtPembayaran = mysqli_prepare($conn, $queryPembayaran);
mysqli_stmt_bind_param($stmtPembayaran, "i", $id_booking);
mysqli_stmt_execute($stmtPembayaran);

$dataPembayaran = mysqli_stmt_get_result($stmtPembayaran)->fetch_assoc();
mysqli_stmt_close($stmtPembayaran);

$pembayaranBerhasil = (int)($dataPembayaran["jumlah"] ?? 0) > 0;

// Tiket hanya boleh diterbitkan jika pembayaran berhasil
// dan booking tidak dibatalkan.
$tiketTersedia = $pembayaranBerhasil
    && $booking["status"] !== "dibatalkan";

function rupiah($angka)
{
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function tanggalIndonesia($tanggal)
{
    if (empty($tanggal)) {
        return "-";
    }

    return date("d-m-Y H:i", strtotime($tanggal));
}

$statusLabel = [
    "menunggu_pembayaran" => "Menunggu Pembayaran",
    "menunggu_konfirmasi" => "Menunggu Konfirmasi",
    "dikonfirmasi" => "Dikonfirmasi",
    "berlangsung" => "Sedang Berlangsung",
    "selesai" => "Selesai",
    "dibatalkan" => "Dibatalkan"
];

$status = $booking["status"];
$labelStatus = $statusLabel[$status] ?? ucfirst(str_replace("_", " ", $status));

$totalBayar = (float)$booking["total_harga"] + (float)$booking["total_deposit"];
$kodeBooking = $booking["kode_booking"];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Booking - SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #edf5ff, #fff0f5);
            color: #34445a;
            min-height: 100vh;
            padding: 35px 18px;
        }

        .container {
            max-width: 950px;
            margin: auto;
        }

        .header {
            text-align: center;
            margin-bottom: 28px;
        }

        .header h1 {
            color: #4384d1;
            font-size: 29px;
            font-weight: 800;
        }

        .header p {
            color: #7b899a;
            font-size: 13px;
            margin-top: 7px;
        }

        .ticket {
            background: white;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 12px 35px rgba(65, 105, 155, 0.12);
        }

        .ticket-top {
            padding: 25px 30px;
            background: linear-gradient(110deg, #4384d1, #77a9e5);
            color: white;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .brand {
            font-size: 21px;
            font-weight: 800;
            letter-spacing: 1px;
        }

        .brand small {
            display: block;
            font-size: 10px;
            font-weight: 400;
            letter-spacing: 2px;
        }

        .status {
            background: #fff;
            color: #4384d1;
            padding: 9px 17px;
            border-radius: 30px;
            font-size: 11px;
            font-weight: 700;
        }

        .ticket-body {
            display: grid;
            grid-template-columns: 1.5fr 0.9fr;
        }

        .details {
            padding: 30px;
        }

        .section-title {
            color: #4384d1;
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 18px;
        }

        .booking-code {
            background: #f1f7ff;
            border: 1px dashed #8bb5e8;
            border-radius: 13px;
            padding: 15px;
            margin-bottom: 25px;
        }

        .booking-code small {
            display: block;
            color: #8292a7;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .booking-code strong {
            color: #4384d1;
            font-size: 17px;
            letter-spacing: 1px;
            overflow-wrap: anywhere;
        }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 19px 15px;
        }

        .info-item small {
            display: block;
            color: #91a0b2;
            font-size: 10px;
            margin-bottom: 5px;
        }

        .info-item strong {
            color: #40536b;
            font-size: 12px;
            font-weight: 600;
        }

        .divider {
            border: none;
            border-top: 1px dashed #dce5ef;
            margin: 27px 0;
        }

        .price-row {
            display: flex;
            justify-content: space-between;
            gap: 12px;
            margin-bottom: 12px;
            font-size: 12px;
        }

        .price-row span:first-child {
            color: #8492a4;
        }

        .price-row strong {
            color: #40536b;
        }

        .total {
            background: #fff0f5;
            padding: 17px;
            border-radius: 13px;
            margin-top: 18px;
        }

        .total span {
            display: block;
            color: #9b7184;
            font-size: 11px;
        }

        .total strong {
            display: block;
            color: #df82a4;
            font-size: 22px;
            margin-top: 4px;
        }

        .payment-deadline {
            background: #fff8e9;
            color: #a47a35;
            padding: 13px;
            border-radius: 11px;
            margin-top: 15px;
            font-size: 11px;
            line-height: 1.7;
        }

        .qr-panel {
            background: #f7faff;
            border-left: 1px dashed #d7e2f0;
            padding: 30px 20px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
        }

        .qr-panel h3 {
            color: #4384d1;
            font-size: 15px;
            margin-bottom: 8px;
        }

        .qr-panel p {
            color: #91a0b2;
            font-size: 10px;
            line-height: 1.7;
            margin-bottom: 17px;
        }

        #qrcode {
            background: white;
            padding: 12px;
            border-radius: 12px;
            min-width: 194px;
            min-height: 194px;
            display: flex;
            justify-content: center;
            align-items: center;
        }

        #barcode {
            width: 100%;
            max-width: 230px;
            height: 65px;
            margin-top: 18px;
        }

        .qr-code-text {
            color: #71849c;
            font-size: 10px;
            margin-top: 7px;
            overflow-wrap: anywhere;
        }

        .ticket-footer {
            padding: 20px 30px;
            background: #fbfcff;
            border-top: 1px dashed #dce5ef;
            text-align: center;
            color: #91a0b2;
            font-size: 10px;
            line-height: 1.8;
        }

        .locked-panel {
            width: 100%;
            background: #fff;
            border: 1px dashed #e5c5d3;
            border-radius: 14px;
            padding: 22px 15px;
            color: #a34d77;
        }

        .locked-panel h3 {
            color: #bd6f91;
            margin-bottom: 9px;
        }

        .locked-panel p {
            margin: 0;
        }

        .actions {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin-top: 25px;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-block;
            padding: 12px 22px;
            border-radius: 30px;
            text-decoration: none;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            border: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #4384d1;
            color: white;
        }

        .btn-secondary {
            background: #f4dce7;
            color: #bd6f91;
        }

        @media (max-width: 700px) {
            .ticket-body {
                grid-template-columns: 1fr;
            }

            .qr-panel {
                border-left: none;
                border-top: 1px dashed #d7e2f0;
            }

            .details {
                padding: 23px 20px;
            }

            .ticket-top {
                padding: 22px;
            }

            .info-grid {
                grid-template-columns: 1fr 1fr;
            }
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }

            .container {
                max-width: 100%;
            }

            .ticket {
                box-shadow: none;
                border: 1px solid #ddd;
            }

            .actions {
                display: none;
            }
        }
    </style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Detail Pemesanan</h1>
        <p>Terima kasih telah memilih SaVi Ride untuk perjalananmu!</p>
    </div>

    <div class="ticket">

        <div class="ticket-top">
            <div class="brand">
                SaVi Ride
                <small>PADANG BIKE RENTAL</small>
            </div>

            <div class="status">
                <?= htmlspecialchars($labelStatus) ?>
            </div>
        </div>

        <div class="ticket-body">

            <div class="details">

                <h2 class="section-title">Informasi Booking</h2>

                <div class="booking-code">
                    <small>KODE PEMESANAN</small>
                    <strong><?= htmlspecialchars($kodeBooking) ?></strong>
                </div>

                <div class="info-grid">

                    <div class="info-item">
                        <small>Nama Sepeda</small>
                        <strong><?= htmlspecialchars($booking["nama_sepeda"]) ?></strong>
                    </div>

                    <div class="info-item">
                        <small>Kode Sepeda</small>
                        <strong><?= htmlspecialchars($booking["kode_sepeda"]) ?></strong>
                    </div>

                    <div class="info-item">
                        <small>Kategori</small>
                        <strong><?= htmlspecialchars($booking["nama_kategori"]) ?></strong>
                    </div>

                    <div class="info-item">
                        <small>Durasi Sewa</small>
                        <strong><?= (int)$booking["durasi_jam"] ?> Jam</strong>
                    </div>

                    <div class="info-item">
                        <small>Waktu Pengambilan</small>
                        <strong><?= tanggalIndonesia($booking["waktu_mulai"]) ?></strong>
                    </div>

                    <div class="info-item">
                        <small>Waktu Pengembalian</small>
                        <strong><?= tanggalIndonesia($booking["waktu_selesai"]) ?></strong>
                    </div>

                </div>

                <hr class="divider">

                <h2 class="section-title">Rincian Biaya</h2>

                <div class="price-row">
                    <span>Harga Sewa / Jam</span>
                    <strong><?= rupiah($booking["harga_sewa"]) ?></strong>
                </div>

                <div class="price-row">
                    <span>Subtotal Sewa</span>
                    <strong><?= rupiah($booking["subtotal"]) ?></strong>
                </div>

                <div class="price-row">
                    <span>Deposit</span>
                    <strong><?= rupiah($booking["deposit"]) ?></strong>
                </div>

                <div class="price-row">
                    <span>Total Sewa</span>
                    <strong><?= rupiah($booking["total_harga"]) ?></strong>
                </div>

                <div class="price-row">
                    <span>Total Deposit</span>
                    <strong><?= rupiah($booking["total_deposit"]) ?></strong>
                </div>

                <div class="total">
                    <span>Total yang Harus Dibayar</span>
                    <strong><?= rupiah($totalBayar) ?></strong>
                </div>

                <?php if (!$pembayaranBerhasil && $status !== "dibatalkan"): ?>
                    <div class="payment-deadline">
                        <strong>Batas Pembayaran</strong><br>
                        <?= tanggalIndonesia($booking["batas_pembayaran"]) ?>
                        <br>
                        Selesaikan pembayaran dan tunggu verifikasi admin
                        untuk mendapatkan E-Ticket.
                    </div>
                <?php endif; ?>

            </div>

            <div class="qr-panel">

                <?php if ($tiketTersedia): ?>

                    <h3>E-Ticket SaVi Ride</h3>

                    <p>
                        Pembayaran telah berhasil diverifikasi.
                        Tunjukkan QR Code ini kepada petugas.
                    </p>

                    <div id="qrcode"></div>

                    <div class="qr-code-text">
                        <?= htmlspecialchars($kodeBooking) ?>
                    </div>

                    <svg id="barcode"></svg>

                    <p style="margin-top: 10px;">
                        Gunakan kode ini sebagai identitas booking.
                    </p>

                <?php else: ?>

                    <div class="locked-panel">
                        <h3>E-Ticket Belum Tersedia</h3>

                        <?php if ($status === "dibatalkan"): ?>
                            <p>
                                Booking ini telah dibatalkan.
                                E-Ticket tidak berlaku.
                            </p>
                        <?php elseif ($pembayaranBerhasil === false): ?>
                            <p>
                                E-Ticket akan tersedia setelah pembayaran
                                berhasil diverifikasi oleh admin.
                            </p>
                        <?php endif; ?>
                    </div>

                <?php endif; ?>

            </div>

        </div>

        <div class="ticket-footer">
            <strong>SaVi Ride - Padang Bike Rental</strong><br>
            Terima kasih telah menggunakan layanan kami.<br>

            <?php if ($tiketTersedia): ?>
                Simpan E-Ticket ini dan tunjukkan kepada karyawan.
            <?php else: ?>
                Selesaikan pembayaran untuk mendapatkan E-Ticket.
            <?php endif; ?>
        </div>

    </div>

    <div class="actions">
        <a href="dashboard.php" class="btn btn-secondary">
            Kembali ke Dashboard
        </a>

        <?php if (!$pembayaranBerhasil && $status !== "dibatalkan"): ?>
            <a href="pembayaran.php?id_booking=<?= $id_booking ?>" class="btn btn-primary">
                Bayar Sekarang
            </a>
        <?php endif; ?>

        <?php if ($tiketTersedia): ?>
            <button onclick="window.print()" class="btn btn-primary">
                Cetak E-Ticket
            </button>
        <?php endif; ?>
    </div>

</div>

<?php if ($tiketTersedia): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jsbarcode/3.11.6/JsBarcode.all.min.js"></script>

<script>
const kodeBooking = <?= json_encode($kodeBooking) ?>;

if (typeof QRCode !== "undefined") {
    new QRCode(document.getElementById("qrcode"), {
        text: kodeBooking,
        width: 170,
        height: 170,
        colorDark: "#34445a",
        colorLight: "#ffffff",
        correctLevel: QRCode.CorrectLevel.H
    });
}

if (typeof JsBarcode !== "undefined") {
    JsBarcode("#barcode", kodeBooking, {
        format: "CODE128",
        lineColor: "#34445a",
        width: 1.5,
        height: 48,
        displayValue: false,
        margin: 5
    });
}
</script>
<?php endif; ?>

</body>
</html>

