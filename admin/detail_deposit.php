<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

$id_deposit = (int)($_GET["id"] ?? 0);

if ($id_deposit <= 0) {
    die("ID deposit tidak valid.");
}

$stmt = mysqli_prepare($conn, "
    SELECT
        d.*,
        bi.id_booking_item,
        b.kode_booking,
        b.tanggal_pesan,
        u.nama,
        u.email,
        u.no_hp,
        s.nama_sepeda,
        s.kode_sepeda,
        r.id_return,
        r.waktu_pengembalian,
        r.kondisi_sepeda
    FROM deposits d
    JOIN booking_items bi ON d.id_booking_item = bi.id_booking_item
    JOIN bookings b ON bi.id_booking = b.id_booking
    JOIN users u ON b.id_user = u.id_user
    JOIN bikes s ON bi.id_sepeda = s.id_sepeda
    LEFT JOIN returns r ON r.id_booking_item = bi.id_booking_item
    WHERE d.id_deposit = ?
    LIMIT 1
");

mysqli_stmt_bind_param($stmt, "i", $id_deposit);
mysqli_stmt_execute($stmt);

$deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$deposit) {
    die("Data deposit tidak ditemukan.");
}

function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

$jumlah_deposit = (float)$deposit["jumlah_deposit"];
$jumlah_dikembalikan = (float)$deposit["jumlah_dikembalikan"];

$jumlah_dipotong = ($deposit["status"] === "dipotong")
    ? max(0, $jumlah_deposit - $jumlah_dikembalikan)
    : 0;

$ada_pengembalian = !empty($deposit["id_return"]);
$status_bisa_diproses = (
    $deposit["status"] === "ditahan" &&
    $ada_pengembalian
);

$tokenCSRF = buatTokenCSRF();

