
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil filter
$keyword = trim($_GET["keyword"] ?? "");
$status = $_GET["status"] ?? "";
$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

$status_valid = ["menunggu", "ditahan", "dikembalikan", "dipotong"];

if (!in_array($status, $status_valid, true)) {
    $status = "";
}

// Query filter
$where = " WHERE 1=1 ";
$types = "";
$params = [];

if ($keyword !== "") {
    $where .= "
        AND (
            b.kode_booking LIKE ?
            OR u.nama LIKE ?
            OR s.nama_sepeda LIKE ?
        )
    ";

    $cari = "%" . $keyword . "%";
    $types .= "sss";
    $params[] = $cari;
    $params[] = $cari;
    $params[] = $cari;
}

if ($status !== "") {
    $where .= " AND d.status = ? ";
    $types .= "s";
    $params[] = $status;
}

if ($tanggal_awal !== "") {
    $where .= " AND DATE(d.tanggal_pengembalian) >= ? ";
    $types .= "s";
    $params[] = $tanggal_awal;
}

if ($tanggal_akhir !== "") {
    $where .= " AND DATE(d.tanggal_pengembalian) <= ? ";
    $types .= "s";
    $params[] = $tanggal_akhir;
}

// Query dasar
$from = "
    FROM deposits d
    JOIN booking_items bi ON d.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
";

// Rekap deposit
$query_rekap = "
    SELECT
        COALESCE(SUM(d.jumlah_deposit), 0) AS total_deposit,
        COALESCE(SUM(d.jumlah_dikembalikan), 0) AS total_dikembalikan,
        COALESCE(SUM(
            CASE
                WHEN d.status = 'dipotong'
                THEN GREATEST(
                    d.jumlah_deposit - d.jumlah_dikembalikan,
                    0
                )
                ELSE 0
            END
        ), 0) AS total_dipotong
    $from
    $where
";

$stmt_rekap = mysqli_prepare($conn, $query_rekap);

if (!$stmt_rekap) {
    die("Gagal menyiapkan rekap: " . mysqli_error($conn));
}

if ($params) {
    mysqli_stmt_bind_param($stmt_rekap, $types, ...$params);
}

mysqli_stmt_execute($stmt_rekap);
$rekap = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_rekap));

// Data transaksi deposit
$query = "
    SELECT
        d.id_deposit,
        d.jumlah_deposit,
        d.jumlah_dikembalikan,
        d.status,
        d.tanggal_pembayaran,
        d.tanggal_pengembalian,
        d.keterangan,
        b.kode_booking,
        u.nama,
        s.nama_sepeda
    $from
    $where
    ORDER BY d.created_at DESC
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan data deposit: " . mysqli_error($conn));
}

if ($params) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Format rupiah
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

// Ringkasan
$totalTransaksi = mysqli_num_rows($result);
$totalDeposit = (float)$rekap["total_deposit"];
$totalDikembalikan = (float)$rekap["total_dikembalikan"];
$totalDipotong = (float)$rekap["total_dipotong"];

