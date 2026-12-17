
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$query = "
    SELECT
        b.id_booking,
        b.kode_booking,
        b.nama_penyewa,
        b.no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status,
        COUNT(bi.id_booking_item) AS jumlah_sepeda
    FROM bookings b
    LEFT JOIN booking_items bi
        ON b.id_booking = bi.id_booking
    GROUP BY
        b.id_booking,
        b.kode_booking,
        b.nama_penyewa,
        b.no_hp_penyewa,
        b.tanggal_pesan,
        b.waktu_mulai,
        b.waktu_selesai,
        b.total_harga,
        b.total_deposit,
        b.status
    ORDER BY b.id_booking DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data penyewaan: " . mysqli_error($conn));
}

$pesanan = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pesanan[] = $row;
}

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penyewaan - SaVi Ride</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #26344a;
        }

        .sidebar {
            width: 245px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: white;
            padding: 27px 18px;
            box-shadow: 3px 0 15px rgba(0,0,0,.05);
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: #3979cf;
        }

        .brand span {
            color: #ef8eb8;
        }

        .role {
            color: #8995a8;
            font-size: 12px;
            margin-top: 7px;
            margin-bottom: 35px;
        }

        .menu-title {
            color: #a0aabb;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 12px;
        }

        .menu a {
            display: block;
            padding: 12px 13px;
            margin-bottom: 7px;
            text-decoration: none;
            color: #65738a;
            border-radius: 9px;
            font-size: 14px;
        }

        .menu a:hover,
        .menu a.active {
            background: #eaf3ff;
            color: #3979cf;
            font-weight: bold;
        }

        .main {
            margin-left: 245px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .topbar h1 {
            font-size: 24px;
            color: #263f63;
        }

        .admin-label {
            background: white;
            color: #3979cf;
            padding: 11px 17px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: bold;
        }

        .intro {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 25px;
            border-radius: 16px;
            color: white;
            margin-bottom: 25px;
        }

        .intro h2 {
            margin-bottom: 9px;
            font-size: 21px;
        }

        .intro p {
            font-size: 14px;
            line-height: 1.7;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .summary-card p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary-card h2 {
            color: #3979cf;
            font-size: 25px;
        }

        .summary-card:nth-child(even) h2 {
            color: #df6d9f;
        }

        .content {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 20px;
        }

        .content-header h2 {
            color: #263f63;
            font-size: 19px;
        }

        .filters {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
        }

        .filters input,
        .filters select {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            background: white;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1050px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
        }

        td {
            color: #65738a;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #fff0f6;
            color: #df6d9f;
            font-size: 11px;
            font-weight: bold;
        }

        .status.confirmed {
            background: #eaf3ff;
            color: #3979cf;
        }

        .empty {
            padding: 30px;
            text-align: center;
            color: #8995a8;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #3979cf;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 12px;
            margin-top: 30px;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 600px) {
            .summary {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">SaVi<span>Ride</span></div>
    <div class="role">ADMIN PANEL</div>

    <div class="menu-title">DASHBOARD</div>
    <nav class="menu">
        <a href="index.php">Dashboard</a>
    </nav>

    <div class="menu-title">MANAJEMEN DATA</div>
    <nav class="menu">
        <a href="sepeda.php">Kelola Sepeda</a>
        <a href="kategori.php">Kategori Sepeda</a>
        <a href="penyewaan.php" class="active">Data Penyewaan</a>
        <a href="pelanggan.php">Data Pelanggan</a>
        <a href="pegawai.php">Data Pegawai</a>
        <a href="pembayaran.php">Data Pembayaran</a>
        <a href="laporan.php">Laporan</a>
    </nav>

    <div class="menu-title">AKUN</div>
    <nav class="menu">
        <a href="../logout.php">Keluar</a>
    </nav>
</aside>

<main class="main">

    <header class="topbar">
        <h1>Data Penyewaan</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Manajemen Transaksi Penyewaan</h2>
        <p>
            Pantau seluruh pesanan penyewaan sepeda pelanggan,
            mulai dari kode booking, jadwal penyewaan,
            hingga status transaksi.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <p>Total Penyewaan</p>
            <h2><?= count($pesanan) ?></h2>
        </div>

        <div class="summary-card">
            <p>Menunggu Pembayaran</p>
            <h2>
                <?php
                $menunggu = 0;

                foreach ($pesanan as $item) {
                    if ($item['status'] === 'menunggu_pembayaran') {
                        $menunggu++;
                    }
                }

                echo $menunggu;
                ?>
            </h2>
        </div>

        <div class="summary-card">
            <p>Total Nilai Sewa</p>
            <h2>
                <?= rupiah(array_sum(array_column($pesanan, 'total_harga'))) ?>
            </h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Transaksi</h2>

            <div class="filters">
                <input
                    type="text"
                    id="searchBooking"
                    placeholder="Cari kode atau nama..."
                >

                <select id="filterStatus">
                    <option value="">Semua Status</option>
                    <option value="menunggu_pembayaran">Menunggu Pembayaran</option>
                    <option value="dikonfirmasi">Dikonfirmasi</option>
                </select>
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Booking</th>
                        <th>Nama Penyewa</th>
                        <th>Nomor HP</th>
                        <th>Tanggal Pesan</th>
                        <th>Waktu Mulai</th>
                        <th>Waktu Selesai</th>
                        <th>Jumlah Sepeda</th>
                        <th>Total Sewa</th>
                        <th>Deposit</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bookingTable">

                    <?php if (count($pesanan) > 0): ?>

                        <?php foreach ($pesanan as $i => $item): ?>

                            <?php
                            $status = $item['status'];
                            $statusClass = $status === 'dikonfirmasi'
                                ? 'confirmed'
                                : '';
                            ?>

                            <tr data-status="<?= htmlspecialchars($status) ?>">
                                <td><?= $i + 1 ?></td>

                                <td>
                                    <?= htmlspecialchars($item['kode_booking']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['nama_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['no_hp_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['tanggal_pesan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['waktu_mulai']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['waktu_selesai']) ?>
                                </td>

                                <td>
                                    <?= (int)$item['jumlah_sepeda'] ?>
                                </td>

                                <td>
                                    <?= rupiah($item['total_harga']) ?>
                                </td>

                                <td>
                                    <?= rupiah($item['total_deposit']) ?>
                                </td>

                                <td>
                                    <span class="status <?= $statusClass ?>">
                                        <?= htmlspecialchars(str_replace('_', ' ', ucfirst($status))) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="11" class="empty">
                                Belum ada transaksi penyewaan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <a href="index.php" class="back">← Kembali ke Dashboard</a>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. All Rights Reserved.
    </footer>

</main>

<script>
    const searchInput = document.getElementById('searchBooking');
    const statusFilter = document.getElementById('filterStatus');
    const rows = document.querySelectorAll('#bookingTable tr');

    function filterBookings() {
        const keyword = searchInput.value.toLowerCase();
        const selectedStatus = statusFilter.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            const status = row.dataset.status || '';

            const matchKeyword = text.includes(keyword);
            const matchStatus =
                !selectedStatus || status === selectedStatus;

            row.style.display =
                matchKeyword && matchStatus ? '' : 'none';
        });
    }

    searchInput.addEventListener('input', filterBookings);
    statusFilter.addEventListener('change', filterBookings);
</script>

</body>
</html>
