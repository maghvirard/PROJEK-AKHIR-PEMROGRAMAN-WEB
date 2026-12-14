<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

$query = "
    SELECT
        bi.id_booking_item,
        bi.durasi_jam,
        bi.waktu_mulai_aktual,
        bi.waktu_selesai_aktual,
        bs.nama_sepeda,
        bs.kode_sepeda,
        b.kode_booking,
        u.nama AS nama_penyewa,
        u.no_hp
    FROM booking_items bi
    INNER JOIN bookings b
        ON bi.id_booking = b.id_booking
    INNER JOIN users u
        ON b.id_user = u.id_user
    INNER JOIN bikes bs
        ON bi.id_sepeda = bs.id_sepeda
    INNER JOIN rental_handovers rh
        ON bi.id_booking_item = rh.id_booking_item
    LEFT JOIN returns r
        ON bi.id_booking_item = r.id_booking_item
    WHERE b.status = 'berlangsung'
      AND bs.status = 'disewa'
      AND bi.waktu_selesai_aktual IS NOT NULL
      AND r.id_return IS NULL
    ORDER BY bi.waktu_selesai_aktual ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die(
        "Gagal mengambil data pengembalian: " .
        htmlspecialchars(mysqli_error($conn), ENT_QUOTES, "UTF-8")
    );
}

$jumlahMenunggu = mysqli_num_rows($result);

function ePengembalian($nilai)
{
    return htmlspecialchars((string) $nilai, ENT_QUOTES, "UTF-8");
}

