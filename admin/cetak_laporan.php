
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

date_default_timezone_set("Asia/Jakarta");

// ==========================================
// 1. FILTER TANGGAL
// ==========================================

$tanggal_awal = $_GET["tanggal_awal"] ?? "";
$tanggal_akhir = $_GET["tanggal_akhir"] ?? "";

function tanggalValidCetak($tanggal) {
    if ($tanggal === "") {
        return true;
    }

    $bagian = explode("-", $tanggal);

    return count($bagian) === 3
        && checkdate((int)$bagian[1], (int)$bagian[2], (int)$bagian[0]);
}

if (
    !tanggalValidCetak($tanggal_awal) ||
    !tanggalValidCetak($tanggal_akhir) ||
    ($tanggal_awal !== "" && $tanggal_akhir !== "" && $tanggal_awal > $tanggal_akhir)
) {
    die("Filter tanggal tidak valid.");
}

// ==========================================
// 2. FUNGSI TOTAL KEUANGAN
// ==========================================

function totalCetak($conn, $query, $kolomTanggal, $awal, $akhir) {
    if ($awal !== "") {
        $query .= " AND DATE($kolomTanggal) >= ?";
    }

    if ($akhir !== "") {
        $query .= " AND DATE($kolomTanggal) <= ?";
    }

    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        throw new Exception("Gagal mengambil data laporan: " . mysqli_error($conn));
    }

    if ($awal !== "" && $akhir !== "") {
        mysqli_stmt_bind_param($stmt, "ss", $awal, $akhir);
    } elseif ($awal !== "") {
        mysqli_stmt_bind_param($stmt, "s", $awal);
    } elseif ($akhir !== "") {
        mysqli_stmt_bind_param($stmt, "s", $akhir);
    }

    mysqli_stmt_execute($stmt);

    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);

    return (float)($data["total"] ?? 0);
}

// ==========================================
// 3. RINGKASAN KEUANGAN
// ==========================================

// Pendapatan sewa saja, tidak termasuk deposit
$total_sewa = totalCetak(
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

// Denda yang dibayar langsung atau melalui deposit
$total_denda = totalCetak(
    $conn,
    "SELECT COALESCE(SUM(f.jumlah_denda), 0) AS total
     FROM fines f
     LEFT JOIN returns r ON f.id_return = r.id_return
     WHERE f.status_pembayaran IN ('sudah_dibayar', 'dipotong_deposit')",
    "COALESCE(f.tanggal_pembayaran, r.waktu_pengembalian)",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit dikembalikan
$total_deposit_kembali = totalCetak(
    $conn,
    "SELECT COALESCE(SUM(jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status IN ('dikembalikan', 'dipotong')",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit dipotong
$total_deposit_dipotong = totalCetak(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit - jumlah_dikembalikan), 0) AS total
     FROM deposits
     WHERE status = 'dipotong'",
    "tanggal_pengembalian",
    $tanggal_awal,
    $tanggal_akhir
);

// Deposit masih ditahan
$total_deposit_ditahan = totalCetak(
    $conn,
    "SELECT COALESCE(SUM(jumlah_deposit), 0) AS total
     FROM deposits
     WHERE status = 'ditahan'",
    "tanggal_pembayaran",
    $tanggal_awal,
    $tanggal_akhir
);

$total_pemasukan = $total_sewa + $total_denda;

// ==========================================
// 4. RINCIAN TRANSAKSI
// ==========================================

$query = "
    SELECT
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
    die("Gagal mengambil rincian transaksi: " . mysqli_error($conn));
}

if ($tanggal_awal !== "" && $tanggal_akhir !== "") {
    mysqli_stmt_bind_param($stmt, "ss", $tanggal_awal, $tanggal_akhir);
} elseif ($tanggal_awal !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_awal);
} elseif ($tanggal_akhir !== "") {
    mysqli_stmt_bind_param($stmt, "s", $tanggal_akhir);
}

mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Cetak Laporan - SaVi Ride</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            color: #222;
            margin: 25px;
        }

        h2, h3 {
            text-align: center;
        }

        .periode {
            text-align: center;
            margin-bottom: 25px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            font-size: 12px;
        }

        th, td {
            border: 1px solid #555;
            padding: 8px;
            text-align: left;
        }

        th {
            background: #eee;
        }

        .angka {
            text-align: right;
        }

        .tombol {
            margin-bottom: 20px;
        }

        @media print {
            .tombol {
                display: none;
            }

            body {
                margin: 10px;
            }
        }
    </style>
</head>

<body>

<div class="tombol">
    <button onclick="window.print()">Cetak Laporan</button>

    <a href="laporan.php?<?= htmlspecialchars(http_build_query([
        "tanggal_awal" => $tanggal_awal,
        "tanggal_akhir" => $tanggal_akhir
    ])); ?>">
        Kembali
    </a>
</div>

<h2>LAPORAN KEUANGAN</h2>
<h3>SaVi Ride - Padang Rental Bike</h3>

<div class="periode">
    Periode:
    <?= $tanggal_awal ? htmlspecialchars($tanggal_awal) : "Semua tanggal"; ?>
    sampai
    <?= $tanggal_akhir ? htmlspecialchars($tanggal_akhir) : "Semua tanggal"; ?>

    <br>

    Dicetak: <?= date("d-m-Y H:i:s"); ?>
</div>

<h3>Ringkasan Keuangan</h3>

<table>
    <tr>
        <th>Total Pendapatan Sewa</th>
        <td class="angka"><?= rupiah($total_sewa); ?></td>
    </tr>

    <tr>
        <th>Total Denda Dibayar</th>
        <td class="angka"><?= rupiah($total_denda); ?></td>
    </tr>

    <tr>
        <th>Total Pemasukan Sewa dan Denda</th>
        <td class="angka">
            <strong><?= rupiah($total_pemasukan); ?></strong>
        </td>
    </tr>

    <tr>
        <th>Total Deposit Dikembalikan</th>
        <td class="angka"><?= rupiah($total_deposit_kembali); ?></td>
    </tr>

    <tr>
        <th>Total Deposit Dipotong</th>
        <td class="angka"><?= rupiah($total_deposit_dipotong); ?></td>
    </tr>

    <tr>
        <th>Total Deposit Masih Ditahan</th>
        <td class="angka"><?= rupiah($total_deposit_ditahan); ?></td>
    </tr>
</table>

<h3>Rincian Transaksi Penyewaan</h3>

<table>
    <thead>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Penyewa</th>
            <th>Tanggal Pesan</th>
            <th>Total Sewa</th>
            <th>Deposit</th>
            <th>Metode</th>
            <th>Jumlah Dibayar</th>
            <th>Status Pembayaran</th>
            <th>Status Booking</th>
        </tr>
    </thead>

    <tbody>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <?php $no = 1; ?>

            <?php while ($row = mysqli_fetch_assoc($result)): ?>

                <tr>
                    <td><?= $no++; ?></td>

                    <td><?= htmlspecialchars($row["kode_booking"]); ?></td>

                    <td><?= htmlspecialchars($row["nama"]); ?></td>

                    <td><?= htmlspecialchars($row["tanggal_pesan"]); ?></td>

                    <td class="angka"><?= rupiah($row["total_harga"]); ?></td>

                    <td class="angka"><?= rupiah($row["total_deposit"]); ?></td>

                    <td><?= htmlspecialchars($row["metode_pembayaran"] ?? "-"); ?></td>

                    <td class="angka"><?= rupiah($row["jumlah_bayar"] ?? 0); ?></td>

                    <td><?= htmlspecialchars($row["status_pembayaran"] ?? "Belum bayar"); ?></td>

                    <td><?= htmlspecialchars($row["status_booking"]); ?></td>
                </tr>

            <?php endwhile; ?>

        <?php else: ?>

            <tr>
                <td colspan="10" style="text-align:center;">
                    Belum ada data transaksi.
                </td>
            </tr>

        <?php endif; ?>

    </tbody>
</table>

<p>
    <em>
        Catatan: Deposit bukan pendapatan sewa. Deposit yang dikembalikan,
        dipotong, atau masih ditahan ditampilkan secara terpisah.
    </em>
</p>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>