// Kembalikan pointer hasil query
mysqli_data_seek($result, 0);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Riwayat Deposit - SaVi Ride</title>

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
            display: inline-block;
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
            font-size: 20px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .summary-card.pink h2 {
            color: #df6d9f;
        }

        .summary-card.green h2 {
            color: #279b75;
        }

        .summary-card.orange h2 {
            color: #d58a36;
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

        .filter-form {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 15px;
            align-items: end;
        }

        .form-group label {
            display: block;
            color: #59677b;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-group input,
        .form-group select {
            width: 100%;
            height: 42px;
            padding: 9px 11px;
            border: 1px solid #dce4ef;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            color: #34445a;
            background: #fff;
            outline: none;
        }

        .form-group input:focus,
        .form-group select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        .filter-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-top: 17px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border: none;
            border-radius: 8px;
            padding: 10px 16px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: .2s;
        }

        .btn-blue {
            background: #3979cf;
            color: #fff;
        }

        .btn-blue:hover {
            background: #245da9;
        }

        .btn-light {
            background: #f0f3f8;
            color: #637188;
        }

        .btn-light:hover {
            background: #e4eaf2;
        }

        .table-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 14px;
            color: #8b97a9;
            font-size: 11px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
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
            font-size: 11px;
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

        .money {
            font-weight: 600;
            white-space: nowrap;
        }

        .money-blue {
            color: #245da9;
        }

        .money-green {
            color: #279b75;
        }

        .money-pink {
            color: #df6d9f;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-menunggu {
            background: #fff4e5;
            color: #c47b21;
        }

        .status-ditahan {
            background: #fff0f6;
            color: #d45d91;
        }

        .status-dikembalikan {
            background: #e8f8f1;
            color: #258a65;
        }

        .status-dipotong {
            background: #eaf3ff;
            color: #3979cf;
        }

        .detail-link {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 7px;
            background: #eaf3ff;
            color: #245da9;
            font-size: 10px;
            font-weight: 600;
            text-decoration: none;
            white-space: nowrap;
            transition: .2s;
        }

        .detail-link:hover {
            background: #dceaff;
        }

        .empty-state {
            text-align: center;
            padding: 30px 15px;
            color: #929eae;
            font-size: 12px;
        }

        @media (max-width: 1200px) {
            .filter-form {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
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
                gap: 10px;
            }

            .summary-card {
                padding: 14px;
            }

            .summary-card h2 {
                font-size: 16px;
            }

            .section-card {
                padding: 16px;
            }

            .filter-form {
                grid-template-columns: 1fr;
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

    <div class="page-header">
        <div>
            <h1>Riwayat Deposit</h1>
            <p>Pantau uang deposit penyewa, pengembalian, dan potongan deposit.</p>
        </div>

        <a href="index.php" class="back-link">
            Kembali ke Dashboard
        </a>
    </div>

    <div class="summary-grid">

        <div class="summary-card">
            <p>Total Transaksi Deposit</p>
            <h2><?= $totalTransaksi; ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Deposit Awal</p>
            <h2><?= rupiah($totalDeposit); ?></h2>
        </div>

        <div class="summary-card green">
            <p>Total Dikembalikan</p>
            <h2><?= rupiah($totalDikembalikan); ?></h2>
        </div>

        <div class="summary-card pink">
            <p>Total Dipotong</p>
            <h2><?= rupiah($totalDipotong); ?></h2>
        </div>

    </div>

    <section class="section-card">

        <div class="section-heading">
            <h2>Pencarian dan Filter Deposit</h2>
            <p>Cari transaksi berdasarkan booking, nama penyewa, sepeda, status, atau tanggal pengembalian.</p>
        </div>

        <form method="GET">

            <div class="filter-form">

                <div class="form-group">
                    <label>Cari Booking / Penyewa / Sepeda</label>
                    <input
                        type="text"
                        name="keyword"
                        value="<?= htmlspecialchars($keyword); ?>"
                        placeholder="Masukkan kata kunci..."
                    >
                </div>

                <div class="form-group">
                    <label>Status Deposit</label>
                    <select name="status">
                        <option value="">Semua Status</option>

                        <?php foreach ($status_valid as $item): ?>
                            <option
                                value="<?= htmlspecialchars($item); ?>"
                                <?= $status === $item ? "selected" : ""; ?>
                            >
                                <?= htmlspecialchars(ucfirst($item)); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label>Tanggal Awal Pengembalian</label>
                    <input
                        type="date"
                        name="tanggal_awal"
                        value="<?= htmlspecialchars($tanggal_awal); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Tanggal Akhir Pengembalian</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        value="<?= htmlspecialchars($tanggal_akhir); ?>"
                    >
                </div>

            </div>

            <div class="filter-actions">
                <button type="submit" class="btn btn-blue">
                    Cari dan Filter
                </button>

                <a href="riwayat_deposit.php" class="btn btn-light">
                    Reset Filter
                </a>
            </div>

        </form>

    </section>

    <section class="section-card">

        <div class="section-heading">
            <h2>Daftar Transaksi Deposit</h2>
            <p>Informasi deposit setiap penyewaan sepeda yang tercatat dalam sistem.</p>
        </div>

        <div class="table-info">
            <span>Data transaksi deposit</span>
            <strong><?= $totalTransaksi; ?> transaksi</strong>
        </div>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Booking</th>
                        <th>Penyewa</th>
                        <th>Sepeda</th>
                        <th>Deposit Awal</th>
                        <th>Dikembalikan</th>
                        <th>Dipotong</th>
                        <th>Status</th>
                        <th>Tanggal Pengembalian</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($totalTransaksi > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $dipotong = 0;

                            if ($row["status"] === "dipotong") {
                                $dipotong = max(
                                    0,
                                    (float)$row["jumlah_deposit"] -
                                    (float)$row["jumlah_dikembalikan"]
                                );
                            }

                            $statusClass = "status-menunggu";

                            if ($row["status"] === "ditahan") {
                                $statusClass = "status-ditahan";
                            } elseif ($row["status"] === "dikembalikan") {
                                $statusClass = "status-dikembalikan";
                            } elseif ($row["status"] === "dipotong") {
                                $statusClass = "status-dipotong";
                            }
                            ?>

                            <tr>

                                <td><?= $no++; ?></td>

                                <td>
                                    <span class="booking-code">
                                        <?= htmlspecialchars($row["kode_booking"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row["nama"]); ?>
                                </td>

                                <td>
                                    <span class="bike-name">
                                        <?= htmlspecialchars($row["nama_sepeda"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="money money-blue">
                                        <?= rupiah($row["jumlah_deposit"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="money money-green">
                                        <?= rupiah($row["jumlah_dikembalikan"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="money money-pink">
                                        <?= rupiah($dipotong); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge <?= $statusClass; ?>">
                                        <?= htmlspecialchars(ucfirst($row["status"])); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($row["tanggal_pengembalian"])
                                        ? htmlspecialchars($row["tanggal_pengembalian"])
                                        : "-"; ?>
                                </td>

                                <td>
                                    <a
                                        href="detail_deposit.php?id=<?= (int)$row["id_deposit"]; ?>"
                                        class="detail-link"
                                    >
                                        Detail
                                    </a>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="empty-state">
                                Data deposit tidak ditemukan. Coba ubah kata kunci atau filter pencarian.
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