function rupiahPengembalian($nilai)
{
    return "Rp" . number_format((float) $nilai, 0, ",", ".");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengembalian Sepeda | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f8ff;
            color: #26364a;
        }

        .main-content {
            margin-left: 255px;
            min-height: 100vh;
            padding: 35px 40px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 27px;
        }

        .breadcrumb {
            color: #3979cf;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .page-title {
            color: #26364a;
            font-size: 25px;
            font-weight: 800;
        }

        .page-subtitle {
            margin-top: 7px;
            color: #8996a8;
            font-size: 12px;
            line-height: 1.7;
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 15px;
            border: 1px solid #edf1f7;
            border-radius: 13px;
            background: #fff;
            color: #53657c;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .user-avatar {
            width: 35px;
            height: 35px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #fff0f6;
            color: #df6d9f;
            font-weight: 800;
        }

        .welcome-card {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            padding: 24px 27px;
            margin-bottom: 23px;
            border: 1px solid #dceafa;
            border-radius: 18px;
            background: linear-gradient(110deg, #eaf3ff, #fff0f6);
        }

        .welcome-card h2 {
            color: #245da9;
            font-size: 17px;
            font-weight: 700;
        }

        .welcome-card p {
            max-width: 650px;
            margin-top: 7px;
            color: #71839b;
            font-size: 11px;
            line-height: 1.8;
        }

        .welcome-icon {
            width: 54px;
            height: 54px;
            min-width: 54px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px;
            background: #fff;
            color: #3979cf;
            font-size: 23px;
            font-weight: 800;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 22px;
            margin-bottom: 24px;
            border: 1px solid #edf1f7;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 8px 25px rgba(36,93,169,.04);
        }

        .stat-icon {
            width: 49px;
            height: 49px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 14px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 21px;
            font-weight: 800;
        }

        .stat-label {
            color: #8996a8;
            font-size: 10px;
            font-weight: 600;
        }

        .stat-value {
            margin-top: 3px;
            color: #26364a;
            font-size: 23px;
            font-weight: 800;
        }

        .card {
            padding: 25px;
            border: 1px solid #edf1f7;
            border-radius: 18px;
            background: #fff;
            box-shadow: 0 8px 28px rgba(36,93,169,.045);
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 15px;
            margin-bottom: 21px;
        }

        .section-heading h2 {
            color: #26364a;
            font-size: 16px;
            font-weight: 700;
        }

        .section-heading p {
            margin-top: 5px;
            color: #8996a8;
            font-size: 11px;
            line-height: 1.7;
        }

        .count-badge {
            padding: 8px 12px;
            border-radius: 20px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .alert-success {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px 17px;
            margin-bottom: 20px;
            border: 1px solid #ccebdc;
            border-radius: 11px;
            background: #eaf8f1;
            color: #21845a;
            font-size: 11px;
            font-weight: 600;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
            border: 1px solid #edf1f7;
            border-radius: 12px;
        }

        table {
            width: 100%;
            min-width: 1120px;
            border-collapse: collapse;
            text-align: left;
        }

        thead {
            background: #f5f8fd;
        }

        th {
            padding: 15px 13px;
            color: #71839b;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            padding: 16px 13px;
            border-top: 1px solid #edf1f7;
            color: #53657c;
            font-size: 10px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfcff;
        }

        .number-cell {
            color: #3979cf;
            font-weight: 700;
        }

        .booking-code {
            color: #245da9;
            font-weight: 700;
            white-space: nowrap;
        }

        .customer-name {
            color: #34465d;
            font-weight: 700;
        }

        .bike-name {
            color: #34465d;
            font-weight: 600;
        }

        .muted {
            display: block;
            margin-top: 4px;
            color: #9aa5b4;
            font-size: 9px;
        }

        .time-badge {
            display: inline-block;
            padding: 7px 10px;
            border-radius: 20px;
            font-size: 9px;
            font-weight: 700;
            white-space: nowrap;
        }

        .time-late {
            background: #fff0f0;
            color: #d64d4d;
        }

        .time-safe {
            background: #eaf8f1;
            color: #21845a;
        }

        .action-link {
            display: inline-block;
            padding: 9px 12px;
            border-radius: 9px;
            background: #3979cf;
            color: #fff;
            text-decoration: none;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
            transition: .2s;
        }

        .action-link:hover {
            background: #245da9;
        }

        .empty-state {
            padding: 45px 20px;
            text-align: center;
        }

        .empty-icon {
            width: 58px;
            height: 58px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 14px;
            border-radius: 18px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 25px;
            font-weight: 700;
        }

        .empty-state h3 {
            color: #34465d;
            font-size: 14px;
        }

        .empty-state p {
            margin-top: 7px;
            color: #8996a8;
            font-size: 11px;
        }

        .footer {
            margin-top: 30px;
            padding: 20px 10px 5px;
            border-top: 1px solid #e5ebf3;
            color: #9aa5b4;
            font-size: 10px;
            text-align: center;
        }

        @media (max-width: 1100px) {
            .main-content {
                margin-left: 255px;
                padding: 28px 23px;
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
                padding: 23px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-title {
                font-size: 21px;
            }

            .welcome-card {
                padding: 19px;
            }

            .card {
                padding: 17px;
            }

            .section-heading {
                flex-direction: column;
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
            <h1 class="page-title">Pengembalian Sepeda</h1>
            <p class="page-subtitle">
                Kelola proses pengembalian sepeda dan periksa batas waktu
                penyewaan setiap pelanggan.
            </p>
        </div>

        <div class="user-info">
            <div class="user-avatar">K</div>
            <span>Panel Karyawan</span>
        </div>
    </header>

    <section class="welcome-card">
        <div>
            <h2>Pengelolaan Pengembalian</h2>
            <p>
                Periksa sepeda yang sedang disewa, cocokkan data penyewa,
                dan lanjutkan pemeriksaan kondisi sepeda ketika dikembalikan.
                Perhatikan waktu pengembalian untuk mengetahui kemungkinan
                keterlambatan.
            </p>
        </div>

        <div class="welcome-icon">S</div>
    </section>

    <section class="stat-card">
        <div class="stat-icon">B</div>
        <div>
            <div class="stat-label">Sepeda Menunggu Pengembalian</div>
            <div class="stat-value"><?= $jumlahMenunggu ?></div>
        </div>
    </section>

    <section class="card">

        <div class="section-heading">
            <div>
                <h2>Daftar Pengembalian</h2>
                <p>
                    Pilih sepeda untuk memeriksa kondisi dan menyelesaikan
                    proses pengembalian.
                </p>
            </div>

            <div class="count-badge">
                <?= $jumlahMenunggu ?> Sepeda
            </div>
        </div>

        <?php if (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
            <div class="alert-success">
                <strong>✓</strong>
                Pengembalian sepeda berhasil diproses.
            </div>
        <?php endif; ?>

        <?php if ($jumlahMenunggu > 0): ?>

            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Kode Booking</th>
                            <th>Nama Penyewa</th>
                            <th>No. HP</th>
                            <th>Sepeda</th>
                            <th>Waktu Penyerahan</th>
                            <th>Batas Pengembalian</th>
                            <th>Status Waktu</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;

                    while ($row = mysqli_fetch_assoc($result)):
                        $batas = strtotime($row["waktu_selesai_aktual"]);
                        $terlambat = time() > $batas;
                    ?>
                        <tr>
                            <td class="number-cell"><?= $no++ ?></td>

                            <td>
                                <span class="booking-code">
                                    <?= ePengembalian($row["kode_booking"]) ?>
                                </span>
                            </td>

                            <td>
                                <span class="customer-name">
                                    <?= ePengembalian($row["nama_penyewa"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= ePengembalian($row["no_hp"] ?? "-") ?>
                            </td>

                            <td>
                                <span class="bike-name">
                                    <?= ePengembalian($row["nama_sepeda"]) ?>
                                </span>
                                <span class="muted">
                                    <?= ePengembalian($row["kode_sepeda"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= ePengembalian($row["waktu_mulai_aktual"]) ?>
                            </td>

                            <td>
                                <?= ePengembalian($row["waktu_selesai_aktual"]) ?>
                            </td>

                            <td>
                                <?php if ($terlambat): ?>
                                    <span class="time-badge time-late">
                                        Terlambat
                                    </span>
                                <?php else: ?>
                                    <span class="time-badge time-safe">
                                        Belum Terlambat
                                    </span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <a
                                    class="action-link"
                                    href="proses_pengembalian.php?id=<?= (int) $row["id_booking_item"] ?>"
                                >
                                    Proses Pengembalian →
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty-state">
                <div class="empty-icon">✓</div>
                <h3>Tidak Ada Pengembalian</h3>
                <p>
                    Saat ini tidak ada sepeda yang menunggu proses pengembalian.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

<?php mysqli_free_result($result); ?>

</body>
</html>
