
<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");
$tokenCSRF = buatTokenCSRF();
$statusHalaman = $_GET["status"] ?? "";

// Mengambil seluruh data denda
$query = "
    SELECT
        f.id_denda,
        f.jenis_denda,
        f.jumlah_denda,
        f.keterangan,
        f.status_pembayaran,
        f.tanggal_pembayaran,
        r.waktu_pengembalian,
        bi.id_booking_item,
        b.kode_booking,
        u.nama,
        s.nama_sepeda
    FROM fines f
    INNER JOIN returns r ON f.id_return = r.id_return
    INNER JOIN booking_items bi ON r.id_booking_item = bi.id_booking_item
    INNER JOIN bookings b ON bi.id_booking = b.id_booking
    INNER JOIN users u ON b.id_user = u.id_user
    INNER JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    ORDER BY f.created_at DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data denda: " . mysqli_error($conn));
}

// Mengambil pengembalian sepeda rusak yang belum memiliki denda
$query_rusak = "
    SELECT
        r.id_return,
        bi.id_booking_item,
        b.kode_booking,
        u.nama,
        s.nama_sepeda,
        r.kondisi_sepeda
    FROM returns r
    JOIN booking_items bi ON r.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    WHERE r.kondisi_sepeda IN ('rusak', 'perlu_perawatan')
    AND NOT EXISTS (
        SELECT 1
        FROM fines f
        WHERE f.id_return = r.id_return
        AND f.jenis_denda = 'kerusakan'
    )
    ORDER BY r.waktu_pengembalian DESC
";

$result_rusak = mysqli_query($conn, $query_rusak);

