
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

date_default_timezone_set("Asia/Jakarta");

// FILTER DAN VALIDASI TANGGAL
$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

function tanggalValid($tanggal) {
    if ($tanggal === "") {
        return true;
    }

    $bagian = explode("-", $tanggal);

    return count($bagian) === 3
        && checkdate(
            (int)$bagian[1],
            (int)$bagian[2],
            (int)$bagian[0]
        );
}

if (
    !tanggalValid($tanggal_awal) ||
    !tanggalValid($tanggal_akhir) ||
    (
        $tanggal_awal !== "" &&
        $tanggal_akhir !== "" &&
        $tanggal_awal > $tanggal_akhir
    )
) {
    die("Filter tanggal tidak valid.");
}

// FUNGSI MENGAMBIL TOTAL KEUANGAN
function ambilTotal(
    $conn,
    $query,
    $kolomTanggal,
    $tanggal_awal,
    $tanggal_akhir
) {
    if ($tanggal_awal !== "") {
        $query .= " AND DATE($kolomTanggal) >= ?";
    }

    if ($tanggal_akhir !== "") {
        $query .= " AND DATE($kolomTanggal) <= ?";
    }

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception(
            "Gagal menyiapkan laporan keuangan: " . mysqli_error($conn)
        );
    }

    if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
        mysqli_stmt_bind_param(
            $stmt,
            "ss",
            $tanggal_awal,
            $tanggal_akhir
        );
    } elseif ($tanggal_awal !== "") {
        mysqli_stmt_bind_param($stmt, "s", $tanggal_awal);
    } elseif ($tanggal_akhir !== "") {
        mysqli_stmt_bind_param($stmt, "s", $tanggal_akhir);
    }

    mysqli_stmt_execute($stmt);

    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    return (float)($data["total"] ?? 0);
}

// PENDAPATAN SEWA
$total_sewa = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(b.total_harga), 0) AS total
     FROM bookings b
     INNER JOIN (
         SELECT id_booking, MAX(tanggal_bayar) AS tanggal_bayar
         FROM payments
         WHERE status = 'berhasil'
         GROUP BY id_booking
     ) p ON b.id_booking = p.id_booking
     WHERE 1=1",
    "p.tanggal_bayar",
    $tanggal_awal,
    $tanggal_akhir
);

// DENDA YANG SUDAH DIBAYAR ATAU DIPOTONG DEPOSIT
$total_denda = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(f.jumlah_denda), 0) AS total
     FROM fines f
     LEFT JOIN returns r ON f.id_return = r.id_return
     WHERE f.status_pembayaran IN ('sudah_dibayar', 'dipotong_deposit')",
    "COALESCE(f.tanggal_pembayaran, r.waktu_pengembalian)",
    $tanggal_awal,
    $tanggal_akhir
);

// DEPOSIT DIKEMBALIKAN
$total_deposit_kembali = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status IN ('dikembalikan', 'dipotong')",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// DEPOSIT DIPOTONG
$total_deposit_dipotong = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit - jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status = 'dipotong'",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// DEPOSIT MASIH DITAHAN
$total_deposit_ditahan = ambilTotal(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit), 0) AS total
     FROM deposits
     WHERE status = 'ditahan'",
    "tanggal_pembayaran",
    $tanggal_awal,
    $tanggal_akhir
);

// TOTAL PEMASUKAN SEWA DAN DENDA
$total_pemasukan = $total_sewa + $total_denda;

// RINCIAN TRANSAKSI
$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        u.nama,
        b.tanggal_pesan,
        b.total_harga,
        b.total_deposit,
        b.status AS status_booking,
        p.metode_pembayaran,
        p.jumlah_bayar,
        p.status AS status_pembayaran

    FROM bookings b

    JOIN users u ON b.id_user = u.id_user

    LEFT JOIN (
        SELECT p1.*
        FROM payments p1
        INNER JOIN (
            SELECT id_booking, MAX(id_payment) AS id_payment
            FROM payments
            GROUP BY id_booking
        ) terbaru ON p1.id_payment = terbaru.id_payment
    ) p ON b.id_booking = p.id_booking

    WHERE 1=1
