
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$totalSepeda = 0;
$totalPenyewa = 0;
$totalBooking = 0;
$totalPembayaranMenunggu = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM bikes");
if ($result) {
    $totalSepeda = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM customers");
if ($result) {
    $totalPenyewa = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM bookings");
if ($result) {
    $totalBooking = $result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM payments WHERE status = 'menunggu'");
if ($result) {
    $totalPembayaranMenunggu = $result->fetch_assoc()["total"];
}

$queryBooking = "
    SELECT
        b.id_booking,
        b.kode_booking,
        COALESCE(NULLIF(b.nama_penyewa, ''), u.nama, '-') AS nama_penyewa,
        b.tanggal_pesan,
        b.total_harga,
        b.status
    FROM bookings b
    LEFT JOIN users u ON b.id_user = u.id_user
    ORDER BY b.id_booking DESC
    LIMIT 5
";

$bookingTerbaru = $conn->query($queryBooking);

function rupiah($angka)
{
    return "Rp" . number_format((float)$angka, 0, ",", ".");
}

function tanggalIndonesia($tanggal)
{
    return date("d-m-Y H:i", strtotime($tanggal));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin | SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: #356da9;
            background: linear-gradient(
                135deg,
                #dceeff 0%,
                #eaf1ff 38%,
                #f8e8f0 72%,
                #ffe4ed 100%
            );
            background-attachment: fixed;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        /* SIDEBAR - DIPERTAHANKAN */
        .sidebar {
            width: 255px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #dcecff;
            padding: 28px 18px;
            overflow-y: auto;
        }

        .brand {
            font-size: 27px;
            font-weight: 800;
            text-align: center;
            color: #356da9;
            margin-bottom: 5px;
        }

        .brand span {
            color: #ed8fae;
        }

        .sidebar-subtitle {
            text-align: center;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            color: #7595b9;
            margin-bottom: 35px;
        }

        .menu-link {
            display: block;
            padding: 11px 14px;
            border-radius: 12px;
            margin-bottom: 5px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            transition: .2s;
        }

        .menu-link:hover,
        .menu-link.active {
            background: #ffffff;
            color: #356da9;
        }

        .menu-link.logout {
            color: #df7897;
        }

        .menu-group {
            margin-bottom: 7px;
        }

        .menu-heading {
            list-style: none;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 13px;
            border-radius: 12px;
            font-size: 11px;
            font-weight: 700;
            color: #52779e;
            transition: .2s;
        }

        .menu-heading::-webkit-details-marker {
            display: none;
        }

        .menu-heading::after {
            content: ">";
            font-size: 16px;
            color: #ed8fae;
            transition: transform .2s;
        }

        .menu-group[open] .menu-heading::after {
            content: ">";
            transform: rotate(90deg);
        }

        .menu-heading:hover,
        .menu-group[open] .menu-heading {
            background: rgba(255,255,255,.65);
            color: #356da9;
        }

        .menu-sub {
            padding: 5px 0 4px 12px;
            margin-left: 10px;
            border-left: 2px solid #c5dcf5;
        }

        .menu-sub .menu-link {
            padding: 10px 12px;
            font-size: 11px;
        }

        .menu-section {
            font-size: 10px;
            font-weight: 800;
            color: #91a9c5;
            letter-spacing: 1.5px;
            margin: 22px 12px 10px;
        }

        .menu-group[open] .menu-sub {
            animation: menuMuncul .2s ease;
        }

        @keyframes menuMuncul {
            from { opacity: 0; transform: translateY(-4px); }
            to { opacity: 1; transform: translateY(0); }
        }
        /* AREA UTAMA */
        .main {
            margin-left: 255px;
            padding: 32px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 25px;
            font-weight: 800;
            color: #356da9;
        }

        .topbar p {
            font-size: 13px;
            color: #6686a9;
            margin-top: 5px;
        }

        .admin-profile {
            background: rgba(255, 255, 255, .85);
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #356da9;
            box-shadow: 0 5px 18px rgba(93, 130, 170, .12);
        }

        /* WELCOME */
        .welcome {
            background: rgba(255, 255, 255, .78);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 22px;
            padding: 28px 32px;
            margin-bottom: 25px;
            box-shadow: 0 7px 22px rgba(93, 130, 170, .10);
        }

        .welcome h2 {
            font-size: 22px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 7px;
        }

        .welcome p {
            color: #6686a9;
            font-size: 13px;
        }

        /* STATISTIK */
        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: rgba(255, 255, 255, .9);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            border: 1px solid rgba(255, 255, 255, .8);
            transition: .2s;
        }

        .stat-card:hover {
            transform: translateY(-4px);
        }

        .stat-card .label {
            font-size: 12px;
            font-weight: 700;
            color: #8199b5;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 27px;
            font-weight: 800;
            color: #356da9;
        }

        .section-title {
            font-size: 19px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 17px;
        }

        /* MENU PENGELOLAAN */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin-bottom: 32px;
        }

        .menu-card {
            background: rgba(255, 255, 255, .9);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 16px;
            padding: 19px 15px;
            box-shadow: 0 5px 18px rgba(93, 130, 170, .10);
            transition: .2s;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            background: #fff0f5;
            box-shadow: 0 8px 22px rgba(213, 139, 169, .17);
        }

        .menu-card h3 {
            font-size: 13px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 5px;
        }

        .menu-card p {
            font-size: 11px;
            color: #8aa0b9;
        }

        /* TABEL BOOKING */
        .table-container {
            background: rgba(255, 255, 255, .92);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            text-align: left;
            padding: 13px 10px;
            font-size: 11px;
            color: #8aa0b9;
            border-bottom: 1px solid #edf1f7;
        }

        td {
            padding: 14px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
        }

        .status {
            display: inline-block;
            background: #fff0d8;
            color: #c28a37;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
        }

        .empty {
            text-align: center;
            padding: 25px;
            color: #91a9c5;
        }

        @media (max-width: 1100px) {
            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .menu-grid {
                grid-template-columns: repeat(3, 1fr);
            }
        }

        @media (max-width: 750px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px;
            }

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .menu-grid {
                grid-template-columns: repeat(2, 1fr);
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 450px) {
            .stats,
            .menu-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Dashboard Administrator</h1>
            <p>Kelola seluruh aktivitas penyewaan SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </div>

    <section class="welcome">
        <h2>Halo, <?= htmlspecialchars($namaAdmin); ?>!</h2>
        <p>Selamat datang di halaman administrator SaVi Ride. Pantau dan kelola sistem penyewaan sepeda dari sini.</p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="label">TOTAL SEPEDA</div>
            <div class="number"><?= $totalSepeda; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">TOTAL PENYEWA</div>
            <div class="number"><?= $totalPenyewa; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">TOTAL BOOKING</div>
            <div class="number"><?= $totalBooking; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">PEMBAYARAN MENUNGGU</div>
            <div class="number"><?= $totalPembayaranMenunggu; ?></div>
        </div>

    </section>

    <h2 class="section-title">Menu Pengelolaan</h2>

    <section class="menu-grid">

        <a href="aksesoris.php" class="menu-card">
            <h3>Aksesoris</h3>
            <p>Kelola aksesoris sepeda</p>
        </a>

        <a href="sepeda.php" class="menu-card">
            <h3>Data Sepeda</h3>
            <p>Kelola inventaris sepeda</p>
        </a>

        <a href="kategori.php" class="menu-card">
            <h3>Kategori Sepeda</h3>
            <p>Atur kategori sepeda</p>
        </a>

        <a href="tarif.php" class="menu-card">
            <h3>Tarif Sewa</h3>
            <p>Atur harga penyewaan</p>
        </a>

        <a href="pembayaran.php" class="menu-card">
            <h3>Pembayaran</h3>
            <p>Verifikasi pembayaran</p>
        </a>

        <a href="karyawan.php" class="menu-card">
            <h3>Data Karyawan</h3>
            <p>Kelola akun karyawan</p>
        </a>

        <a href="jam_operasional.php" class="menu-card">
            <h3>Jam Operasional</h3>
            <p>Atur waktu operasional</p>
        </a>

        <a href="hari_libur.php" class="menu-card">
            <h3>Hari Libur</h3>
            <p>Kelola jadwal libur</p>
        </a>

        <a href="penyewa.php" class="menu-card">
            <h3>Data Penyewa</h3>
            <p>Lihat data pelanggan</p>
        </a>

        <a href="laporan.php" class="menu-card">
            <h3>Laporan</h3>
            <p>Lihat laporan penyewaan</p>
        </a>

        <a href="aktivitas.php" class="menu-card">
            <h3>Log Aktivitas</h3>
            <p>Pantau aktivitas sistem</p>
        </a>

        <a href="denda.php" class="menu-card">
            <h3>Denda</h3>
            <p>Kelola data denda</p>
        </a>

        <a href="syarat_ketentuan.php" class="menu-card">
            <h3>Syarat & Ketentuan</h3>
            <p>Atur aturan penyewaan</p>
        </a>

        <a href="riwayat_deposit.php" class="menu-card">
            <h3>Riwayat Deposit</h3>
            <p>Pantau pengembalian deposit</p>
        </a>

    </section>

    <h2 class="section-title">Aktivitas Booking Terbaru</h2>

    <section class="table-container">

        <table>
            <thead>
                <tr>
                    <th>Kode Booking</th>
                    <th>Nama Penyewa</th>
                    <th>Tanggal Pesan</th>
                    <th>Total Sewa</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($bookingTerbaru && $bookingTerbaru->num_rows > 0): ?>

                    <?php while ($booking = $bookingTerbaru->fetch_assoc()): ?>

                        <tr>
                            <td><?= htmlspecialchars($booking["kode_booking"]); ?></td>
                            <td><?= htmlspecialchars($booking["nama_penyewa"]); ?></td>
                            <td><?= tanggalIndonesia($booking["tanggal_pesan"]); ?></td>
                            <td><?= rupiah($booking["total_harga"]); ?></td>
                            <td>
                                <span class="status">
                                    <?= htmlspecialchars(ucwords(str_replace("_", " ", $booking["status"]))); ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            Belum ada data booking.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </section>

</main>

</body>
</html>
