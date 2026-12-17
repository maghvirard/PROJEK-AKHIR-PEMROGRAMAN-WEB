
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$query = "
    SELECT
        nama_penyewa,
        no_hp_penyewa,
        COUNT(id_booking) AS jumlah_pesanan,
        MAX(tanggal_pesan) AS pesanan_terakhir
    FROM bookings
    GROUP BY nama_penyewa, no_hp_penyewa
    ORDER BY nama_penyewa ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data pelanggan: " . mysqli_error($conn));
}

$pelanggan = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pelanggan[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pelanggan - SaVi Ride</title>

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
            overflow-y: auto;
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
            grid-template-columns: repeat(2, 1fr);
            gap: 17px;
            margin-bottom: 25px;
        }

        .summary-card {
            background: white;
            padding: 22px;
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
            font-size: 27px;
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
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .content-header h2 {
            color: #263f63;
            font-size: 19px;
        }

        .search input {
            width: 260px;
            max-width: 100%;
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
        }

        .search input:focus {
            border-color: #3979cf;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px 13px;
            text-align: left;
            border-bottom: 1px solid #edf0f5;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
        }

        td {
            color: #65738a;
        }

        .customer-name {
            color: #263f63;
            font-weight: bold;
        }

        .customer-icon {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #fff0f6;
            margin-right: 8px;
        }

        .empty {
            text-align: center;
            padding: 30px;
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

        @media (max-width: 550px) {
            .summary {
                grid-template-columns: 1fr;
            }

            .search input {
                width: 100%;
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
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="pelanggan.php" class="active">Data Pelanggan</a>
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
        <h1>Data Pelanggan</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Informasi Pelanggan</h2>
        <p>
            Lihat daftar pelanggan yang pernah melakukan pemesanan
            sepeda melalui website SaVi Ride.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <p>Total Pelanggan dari Transaksi</p>
            <h2><?= count($pelanggan) ?></h2>
        </div>

        <div class="summary-card">
            <p>Total Pesanan</p>
            <h2>
                <?= array_sum(array_column($pelanggan, 'jumlah_pesanan')) ?>
            </h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <h2>Daftar Pelanggan</h2>

            <div class="search">
                <input
                    type="text"
                    id="searchCustomer"
                    placeholder="Cari nama atau nomor HP..."
                >
            </div>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor HP</th>
                        <th>Jumlah Pesanan</th>
                        <th>Pesanan Terakhir</th>
                    </tr>
                </thead>

                <tbody id="customerTable">

                    <?php if (count($pelanggan) > 0): ?>

                        <?php foreach ($pelanggan as $i => $item): ?>

                            <tr>
                                <td><?= $i + 1 ?></td>

                                <td class="customer-name">
                                    <span class="customer-icon">👤</span>
                                    <?= htmlspecialchars($item['nama_penyewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['no_hp_penyewa']) ?>
                                </td>

                                <td>
                                    <?= (int)$item['jumlah_pesanan'] ?> kali
                                </td>

                                <td>
                                    <?= htmlspecialchars($item['pesanan_terakhir'] ?? '-') ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada data pelanggan dari transaksi.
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
    const searchInput = document.getElementById('searchCustomer');
    const rows = document.querySelectorAll('#customerTable tr');

    searchInput.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();

            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
</script>

</body>
</html>
