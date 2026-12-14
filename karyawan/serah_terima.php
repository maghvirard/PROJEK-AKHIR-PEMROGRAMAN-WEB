<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

// Mengambil booking yang sudah dikonfirmasi.
$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        u.nama AS nama_penyewa,
        u.no_hp,
        GROUP_CONCAT(
            CONCAT(bs.nama_sepeda, ' (', bi.durasi_jam, ' jam)')
            SEPARATOR ', '
        ) AS daftar_sepeda
    FROM bookings b
    INNER JOIN users u
        ON b.id_user = u.id_user
    INNER JOIN booking_items bi
        ON b.id_booking = bi.id_booking
    INNER JOIN bikes bs
        ON bi.id_sepeda = bs.id_sepeda
    WHERE b.status = 'dikonfirmasi'
    GROUP BY
        b.id_booking,
        b.kode_booking,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        u.nama,
        u.no_hp
    ORDER BY b.waktu_mulai ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data booking: " . mysqli_error($conn));
}

$totalBooking = mysqli_num_rows($result);

function e($nilai)
{
    return htmlspecialchars((string)$nilai, ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Serah Terima Sepeda | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --blue: #3979cf;
            --blue-dark: #245da9;
            --blue-light: #eaf3ff;
            --pink: #ef8eb8;
            --pink-dark: #df6d9f;
            --pink-light: #fff0f6;
            --text: #26364b;
            --muted: #8491a3;
            --border: #e9edf4;
            --background: #f5f8fd;
            --white: #ffffff;
            --shadow: 0 8px 28px rgba(37, 79, 130, .06);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        .main-content {
            margin-left: 255px;
            min-height: 100vh;
            padding: 32px 38px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 28px;
        }

        .breadcrumb {
            margin-bottom: 6px;
            color: var(--muted);
            font-size: 11px;
        }

        .page-title {
            color: var(--blue-dark);
            font-size: 25px;
            font-weight: 800;
        }

        .page-subtitle {
            margin-top: 6px;
            color: var(--muted);
            font-size: 12px;
            line-height: 1.7;
        }

        .user-box {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 9px 14px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 14px;
            white-space: nowrap;
        }

        .user-avatar {
            width: 38px;
            height: 38px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: var(--pink-light);
            color: var(--pink-dark);
            font-weight: 800;
        }

        .user-name {
            font-size: 11px;
            font-weight: 700;
        }

        .user-role {
            margin-top: 2px;
            color: var(--muted);
            font-size: 10px;
        }

        .welcome-card {
            position: relative;
            overflow: hidden;
            padding: 25px 28px;
            margin-bottom: 25px;
            border-radius: 18px;
            color: var(--white);
            background: linear-gradient(110deg, #245da9, #3979cf 72%, #659de0);
            box-shadow: 0 10px 25px rgba(36, 93, 169, .13);
        }

        .welcome-card::after {
            content: "";
            position: absolute;
            width: 170px;
            height: 170px;
            top: -90px;
            right: -25px;
            border: 25px solid rgba(255,255,255,.11);
            border-radius: 50%;
        }

        .welcome-card h2 {
            position: relative;
            z-index: 1;
            margin-bottom: 6px;
            font-size: 18px;
            font-weight: 700;
        }

        .welcome-card p {
            position: relative;
            z-index: 1;
            max-width: 650px;
            color: rgba(255,255,255,.84);
            font-size: 11px;
            line-height: 1.8;
        }

        .summary-card {
            display: flex;
            align-items: center;
            gap: 16px;
            max-width: 360px;
            padding: 20px;
            margin-bottom: 25px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
        }

        .summary-icon {
            width: 52px;
            height: 52px;
            display: grid;
            place-items: center;
            border-radius: 15px;
            background: var(--blue-light);
            color: var(--blue);
            font-size: 21px;
            font-weight: 800;
        }

        .summary-label {
            color: var(--muted);
            font-size: 11px;
        }

        .summary-number {
            margin-top: 2px;
            color: var(--text);
            font-size: 25px;
            font-weight: 800;
        }

        .content-card {
            padding: 25px;
            background: var(--white);
            border: 1px solid var(--border);
            border-radius: 18px;
            box-shadow: var(--shadow);
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 22px;
        }

        .section-heading h2 {
            font-size: 16px;
            font-weight: 700;
        }

        .section-heading p {
            margin-top: 5px;
            color: var(--muted);
            font-size: 11px;
            line-height: 1.7;
        }

        .count-label {
            flex-shrink: 0;
            padding: 8px 12px;
            border-radius: 10px;
            background: var(--pink-light);
            color: var(--pink-dark);
            font-size: 10px;
            font-weight: 700;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid var(--border);
            border-radius: 13px;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
            background: var(--white);
        }

        thead {
            background: #f4f8fe;
        }

        th {
            padding: 15px 13px;
            color: #64748b;
            font-size: 10px;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 15px 13px;
            border-top: 1px solid #edf1f7;
            color: #526176;
            font-size: 10px;
            line-height: 1.8;
            vertical-align: middle;
        }

        tbody tr {
            transition: background .2s;
        }

        tbody tr:hover {
            background: #f9fbff;
        }

        .number-cell {
            color: #98a4b3;
            font-weight: 700;
        }

        .booking-code {
            display: inline-block;
            padding: 7px 9px;
            border-radius: 8px;
            background: var(--blue-light);
            color: var(--blue-dark);
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .customer-name {
            color: var(--text);
            font-weight: 700;
        }

        .bike-list {
            min-width: 145px;
            max-width: 210px;
            color: #526176;
        }

        .price {
            color: var(--text);
            font-weight: 700;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 9px;
            border-radius: 20px;
            background: #eaf8f1;
            color: #25865d;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .action-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 9px 12px;
            border-radius: 9px;
            background: var(--pink-dark);
            color: var(--white);
            font-size: 10px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
            transition: .2s;
        }

        .action-button:hover {
            background: #c95488;
            transform: translateY(-1px);
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 65px;
            height: 65px;
            display: grid;
            place-items: center;
            margin: 0 auto 15px;
            border-radius: 20px;
            background: var(--blue-light);
            color: var(--blue);
            font-size: 27px;
        }

        .empty-state h3 {
            margin-bottom: 7px;
            color: var(--text);
            font-size: 15px;
        }

        .empty-state p {
            color: var(--muted);
            font-size: 11px;
            line-height: 1.8;
        }

        .footer {
            margin-top: 35px;
            padding: 20px 10px;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 10px;
            text-align: center;
        }

        @media (max-width: 1050px) {
            .main-content {
                padding: 27px 24px;
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
                padding: 22px 16px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
                margin-bottom: 22px;
            }

            .page-title {
                font-size: 21px;
            }

            .welcome-card {
                padding: 22px 20px;
            }

            .content-card {
                padding: 18px;
            }

            .section-heading {
                flex-direction: column;
            }

            .summary-card {
                max-width: none;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_karyawan.php"; ?>

<main class="main-content">

    <header class="topbar">
        <div>
            <div class="breadcrumb">SaVi Ride / Operasional Penyewaan</div>
            <h1 class="page-title">Serah Terima Sepeda</h1>
            <p class="page-subtitle">
                Kelola booking yang siap diproses untuk penyerahan sepeda kepada penyewa.
            </p>
        </div>

        <div class="user-box">
            <div class="user-avatar">K</div>
            <div>
                <div class="user-name">Panel Karyawan</div>
                <div class="user-role">SaVi Ride</div>
            </div>
        </div>
    </header>

    <section class="welcome-card">
        <h2>Pengelolaan Serah Terima</h2>
        <p>
            Periksa informasi booking, identitas penyewa, jadwal penggunaan,
            serta sepeda yang dipesan sebelum melanjutkan proses serah terima.
            Pastikan pembayaran sudah diverifikasi admin.
        </p>
    </section>

    <section class="summary-card">
        <div class="summary-icon">B</div>
        <div>
            <div class="summary-label">Booking Menunggu Serah Terima</div>
            <div class="summary-number">
                <?= number_format($totalBooking, 0, ",", "."); ?>
            </div>
        </div>
    </section>

    <section class="content-card">

        <div class="section-heading">
            <div>
                <h2>Daftar Booking</h2>
                <p>
                    Pilih booking untuk memeriksa detail dan melanjutkan proses serah terima.
                </p>
            </div>

            <span class="count-label">
                <?= number_format($totalBooking, 0, ",", "."); ?> Booking
            </span>
        </div>

        <?php if ($totalBooking > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Booking</th>
                            <th>Nama Penyewa</th>
                            <th>No. HP</th>
                            <th>Sepeda</th>
                            <th>Waktu Pengambilan</th>
                            <th>Waktu Pengembalian</th>
                            <th>Total Sewa</th>
                            <th>Deposit</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td class="number-cell">
                                    <?= $no++; ?>
                                </td>

                                <td>
                                    <span class="booking-code">
                                        <?= e($row["kode_booking"]); ?>
                                    </span>
                                </td>

                                <td class="customer-name">
                                    <?= e($row["nama_penyewa"]); ?>
                                </td>

                                <td>
                                    <?= e($row["no_hp"]); ?>
                                </td>

                                <td class="bike-list">
                                    <?= e($row["daftar_sepeda"]); ?>
                                </td>

                                <td>
                                    <?= e($row["waktu_mulai"]); ?>
                                </td>

                                <td>
                                    <?= e($row["waktu_selesai"]); ?>
                                </td>

                                <td class="price">
                                    Rp<?= number_format((float)$row["total_harga"], 0, ",", "."); ?>
                                </td>

                                <td class="price">
                                    Rp<?= number_format((float)$row["total_deposit"], 0, ",", "."); ?>
                                </td>

                                <td>
                                    <span class="status-badge">
                                        Dikonfirmasi
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="proses_serah_terima.php?id=<?= (int)$row["id_booking"]; ?>"
                                        class="action-button"
                                    >
                                        Proses Serah Terima
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <div class="empty-icon">B</div>
                <h3>Belum Ada Booking</h3>
                <p>
                    Saat ini belum ada booking dengan status dikonfirmasi
                    yang tercatat untuk diproses.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <footer class="footer">
        &copy; <?= date("Y"); ?> SaVi Ride - Padang Rental Bike.
        Semua hak dilindungi.
    </footer>

</main>

</body>
</html>