if (!$result_rusak) {
    die("Gagal mengambil data kerusakan: " . mysqli_error($conn));
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

function tanggalAdminDenda($tanggal) {
    if (empty($tanggal)) {
        return "-";
    }

    return date("d-m-Y H:i", strtotime($tanggal));
}

$totalDenda = mysqli_num_rows($result);
$totalKerusakan = mysqli_num_rows($result_rusak);
$totalBelumDibayar = 0;
$totalSudahDibayar = 0;
$totalPotongDeposit = 0;

// Menghitung ringkasan status denda
mysqli_data_seek($result, 0);

while ($item = mysqli_fetch_assoc($result)) {
    if ($item["status_pembayaran"] === "belum_dibayar") {
        $totalBelumDibayar++;
    } elseif ($item["status_pembayaran"] === "sudah_dibayar") {
        $totalSudahDibayar++;
    } elseif ($item["status_pembayaran"] === "dipotong_deposit") {
        $totalPotongDeposit++;
    }
}

mysqli_data_seek($result, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Denda - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354b;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #245da9;
            font-size: 25px;
            font-weight: 700;
        }

        .page-header p {
            color: #8290a5;
            font-size: 13px;
            margin-top: 5px;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 10px 16px;
            border-radius: 9px;
            background: #eaf3ff;
            color: #245da9;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .back-link:hover {
            background: #dceaff;
        }

        .alert { padding: 13px 16px; border-radius: 9px; margin-bottom: 20px; font-size: 12px; font-weight: 500; }
        .alert-success { background: #e8f8f1; color: #258a65; border: 1px solid #c8ebdc; }
        .alert-error { background: #fff0f0; color: #c34c58; border: 1px solid #f3d0d3; }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #fff;
            padding: 20px;
            border-radius: 14px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 14px rgba(35, 75, 125, .04);
        }

        .summary-card p {
            color: #8290a5;
            font-size: 12px;
            margin-bottom: 9px;
        }

        .summary-card h2 {
            color: #245da9;
            font-size: 25px;
            font-weight: 700;
        }

        .summary-card.pink h2 {
            color: #df6d9f;
        }

        .summary-card.orange h2 {
            color: #d58a36;
        }

        .summary-card.green h2 {
            color: #279b75;
        }

        .section-card {
            background: #fff;
            border-radius: 15px;
            padding: 24px;
            margin-bottom: 25px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 14px rgba(35, 75, 125, .04);
        }

        .section-heading {
            margin-bottom: 20px;
        }

        .section-heading h2 {
            color: #245da9;
            font-size: 17px;
            font-weight: 700;
        }

        .section-heading p {
            color: #8b97a9;
            font-size: 12px;
            margin-top: 5px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            background: #f1f6ff;
            color: #245da9;
            font-size: 11px;
            font-weight: 700;
            text-align: left;
            padding: 14px 12px;
            white-space: nowrap;
        }

        td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf1f7;
            color: #536176;
            font-size: 12px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fafcff;
        }

        .booking-code {
            color: #245da9;
            font-weight: 600;
            white-space: nowrap;
        }

        .bike-name {
            color: #34445a;
            font-weight: 500;
        }

        .condition-badge,
        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .condition-rusak {
            background: #fff0f0;
            color: #d34e5b;
        }

        .condition-perawatan {
            background: #fff5e8;
            color: #bd812d;
        }

        .status-belum {
            background: #fff4e5;
            color: #c47b21;
        }

        .status-lunas {
            background: #e8f8f1;
            color: #258a65;
        }

        .status-deposit {
            background: #eaf3ff;
            color: #3979cf;
        }

        .status-lain {
            background: #f0f1f5;
            color: #687386;
        }

        .damage-form {
            min-width: 210px;
        }

        .damage-form label {
            display: block;
            color: #59677b;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .damage-form input,
        .damage-form textarea {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #dce4ef;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            outline: none;
            margin-bottom: 10px;
        }

        .damage-form input:focus,
        .damage-form textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        .damage-form textarea {
            resize: vertical;
            min-height: 65px;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 8px;
            padding: 9px 13px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: .2s;
        }

        .btn-pink {
            background: #ef8eb8;
            color: #fff;
        }

        .btn-pink:hover {
            background: #df6d9f;
        }

        .btn-blue {
            background: #3979cf;
            color: #fff;
        }

        .btn-blue:hover {
            background: #245da9;
        }

        .empty-state {
            text-align: center;
            padding: 28px 15px;
            color: #929eae;
            font-size: 12px;
        }

        .action-note {
            color: #258a65;
            font-size: 11px;
            font-weight: 600;
        }

        .money {
            color: #245da9;
            font-weight: 700;
            white-space: nowrap;
        }

        @media (max-width: 1100px) {

        .summary-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 550px) {
            .main-content {
                padding: 16px;
            }

        .summary-grid {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .summary-card {
                padding: 15px;
            }

            .summary-card h2 {
                font-size: 21px;
            }

            .section-card {
                padding: 16px;
            }

            .page-header h1 {
                font-size: 21px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">
    <?php if ($statusHalaman === "berhasil"): ?>
        <div class="alert alert-success">Data denda berhasil diproses.</div>
    <?php elseif ($statusHalaman === "gagal"): ?>
        <div class="alert alert-error">Proses denda gagal. Silakan periksa kembali.</div>
    <?php endif; ?>

    <div class="page-header">
        <div>
            <h1>Manajemen Denda</h1>
            <p>Kelola denda kerusakan dan pembayaran denda penyewaan sepeda.</p>
        </div>

        <a href="index.php" class="back-link">
            Kembali ke Dashboard
        </a>
    </div>

    <div class="summary-grid">
        <div class="summary-card">
            <p>Total Data Denda</p>
            <h2><?= $totalDenda; ?></h2>
        </div>

        <div class="summary-card pink">
            <p>Kerusakan Belum Dicatat</p>
            <h2><?= $totalKerusakan; ?></h2>
        </div>

        <div class="summary-card orange">
            <p>Belum Dibayar</p>
            <h2><?= $totalBelumDibayar; ?></h2>
        </div>

        <div class="summary-card green">
            <p>Sudah Dibayar / Deposit</p>
            <h2><?= $totalSudahDibayar + $totalPotongDeposit; ?></h2>
        </div>
    </div>

    <section class="section-card">
        <div class="section-heading">
            <h2>Pengembalian Sepeda yang Mengalami Kerusakan</h2>
            <p>Catat denda untuk sepeda yang dikembalikan dalam kondisi rusak atau perlu perawatan.</p>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Booking</th>
                        <th>Penyewa</th>
                        <th>Sepeda</th>
                        <th>Kondisi</th>
                        <th>Formulir Denda</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result_rusak) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($rusak = mysqli_fetch_assoc($result_rusak)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <span class="booking-code">
                                        <?= htmlspecialchars($rusak["kode_booking"]); ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($rusak["nama"]); ?></td>

                                <td>
                                    <span class="bike-name">
                                        <?= htmlspecialchars($rusak["nama_sepeda"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if ($rusak["kondisi_sepeda"] === "rusak"): ?>
                                        <span class="condition-badge condition-rusak">
                                            Rusak
                                        </span>
                                    <?php else: ?>
                                        <span class="condition-badge condition-perawatan">
                                            Perlu Perawatan
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <form
                                        class="damage-form"
                                        action="../actions/tambah_denda_kerusakan.php"
                                        method="POST"
                                        onsubmit="return confirm('Simpan denda kerusakan ini?')"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCSRF); ?>">
                                        <input
                                            type="hidden"
                                            name="id_return"
                                            value="<?= (int)$rusak["id_return"]; ?>"
                                        >

                                        <label>Nominal Denda (Rp)</label>
                                        <input
                                            type="number"
                                            name="jumlah_denda"
                                            min="1"
                                            step="0.01"
                                            placeholder="Masukkan nominal"
                                            required
                                        >

                                        <label>Keterangan</label>
                                        <textarea
                                            name="keterangan"
                                            placeholder="Jelaskan kondisi kerusakan..."
                                            required
                                        ></textarea>

                                        <button type="submit" class="btn btn-pink">
                                            Simpan Denda
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                Tidak ada pengembalian rusak yang belum dicatat dendanya.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="section-card">
        <div class="section-heading">
            <h2>Riwayat Seluruh Denda</h2>
            <p>Daftar denda yang tercatat beserta status pembayaran dan tindakan verifikasi.</p>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Booking</th>
                        <th>Nama Penyewa</th>
                        <th>Sepeda</th>
                        <th>Jenis Denda</th>
                        <th>Jumlah Denda</th>
                        <th>Keterangan</th>
                        <th>Status Pembayaran</th>
                        <th>Tanggal Pengembalian</th>
                        <th>Tanggal Pembayaran</th>
                        <th>Tindakan</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (mysqli_num_rows($result) > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($denda = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td>
                                    <span class="booking-code">
                                        <?= htmlspecialchars($denda["kode_booking"]); ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($denda["nama"]); ?></td>

                                <td>
                                    <span class="bike-name">
                                        <?= htmlspecialchars($denda["nama_sepeda"]); ?>
                                    </span>
                                </td>

                                <td><?= htmlspecialchars($denda["jenis_denda"]); ?></td>

                                <td>
                                    <span class="money">
                                        <?= rupiah($denda["jumlah_denda"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($denda["keterangan"] ?? "-"); ?>
                                </td>

                                <td>
                                    <?php if ($denda["status_pembayaran"] === "belum_dibayar"): ?>
                                        <span class="status-badge status-belum">
                                            Belum Dibayar
                                        </span>
                                    <?php elseif ($denda["status_pembayaran"] === "sudah_dibayar"): ?>
                                        <span class="status-badge status-lunas">
                                            Sudah Dibayar
                                        </span>
                                    <?php elseif ($denda["status_pembayaran"] === "dipotong_deposit"): ?>
                                        <span class="status-badge status-deposit">
                                            Dipotong Deposit
                                        </span>
                                    <?php else: ?>
                                        <span class="status-badge status-lain">
                                            <?= htmlspecialchars($denda["status_pembayaran"]); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?= tanggalAdminDenda($denda["waktu_pengembalian"]); ?>
                                </td>

                                <td>
                                    <?= tanggalAdminDenda($denda["tanggal_pembayaran"]); ?>
                                </td>

                                <td>
                                    <?php if ($denda["status_pembayaran"] === "belum_dibayar"): ?>
                                        <form
                                            action="../actions/verifikasi_denda.php"
                                            method="POST"
                                            onsubmit="return confirm('Verifikasi pembayaran denda ini?')"
                                        >
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCSRF); ?>">
                                            <input
                                                type="hidden"
                                                name="id_denda"
                                                value="<?= (int)$denda["id_denda"]; ?>"
                                            >

                                            <button type="submit" class="btn btn-blue">
                                                Tandai Sudah Dibayar
                                            </button>
                                        </form>

                                    <?php elseif ($denda["status_pembayaran"] === "dipotong_deposit"): ?>
                                        <span class="action-note">
                                            Dipotong dari Deposit
                                        </span>

                                    <?php elseif ($denda["status_pembayaran"] === "sudah_dibayar"): ?>
                                        <span class="action-note">
                                            Sudah Dibayar
                                        </span>

                                    <?php else: ?>
                                        <span class="action-note">
                                            Sudah Diproses
                                        </span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="11" class="empty-state">
                                Belum ada data denda.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>



