<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$tokenCSRF = buatTokenCSRF();

$query = "
    SELECT
        p.id_payment,
        p.id_booking,
        p.metode_pembayaran,
        p.kode_referensi,
        p.jumlah_bayar,
        p.tanggal_bayar,
        p.status AS status_pembayaran,
        p.created_at,
        p.bukti_pembayaran,
        b.kode_booking,
        b.total_harga,
        b.total_deposit,
        b.batas_pembayaran,
        b.status AS status_booking,
        b.nama_penyewa,
        b.no_hp_penyewa
    FROM payments p
    JOIN bookings b ON p.id_booking = b.id_booking

    ORDER BY p.created_at DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data pembayaran.");
}

function rupiahAdmin($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

$totalPembayaran = mysqli_num_rows($result);
$statusHalaman = $_GET["status"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pembayaran - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354d;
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
            font-size: 25px;
            color: #245da9;
            margin-bottom: 5px;
        }

        .page-header p {
            font-size: 13px;
            color: #7b8798;
        }

        .summary-card {
            background: white;
            max-width: 280px;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
            margin-bottom: 24px;
        }

        .summary-card .label {
            font-size: 12px;
            color: #8290a3;
            margin-bottom: 8px;
        }

        .summary-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #3979cf;
        }

        .table-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
        }

        .table-header {
            margin-bottom: 18px;
        }

        .table-header h2 {
            font-size: 17px;
            color: #30435f;
        }

        .table-header p {
            font-size: 12px;
            color: #8995a5;
            margin-top: 4px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1450px;
            border-collapse: collapse;
        }

        th {
            padding: 14px;
            background: #eaf3ff;
            color: #245da9;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            white-space: nowrap;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            color: #536176;
            font-size: 12px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fafcff;
        }

        .booking-code {
            color: #3979cf;
            font-weight: 600;
            white-space: nowrap;
        }

        .amount {
            color: #354965;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-menunggu {
            background: #fff3dc;
            color: #a66b13;
        }

        .badge-berhasil {
            background: #e8f8ef;
            color: #25834e;
        }

        .badge-ditolak {
            background: #fff0f3;
            color: #d94d70;
        }

        .badge-lain {
            background: #eaf3ff;
            color: #3979cf;
        }

        .bukti {
            color: #3979cf;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
        }

        .bukti:hover {
            color: #245da9;
            text-decoration: underline;
        }

        .no-bukti {
            color: #a0aaba;
            font-style: italic;
        }

        .aksi form {
            display: flex;
            gap: 7px;
        }

        .btn {
            padding: 8px 12px;
            border: none;
            border-radius: 7px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            color: white;
        }

        .setujui {
            background: #36a66b;
        }

        .setujui:hover {
            background: #278653;
        }

        .tolak {
            background: #e16b79;
        }

        .tolak:hover {
            background: #c84f60;
        }

        .no-action {
            color: #9aa5b4;
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #929eae;
        }

        .alert {
            padding: 13px 17px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #e8f8ef;
            color: #25834e;
            border: 1px solid #c8ecd6;
        }

        .alert-error {
            background: #fff0f3;
            color: #c84f60;
            border: 1px solid #f4cbd3;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 16px;
            }

            .page-header h1 {
                font-size: 21px;
            }

            .table-card {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Kelola Pembayaran</h1>
            <p>
                Halo, <?= htmlspecialchars($namaAdmin, ENT_QUOTES, "UTF-8"); ?>.
                Periksa dan kelola pembayaran penyewaan sepeda SaVi Ride.
            </p>
        </div>
    </div>

    <?php if ($statusHalaman === "berhasil"): ?>
        <div class="alert alert-success">
            Pembayaran berhasil diproses.
        </div>
    <?php elseif ($statusHalaman === "gagal"): ?>
        <div class="alert alert-error">
            Pembayaran gagal diproses. Periksa kembali data transaksi.
        </div>
    <?php endif; ?>

    <section class="summary-card">
        <div class="label">Total Data Pembayaran</div>
        <div class="number"><?= $totalPembayaran; ?></div>
    </section>

    <section class="table-card">

        <div class="table-header">
            <h2>Daftar Transaksi Pembayaran</h2>
            <p>
                Periksa detail tagihan, bukti pembayaran, dan status transaksi penyewa.
            </p>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Booking</th>
                        <th>Nama Penyewa</th>
                        <th>No. HP</th>
                        <th>Metode</th>
                        <th>Kode Referensi</th>
                        <th>Total Tagihan</th>
                        <th>Jumlah Dibayar</th>
                        <th>Bukti Pembayaran</th>
                        <th>Batas Pembayaran</th>
                        <th>Tanggal Pengajuan</th>
                        <th>Status Pembayaran</th>
                        <th>Status Booking</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($totalPembayaran > 0): ?>
                    <?php $no = 1; ?>

                    <?php while ($payment = mysqli_fetch_assoc($result)): ?>
                        <?php
                        $totalTagihan =
                            (float)$payment["total_harga"] +
                            (float)$payment["total_deposit"];

                        $statusPembayaran = strtolower(
                            (string)$payment["status_pembayaran"]
                        );

                        if ($statusPembayaran === "menunggu") {
                            $badgeClass = "badge-menunggu";
                        } elseif ($statusPembayaran === "berhasil") {
                            $badgeClass = "badge-berhasil";
                        } elseif ($statusPembayaran === "gagal") {
                            $badgeClass = "badge-ditolak";
                        } else {
                            $badgeClass = "badge-lain";
                        }
                        ?>

                        <tr>
                            <td><?= $no++; ?></td>

                            <td class="booking-code">
                                <?= htmlspecialchars($payment["kode_booking"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["nama_penyewa"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["no_hp_penyewa"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["metode_pembayaran"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["kode_referensi"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td class="amount">
                                <?= rupiahAdmin($totalTagihan); ?>
                            </td>

                            <td class="amount">
                                <?= rupiahAdmin($payment["jumlah_bayar"]); ?>
                            </td>

                            <td>
                                <?php if (!empty($payment["bukti_pembayaran"])): ?>
                                    <a
                                        class="bukti"
                                        href="../uploads/bukti_pembayaran/<?= rawurlencode(basename($payment["bukti_pembayaran"])); ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        Lihat Bukti
                                    </a>
                                <?php else: ?>
                                    <span class="no-bukti">Tidak ada</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["batas_pembayaran"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["created_at"] ?? "-", ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td>
                                <span class="badge <?= $badgeClass; ?>">
                                    <?= htmlspecialchars($statusPembayaran, ENT_QUOTES, "UTF-8"); ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($payment["status_booking"], ENT_QUOTES, "UTF-8"); ?>
                            </td>

                            <td class="aksi">
                                <?php if (
                                    $statusPembayaran === "menunggu" &&
                                    $payment["status_booking"] === "menunggu_pembayaran"
                                ): ?>
                                    <form
                                        action="../actions/proses_pembayaran.php"
                                        method="POST"
                                        onsubmit="return confirm('Proses pembayaran ini?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id_payment"
                                            value="<?= (int)$payment["id_payment"]; ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= htmlspecialchars($tokenCSRF, ENT_QUOTES, "UTF-8"); ?>"
                                        >

                                        <button
                                            class="btn setujui"
                                            type="submit"
                                            name="aksi"
                                            value="setujui"
                                        >
                                            Setujui
                                        </button>

                                        <button
                                            class="btn tolak"
                                            type="submit"
                                            name="aksi"
                                            value="tolak"
                                        >
                                            Tolak
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="no-action">Tidak ada aksi</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="14" class="empty">
                            Belum ada data pembayaran.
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

<?php
mysqli_free_result($result);
?>