";

if ($tanggal_awal !== "") {
    $query .= " AND DATE(COALESCE(p.tanggal_bayar, b.tanggal_pesan)) >= ?";
}

if ($tanggal_akhir !== "") {
    $query .= " AND DATE(COALESCE(p.tanggal_bayar, b.tanggal_pesan)) <= ?";
}

$query .= " ORDER BY b.tanggal_pesan DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die(
        "Gagal menyiapkan rincian transaksi: " .
        mysqli_error($conn)
    );
}

if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $tanggal_awal,
        $tanggal_akhir
    );
} elseif ($tanggal_awal !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_awal);
} elseif ($tanggal_akhir !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_akhir);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

// FORMAT RUPIAH
function rupiahLaporan($angka) {
    return "Rp " . number_format(
        (float)$angka,
        0,
        ",",
        "."
    );
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Laporan Keuangan - SaVi Ride</title>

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
        }

        .back-link:hover {
            background: #dceaff;
        }

        .summary-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: #fff;
            padding: 21px;
            border-radius: 14px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 14px rgba(35, 75, 125, .04);
        }

        .summary-card p {
            color: #8290a5;
            font-size: 12px;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #245da9;
            font-size: 21px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .summary-card.green h2 {
            color: #279b75;
        }

        .summary-card.pink h2 {
            color: #df6d9f;
        }

        .summary-card.orange h2 {
            color: #d58a36;
        }

        .summary-card.highlight {
            background: #eaf3ff;
            border-color: #dceaff;
        }

        .summary-card.highlight h2 {
            color: #245da9;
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

        .finance-table {
            width: 100%;
            border-collapse: collapse;
        }

        .finance-table th {
            width: 65%;
            text-align: left;
            background: #f7f9fd;
            color: #536176;
            font-size: 12px;
            font-weight: 600;
            padding: 15px;
            border-bottom: 1px solid #edf1f7;
        }

        .finance-table td {
            text-align: right;
            color: #245da9;
            font-size: 12px;
            font-weight: 700;
            padding: 15px;
            border-bottom: 1px solid #edf1f7;
            white-space: nowrap;
        }

        .finance-table .total-row th,
        .finance-table .total-row td {
            background: #eaf3ff;
            color: #245da9;
            font-size: 13px;
        }

        .note {
            background: #fff7e9;
            border-left: 4px solid #e4a34d;
            border-radius: 8px;
            padding: 13px 15px;
            margin-top: 17px;
            color: #876b3e;
            font-size: 11px;
            line-height: 1.7;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 16px;
        }

        .form-group label {
            display: block;
            color: #59677b;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .form-group input {
            width: 100%;
            height: 42px;
            padding: 9px 11px;
            border: 1px solid #dce4ef;
            border-radius: 8px;
            font-family: inherit;
            font-size: 12px;
            outline: none;
        }

        .form-group input:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        .filter-actions {
            display: flex;
            gap: 9px;
            flex-wrap: wrap;
            margin-top: 18px;
        }

        .btn {
            display: inline-flex;
            justify-content: center;
            align-items: center;
            padding: 10px 16px;
            border: none;
            border-radius: 8px;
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

        .btn-pink {
            background: #ef8eb8;
            color: #fff;
        }

        .btn-pink:hover {
            background: #df6d9f;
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
            flex-wrap: wrap;
            gap: 10px;
            margin-bottom: 14px;
            color: #8b97a9;
            font-size: 11px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        .transaction-table {
            width: 100%;
            min-width: 1150px;
            border-collapse: collapse;
        }

        .transaction-table th {
            background: #f1f6ff;
            color: #245da9;
            font-size: 11px;
            font-weight: 700;
            text-align: left;
            padding: 14px 12px;
            white-space: nowrap;
        }

        .transaction-table td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf1f7;
            color: #536176;
            font-size: 11px;
            vertical-align: middle;
        }

        .transaction-table tbody tr:hover {
            background: #fafcff;
        }

        .booking-code {
            color: #245da9;
            font-weight: 600;
            white-space: nowrap;
        }

        .money {
            color: #245da9;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-berhasil {
            background: #e8f8f1;
            color: #258a65;
        }

        .status-belum {
            background: #fff4e5;
            color: #c47b21;
        }

        .status-booking {
            background: #eaf3ff;
            color: #3979cf;
        }

        .status-lain {
            background: #f0f1f5;
            color: #687386;
        }

        .empty-state {
            text-align: center;
            padding: 30px 15px;
            color: #929eae;
            font-size: 12px;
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
                padding: 14px;
            }

            .summary-card h2 {
                font-size: 15px;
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

            .finance-table th,
            .finance-table td {
                padding: 11px 8px;
                font-size: 10px;
            }
        }

        @media print {
            body {
                background: #fff;
            }

            .main-content {
                margin-left: 0;
                padding: 0;
            }

            .no-print,
            .sidebar {
                display: none !important;
            }

            .section-card,
            .summary-card {
                box-shadow: none;
                border: 1px solid #ddd;
                break-inside: avoid;
            }

            .table-wrapper {
                overflow: visible;
            }

            .transaction-table {
                min-width: 100%;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Laporan Keuangan</h1>
            <p>Pantau pendapatan penyewaan, denda, dan pergerakan uang deposit SaVi Ride.</p>
        </div>

        <a href="index.php" class="back-link no-print">
            Kembali ke Dashboard
        </a>
    </div>

    <div class="summary-grid">

        <div class="summary-card">
            <p>Total Pendapatan Sewa</p>
            <h2><?= rupiahLaporan($total_sewa); ?></h2>
        </div>

        <div class="summary-card pink">
            <p>Total Denda Dibayar</p>
            <h2><?= rupiahLaporan($total_denda); ?></h2>
        </div>

        <div class="summary-card highlight">
            <p>Total Pemasukan Sewa dan Denda</p>
            <h2><?= rupiahLaporan($total_pemasukan); ?></h2>
        </div>

        <div class="summary-card green">
            <p>Deposit Dikembalikan</p>
            <h2><?= rupiahLaporan($total_deposit_kembali); ?></h2>
        </div>

        <div class="summary-card pink">
            <p>Deposit Dipotong</p>
            <h2><?= rupiahLaporan($total_deposit_dipotong); ?></h2>
        </div>

        <div class="summary-card orange">
            <p>Deposit Masih Ditahan</p>
            <h2><?= rupiahLaporan($total_deposit_ditahan); ?></h2>
        </div>

    </div>

    <section class="section-card">

        <div class="section-heading">
            <h2>Ringkasan Keuangan</h2>
            <p>Rincian pemasukan dan pengelolaan deposit berdasarkan periode yang dipilih.</p>
        </div>

        <div class="table-wrapper">
            <table class="finance-table">
                <tbody>

                    <tr>
                        <th>Total Pendapatan Sewa</th>
                        <td><?= rupiahLaporan($total_sewa); ?></td>
                    </tr>

                    <tr>
                        <th>Total Denda Dibayar</th>
                        <td><?= rupiahLaporan($total_denda); ?></td>
                    </tr>

                    <tr class="total-row">
                        <th>Total Pemasukan Sewa dan Denda</th>
                        <td><?= rupiahLaporan($total_pemasukan); ?></td>
                    </tr>

                    <tr>
                        <th>Total Deposit Dikembalikan</th>
                        <td><?= rupiahLaporan($total_deposit_kembali); ?></td>
                    </tr>

                    <tr>
                        <th>Total Deposit Dipotong</th>
                        <td><?= rupiahLaporan($total_deposit_dipotong); ?></td>
                    </tr>

                    <tr>
                        <th>Total Deposit Masih Ditahan</th>
                        <td><?= rupiahLaporan($total_deposit_ditahan); ?></td>
                    </tr>

                </tbody>
            </table>
        </div>

        <div class="note">
            Catatan: Deposit bukan pendapatan sewa. Deposit yang dikembalikan,
            dipotong, atau masih ditahan ditampilkan secara terpisah agar
            laporan keuangan lebih jelas.
        </div>

    </section>

    <section class="section-card no-print">

        <div class="section-heading">
            <h2>Filter Periode Transaksi</h2>
            <p>Pilih rentang tanggal untuk menampilkan laporan sesuai periode.</p>
        </div>

        <form method="GET">

            <div class="filter-form">

                <div class="form-group">
                    <label>Tanggal Awal</label>
                    <input
                        type="date"
                        name="tanggal_awal"
                        value="<?= htmlspecialchars($tanggal_awal); ?>"
                    >
                </div>

                <div class="form-group">
                    <label>Tanggal Akhir</label>
                    <input
                        type="date"
                        name="tanggal_akhir"
                        value="<?= htmlspecialchars($tanggal_akhir); ?>"
                    >
                </div>

            </div>

            <div class="filter-actions">

                <button type="submit" class="btn btn-blue">
                    Tampilkan Laporan
                </button>

                <a href="laporan.php" class="btn btn-light">
                    Reset Filter
                </a>

                <a
                    href="cetak_laporan.php?<?= htmlspecialchars(http_build_query([
                        "tanggal_awal" => $tanggal_awal,
                        "tanggal_akhir" => $tanggal_akhir
                    ])); ?>"
                    target="_blank"
                    class="btn btn-pink"
                >
                    Cetak Laporan
                </a>

            </div>

        </form>

    </section>

    <section class="section-card">

        <div class="section-heading">
            <h2>Rincian Transaksi Penyewaan</h2>
            <p>Daftar booking, penyewa, pembayaran, dan status transaksi.</p>
        </div>

        <div class="table-info">
            <span>Rincian transaksi berdasarkan tanggal pemesanan</span>
            <strong><?= mysqli_num_rows($result); ?> transaksi</strong>
        </div>

        <div class="table-wrapper">

            <table class="transaction-table">

                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kode Booking</th>
                        <th>Nama Penyewa</th>
                        <th>Tanggal Pesan</th>
                        <th>Total Sewa</th>
                        <th>Deposit</th>
                        <th>Metode Pembayaran</th>
                        <th>Jumlah Dibayar</th>
                        <th>Status Pembayaran</th>
                        <th>Status Booking</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (mysqli_num_rows($result) > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <?php
                            $statusBayar = strtolower(
                                trim($row["status_pembayaran"] ?? "")
                            );

                            $classBayar = "status-lain";

                            if ($statusBayar === "berhasil") {
                                $classBayar = "status-berhasil";
                            } elseif (
                                $statusBayar === "" ||
                                $statusBayar === "menunggu"
                            ) {
                                $classBayar = "status-belum";
                            }

                            $statusBooking = strtolower(
                                trim($row["status_booking"])
                            );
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
                                    <?= htmlspecialchars($row["tanggal_pesan"]); ?>
                                </td>

                                <td>
                                    <span class="money">
                                        <?= rupiahLaporan($row["total_harga"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= rupiahLaporan($row["total_deposit"]); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $row["metode_pembayaran"] ?? "-"
                                    ); ?>
                                </td>

                                <td>
                                    <?= rupiahLaporan(
                                        $row["jumlah_bayar"] ?? 0
                                    ); ?>
                                </td>

                                <td>
                                    <span class="status-badge <?= $classBayar; ?>">
                                        <?= htmlspecialchars(
                                            $row["status_pembayaran"] ?? "Belum bayar"
                                        ); ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status-badge status-booking">
                                        <?= htmlspecialchars($row["status_booking"]); ?>
                                    </span>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="10" class="empty-state">
                                Belum ada data transaksi pada periode ini.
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
mysqli_stmt_close($stmt);
?>

