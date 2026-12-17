
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

// Pastikan hanya penyewa yang bisa membuka halaman ini
wajibRole("penyewa");

$id_user = $_SESSION["id_user"];

// Ambil riwayat booking milik penyewa yang sedang login
$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status,
        GROUP_CONCAT(s.nama_sepeda SEPARATOR ', ') AS daftar_sepeda
    FROM bookings b
    LEFT JOIN booking_items bi
        ON b.id_booking = bi.id_booking
    LEFT JOIN bikes s
        ON bi.id_sepeda = s.id_sepeda
    WHERE b.id_user = ?
    GROUP BY b.id_booking
    ORDER BY b.tanggal_pesan DESC
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Pemesanan - SaVi Ride</title>
</head>
<body>

    <h1>Riwayat Pemesanan Saya</h1>

    <p>
        <a href="dashboard.php">Kembali ke Dashboard</a>
    </p>

    <?php if (mysqli_num_rows($result) > 0): ?>

        <table border="1" cellpadding="10" cellspacing="0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Booking</th>
                    <th>Sepeda</th>
                    <th>Tanggal Pesan</th>
                    <th>Waktu Mulai</th>
                    <th>Waktu Selesai</th>
                    <th>Total Harga</th>
                    <th>Total Deposit</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>
                <?php $no = 1; ?>

                <?php while ($booking = mysqli_fetch_assoc($result)): ?>
                    <tr>
                        <td><?= $no++; ?></td>

                        <td>
                            <?= htmlspecialchars($booking["kode_booking"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking["daftar_sepeda"] ?? "-"); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking["tanggal_pesan"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking["waktu_mulai"]); ?>
                        </td>

                        <td>
                            <?= htmlspecialchars($booking["waktu_selesai"]); ?>
                        </td>

                        <td>
                            Rp <?= number_format($booking["total_harga"], 0, ",", "."); ?>
                        </td>

                        <td>
                            Rp <?= number_format($booking["total_deposit"], 0, ",", "."); ?>
                        </td>

                       <td>
    <?= htmlspecialchars($booking["status"] ?? "-"); ?>

    <?php if ($booking["status"] === "menunggu_pembayaran"): ?>
        <form action="../actions/batalkan_booking.php" method="POST"
              onsubmit="return confirm('Yakin ingin membatalkan pemesanan ini?');">

            <input
                type="hidden"
                name="id_booking"
                value="<?= $booking["id_booking"]; ?>"
            >

            <button type="submit">Batalkan</button>
        </form>
    <?php endif; ?>
</td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

    <?php else: ?>

        <p>Belum ada riwayat pemesanan.</p>

    <?php endif; ?>

</body>
</html>

<?php
mysqli_stmt_close($stmt);
?>