$status = $_GET["status"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Deposit - SaVi Ride</title>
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
            color: #26344a;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #245da9;
            font-size: 25px;
            margin-bottom: 7px;
        }

        .page-header p {
            color: #748198;
            font-size: 13px;
        }

        .card {
            background: #fff;
            border-radius: 14px;
            padding: 24px;
            margin-bottom: 22px;
            box-shadow: 0 4px 18px rgba(35, 76, 130, .06);
        }

        .card h2 {
            color: #245da9;
            font-size: 17px;
            margin-bottom: 18px;
        }

        .detail-table {
            width: 100%;
            border-collapse: collapse;
        }

        .detail-table th,
        .detail-table td {
            padding: 13px 12px;
            border-bottom: 1px solid #edf0f6;
            text-align: left;
            font-size: 13px;
            vertical-align: top;
        }

        .detail-table th {
            width: 220px;
            color: #52627a;
            font-weight: 600;
        }

        .detail-table td {
            color: #35445b;
        }

        .status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            background: #fff0f6;
            color: #c44f85;
        }

        .alert {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 18px;
            font-size: 13px;
        }

        .alert-success {
            background: #e8f7ee;
            color: #237a47;
        }

        .alert-warning {
            background: #fff4df;
            color: #94620c;
        }

        .alert-error {
            background: #fdebec;
            color: #b73540;
        }

        .form-group {
            margin-bottom: 17px;
        }

        .form-group label {
            display: block;
            margin-bottom: 7px;
            font-size: 13px;
            font-weight: 600;
        }

        .form-control {
            width: 100%;
            padding: 11px 13px;
            border: 1px solid #dce3ef;
            border-radius: 8px;
            font-family: inherit;
            font-size: 13px;
            outline: none;
        }

        .form-control:focus {
            border-color: #3979cf;
        }

        .form-control[readonly] {
            background: #f3f6fb;
        }

        textarea.form-control {
            resize: vertical;
        }

        .btn {
            display: inline-block;
            border: none;
            border-radius: 8px;
            padding: 11px 18px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
        }

        .btn-primary {
            background: #3979cf;
            color: white;
        }

        .btn-secondary {
            background: #eaf0f8;
            color: #38516f;
        }

        .btn:hover {
            opacity: .9;
        }

        .form-note {
            color: #78869b;
            font-size: 11px;
            margin-top: 6px;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }

        @media (max-width: 600px) {
            .detail-table th,
            .detail-table td {
                display: block;
                width: 100%;
            }

            .detail-table th {
                padding-bottom: 3px;
                border-bottom: none;
            }

            .detail-table td {
                padding-top: 3px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Detail Riwayat Deposit</h1>
        <p>Informasi deposit dan proses pengembalian dana penyewa.</p>
    </div>

    <?php if ($status === "berhasil"): ?>
        <div class="alert alert-success">
            Deposit berhasil diproses.
        </div>
    <?php elseif ($status === "gagal"): ?>
        <div class="alert alert-error">
            Deposit gagal diproses. Silakan periksa kembali datanya.
        </div>
    <?php endif; ?>

    <section class="card">
        <h2>Informasi Penyewaan</h2>

        <table class="detail-table">
            <tr>
                <th>Kode Booking</th>
                <td><?= htmlspecialchars($deposit["kode_booking"]); ?></td>
            </tr>
            <tr>
                <th>Nama Penyewa</th>
                <td><?= htmlspecialchars($deposit["nama"]); ?></td>
            </tr>
            <tr>
                <th>Email</th>
                <td><?= htmlspecialchars($deposit["email"]); ?></td>
            </tr>
            <tr>
                <th>No. HP</th>
                <td><?= htmlspecialchars($deposit["no_hp"] ?? "-"); ?></td>
            </tr>
            <tr>
                <th>Sepeda</th>
                <td>
                    <?= htmlspecialchars($deposit["nama_sepeda"]); ?>
                    (<?= htmlspecialchars($deposit["kode_sepeda"]); ?>)
                </td>
            </tr>
            <tr>
                <th>Tanggal Pemesanan</th>
                <td><?= htmlspecialchars($deposit["tanggal_pesan"]); ?></td>
            </tr>
        </table>
    </section>

    <section class="card">
        <h2>Informasi Deposit</h2>

        <table class="detail-table">
            <tr>
                <th>Deposit Awal</th>
                <td><?= rupiah($jumlah_deposit); ?></td>
            </tr>
            <tr>
                <th>Jumlah Dikembalikan</th>
                <td><?= rupiah($jumlah_dikembalikan); ?></td>
            </tr>
            <tr>
                <th>Jumlah Dipotong</th>
                <td><?= rupiah($jumlah_dipotong); ?></td>
            </tr>
            <tr>
                <th>Status Deposit</th>
                <td>
                    <span class="status">
                        <?= htmlspecialchars(ucfirst($deposit["status"])); ?>
                    </span>
                </td>
            </tr>
            <tr>
                <th>Tanggal Pembayaran</th>
                <td>
                    <?= $deposit["tanggal_pembayaran"]
                        ? htmlspecialchars($deposit["tanggal_pembayaran"])
                        : "-"; ?>
                </td>
            </tr>
            <tr>
                <th>Tanggal Pengembalian Deposit</th>
                <td>
                    <?= $deposit["tanggal_pengembalian"]
                        ? htmlspecialchars($deposit["tanggal_pengembalian"])
                        : "-"; ?>
                </td>
            </tr>
            <tr>
                <th>Keterangan</th>
                <td><?= nl2br(htmlspecialchars($deposit["keterangan"] ?? "-")); ?></td>
            </tr>
        </table>
    </section>

    <section class="card">
        <h2>Informasi Pengembalian Sepeda</h2>

        <?php if ($ada_pengembalian): ?>
            <table class="detail-table">
                <tr>
                    <th>Waktu Pengembalian</th>
                    <td>
                        <?= htmlspecialchars($deposit["waktu_pengembalian"] ?? "-"); ?>
                    </td>
                </tr>
                <tr>
                    <th>Kondisi Sepeda</th>
                    <td>
                        <?= htmlspecialchars(ucwords(str_replace("_", " ", $deposit["kondisi_sepeda"]))); ?>
                    </td>
                </tr>
            </table>
        <?php else: ?>
            <div class="alert alert-warning">
                Sepeda belum memiliki catatan pengembalian. Deposit belum dapat diproses.
            </div>
        <?php endif; ?>
    </section>

    <?php if ($status_bisa_diproses): ?>

        <section class="card">
            <h2>Proses Pengembalian Deposit</h2>

            <form action="../actions/proses_deposit.php" method="POST"
                  onsubmit="return confirm('Pastikan sepeda sudah diperiksa dan nominal pengembalian sudah benar. Lanjutkan?');">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($tokenCSRF); ?>">

                <input type="hidden" name="id_deposit"
                       value="<?= $id_deposit; ?>">

                <div class="form-group">
                    <label>Deposit Awal</label>
                    <input class="form-control" type="text"
                           value="<?= rupiah($jumlah_deposit); ?>" readonly>
                </div>

                <div class="form-group">
                    <label>Jumlah yang Dikembalikan (Rp)</label>
                    <input class="form-control" type="number"
                           name="jumlah_dikembalikan"
                           min="0"
                           max="<?= htmlspecialchars((string)$jumlah_deposit); ?>"
                           step="0.01"
                           value="<?= htmlspecialchars((string)$jumlah_deposit); ?>"
                           required>
                    <p class="form-note">
                        Jika ada denda yang belum dibayar, nominal potongan harus sama dengan total denda tersebut.
                    </p>
                </div>

                <div class="form-group">
                    <label>Alasan / Keterangan</label>
                    <textarea class="form-control" name="keterangan"
                              rows="4"
                              placeholder="Tuliskan alasan jika ada pemotongan deposit..."></textarea>
                </div>

                <button type="submit" class="btn btn-primary">
                    Proses Deposit
                </button>
            </form>
        </section>

    <?php elseif ($deposit["status"] === "ditahan" && !$ada_pengembalian): ?>

        <div class="alert alert-warning">
            Tombol proses belum tersedia karena sepeda belum tercatat dikembalikan.
        </div>

    <?php else: ?>

        <div class="alert alert-success">
            Deposit ini sudah diproses dan tidak dapat diproses ulang.
        </div>

    <?php endif; ?>

    <a href="riwayat_deposit.php" class="btn btn-secondary">
        Kembali ke Riwayat Deposit
    </a>

</main>

</body>
</html>
