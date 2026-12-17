
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

date_default_timezone_set("Asia/Jakarta");

$id_user = (int) $_SESSION["id_user"];
$nama = $_SESSION["nama"] ?? "Penyewa";

function escapeRiwayat($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function rupiahRiwayat($angka)
{
    return "Rp" . number_format((float) $angka, 0, ",", ".");
}

function labelStatus($status)
{
    $daftar = [
        "menunggu_pembayaran" => "Menunggu Pembayaran",
        "dikonfirmasi" => "Dikonfirmasi",
        "berlangsung" => "Sedang Berlangsung",
        "selesai" => "Selesai",
        "dibatalkan" => "Dibatalkan"
    ];

    return $daftar[$status] ?? ucfirst(str_replace("_", " ", $status));
}

function labelPembayaran($status)
{
    $daftar = [
        "menunggu" => "Menunggu Pembayaran",
        "berhasil" => "Pembayaran Berhasil",
        "gagal" => "Pembayaran Gagal"
    ];

    return $daftar[$status] ?? "Belum Ada Pembayaran";
}

// Mengambil riwayat booking milik penyewa yang sedang login
$sql = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.jenis_pengambilan,
        b.total_harga,
        b.total_deposit,
        b.status,
        (
            SELECT GROUP_CONCAT(
                DISTINCT p.status
                ORDER BY p.id_payment DESC
                SEPARATOR ', '
            )
            FROM payments p
            WHERE p.id_booking = b.id_booking
        ) AS status_pembayaran
    FROM bookings b
    WHERE b.id_user = ?
    ORDER BY b.tanggal_pesan DESC
";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $id_user);
$stmt->execute();
$result = $stmt->get_result();

$riwayat = [];

while ($booking = $result->fetch_assoc()) {
    $riwayat[] = $booking;
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Penyewaan | SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f5f7fc;
            color: #26324b;
        }

        nav {
            background: white;
            padding: 17px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 3px 15px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 25px;
            font-weight: 800;
            color: #3976d8;
            text-decoration: none;
        }

        .logo span {
            color: #f28bb5;
        }

        .nav-links {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #526078;
            font-size: 13px;
            font-weight: 600;
        }

        .nav-links a:hover,
        .nav-links a.active {
            color: #3976d8;
        }

        .container {
            width: 86%;
            max-width: 1150px;
            margin: 45px auto;
        }

        .page-heading {
            margin-bottom: 28px;
        }

        .page-heading h1 {
            font-size: 29px;
            color: #263b67;
            margin-bottom: 7px;
        }

        .page-heading p {
            color: #8993a8;
            font-size: 13px;
        }

        .booking-card {
            background: white;
            border-radius: 17px;
            padding: 25px;
            margin-bottom: 22px;
            box-shadow: 0 5px 22px rgba(42, 74, 125, 0.06);
            border: 1px solid #edf0f8;
        }

        .booking-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            padding-bottom: 17px;
            border-bottom: 1px solid #edf0f6;
        }

        .booking-code {
            color: #3976d8;
            font-weight: 700;
            font-size: 15px;
        }

        .booking-date {
            color: #9aa3b5;
            font-size: 11px;
            margin-top: 4px;
        }

        .status {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            background: #edf2ff;
            color: #3976d8;
        }

        .status.selesai,
        .status.berhasil {
            background: #e6f7ef;
            color: #23865b;
        }

        .status.dibatalkan,
        .status.gagal {
            background: #fff0f0;
            color: #d65b65;
        }

        .status.berlangsung {
            background: #fff4df;
            color: #b77a20;
        }

        .booking-content {
            padding: 20px 0;
        }

        .booking-content h3 {
            color: #33466d;
            font-size: 15px;
            margin-bottom: 13px;
        }

        .bike-item {
            background: #f7f9fe;
            border-radius: 11px;
            padding: 14px 17px;
            margin-bottom: 10px;
        }

        .bike-item strong {
            display: block;
            color: #435477;
            font-size: 13px;
        }

        .bike-item span {
            display: block;
            color: #929db1;
            font-size: 11px;
            margin-top: 5px;
        }

        .booking-details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
            margin-top: 17px;
        }

        .detail-box p {
            font-size: 11px;
            color: #9aa3b5;
            margin-bottom: 5px;
        }

        .detail-box strong {
            font-size: 12px;
            color: #405274;
        }

        .booking-footer {
            border-top: 1px solid #edf0f6;
            padding-top: 17px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
        }

        .total-label {
            color: #929db1;
            font-size: 11px;
        }

        .total-price {
            color: #3976d8;
            font-size: 19px;
            font-weight: 800;
            margin-top: 3px;
        }

        .empty-state {
            background: white;
            text-align: center;
            padding: 65px 20px;
            border-radius: 17px;
            box-shadow: 0 5px 22px rgba(42, 74, 125, 0.05);
        }

        .empty-state h3 {
            color: #405274;
            margin-bottom: 9px;
        }

        .empty-state p {
            color: #929db1;
            font-size: 12px;
            margin-bottom: 22px;
        }

        .btn {
            display: inline-block;
            background: #3976d8;
            color: white;
            text-decoration: none;
            padding: 11px 21px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
        }

        .btn:hover {
            background: #285fb8;
        }

        footer {
            text-align: center;
            padding: 25px;
            color: #9aa3b5;
            font-size: 11px;
            margin-top: 50px;
        }

        @media (max-width: 650px) {
            nav {
                padding: 15px 5%;
                align-items: flex-start;
                gap: 15px;
                flex-direction: column;
            }

            .nav-links {
                gap: 15px;
                flex-wrap: wrap;
            }

            .container {
                width: 92%;
                margin-top: 30px;
            }

            .booking-details {
                grid-template-columns: 1fr;
            }

            .booking-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<nav>
    <a href="../index.html" class="logo">SaVi<span>Ride</span></a>

    <div class="nav-links">
        <a href="dashboard.php">Dashboard</a>
        <a href="daftar_sepeda.php">Sepeda</a>
        <a href="riwayat.php" class="active">Riwayat</a>
        <a href="../logout.php">Keluar</a>
    </div>
</nav>

<main class="container">

    <div class="page-heading">
        <h1>Riwayat Penyewaan</h1>
        <p>Halo, <?= escapeRiwayat($nama); ?>. Berikut daftar penyewaan sepeda kamu.</p>
    </div>

    <?php if (count($riwayat) > 0): ?>

        <?php foreach ($riwayat as $booking): ?>

            <section class="booking-card">

                <div class="booking-header">
                    <div>
                        <div class="booking-code">
                            <?= escapeRiwayat($booking["kode_booking"]); ?>
                        </div>

                        <div class="booking-date">
                            Dipesan:
                            <?= date("d-m-Y H:i", strtotime($booking["tanggal_pesan"])); ?>
                        </div>
                    </div>

                    <?php
                    $statusClass = $booking["status"];

                    if (!in_array($statusClass, [
                        "selesai",
                        "dibatalkan",
                        "berlangsung"
                    ])) {
                        $statusClass = "menunggu";
                    }
                    ?>

                    <span class="status <?= escapeRiwayat($statusClass); ?>">
                        <?= escapeRiwayat(labelStatus($booking["status"])); ?>
                    </span>
                </div>

                <div class="booking-content">

                    <h3>Sepeda yang Disewa</h3>

                    <?php
                    $sqlItem = "
                        SELECT
                            bi.durasi_jam,
                            bi.harga_sewa,
                            bi.subtotal,
                            bi.deposit,
                            b.nama_sepeda,
                            b.kode_sepeda,
                            bc.nama_kategori
                        FROM booking_items bi
                        INNER JOIN bikes b
                            ON bi.id_sepeda = b.id_sepeda
                        INNER JOIN bike_categories bc
                            ON b.id_kategori = bc.id_kategori
                        WHERE bi.id_booking = ?
                    ";

                    $stmtItem = $conn->prepare($sqlItem);
                    $stmtItem->bind_param("i", $booking["id_booking"]);
                    $stmtItem->execute();
                    $items = $stmtItem->get_result();
                    ?>

                    <?php while ($item = $items->fetch_assoc()): ?>

                        <div class="bike-item">
                            <strong><?= escapeRiwayat($item["nama_sepeda"]); ?></strong>

                            <span>
                                <?= escapeRiwayat($item["kode_sepeda"]); ?>
                                Â· <?= escapeRiwayat($item["nama_kategori"]); ?>
                                Â· <?= (int) $item["durasi_jam"]; ?> jam
                            </span>
                        </div>

                    <?php endwhile; ?>

                    <?php $stmtItem->close(); ?>

                    <div class="booking-details">

                        <div class="detail-box">
                            <p>Waktu Mulai</p>
                            <strong>
                                <?= date("d-m-Y H:i", strtotime($booking["waktu_mulai"])); ?>
                            </strong>
                        </div>

                        <div class="detail-box">
                            <p>Waktu Selesai</p>
                            <strong>
                                <?= date("d-m-Y H:i", strtotime($booking["waktu_selesai"])); ?>
                            </strong>
                        </div>

                        <div class="detail-box">
                            <p>Jenis Pengambilan</p>
                            <strong>
                                <?= $booking["jenis_pengambilan"] === "sekarang"
                                    ? "Ambil Sekarang"
                                    : "Ambil Nanti"; ?>
                            </strong>
                        </div>

                        <div class="detail-box">
                            <p>Status Pembayaran</p>
                            <strong>
                                <?= escapeRiwayat(
                                    labelPembayaran($booking["status_pembayaran"] ?? "")
                                ); ?>
                            </strong>
                        </div>

                        <div class="detail-box">
                            <p>Total Deposit</p>
                            <strong>
                                <?= rupiahRiwayat($booking["total_deposit"]); ?>
                            </strong>
                        </div>

                    </div>

                </div>

                <div class="booking-footer">
                    <div>
                        <div class="total-label">Total Harga Sewa</div>
                        <div class="total-price">
                            <?= rupiahRiwayat($booking["total_harga"]); ?>
                        </div>
                    </div>

                    <a href="detail-riwayat.php?id_booking=<?= (int) $booking["id_booking"]; ?>" class="btn">
                        Lihat Detail
                    </a>
                </div>

            </section>

        <?php endforeach; ?>

    <?php else: ?>

        <div class="empty-state">
            <h3>Belum Ada Riwayat Penyewaan</h3>
            <p>Kamu belum memiliki transaksi penyewaan sepeda.</p>
            <a href="../sepeda.php" class="btn">Lihat Katalog Sepeda</a>
        </div>

    <?php endif; ?>

</main>

<footer>
    Â© 2026 SaVi Ride. Padang Bike Rental.
</footer>

</body>
</html>
