
<?php
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";

wajibRole("karyawan");

// Mengambil identitas pelanggan dari booking.
// Jika identitas booking kosong, gunakan data akun pada tabel users.
$sql = "
    SELECT
        data_pelanggan.nama_pelanggan,
        data_pelanggan.no_hp_pelanggan,
        COUNT(data_pelanggan.id_booking) AS jumlah_penyewaan,
        MAX(data_pelanggan.tanggal_pesan) AS terakhir_memesan
    FROM (
        SELECT
            b.id_booking,
            COALESCE(
                NULLIF(TRIM(b.nama_penyewa), ''),
                NULLIF(TRIM(u.nama), ''),
                'Tidak tersedia'
            ) AS nama_pelanggan,
            COALESCE(
                NULLIF(TRIM(b.no_hp_penyewa), ''),
                NULLIF(TRIM(u.no_hp), ''),
                'Tidak tersedia'
            ) AS no_hp_pelanggan,
            b.tanggal_pesan
        FROM bookings b
        LEFT JOIN users u
            ON b.id_user = u.id_user
    ) AS data_pelanggan
    GROUP BY
        data_pelanggan.nama_pelanggan,
        data_pelanggan.no_hp_pelanggan
    ORDER BY MAX(data_pelanggan.tanggal_pesan) DESC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Gagal mengambil data pelanggan: " . htmlspecialchars(mysqli_error($conn)));
}

$pelanggan = [];

while ($row = mysqli_fetch_assoc($result)) {
    $pelanggan[] = $row;
}

$totalPelanggan = count($pelanggan);
$totalPenyewaan = array_sum(
    array_map(
        fn($item) => (int) $item["jumlah_penyewaan"],
        $pelanggan
    )
);

function ePelanggan($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pelanggan - SaVi Ride</title>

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
            font-family: "Poppins", sans-serif;
            background: #f4f7fc;
            color: #26344a;
        }

        .main-content {
            margin-left: 255px;
            min-height: 100vh;
            padding: 30px;
        }

        .breadcrumb {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            color: #8995a8;
            font-size: 12px;
            margin-bottom: 20px;
        }

        .breadcrumb a {
            color: #3979cf;
            text-decoration: none;
        }

        .breadcrumb a:hover {
            color: #245da9;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .topbar h1 {
            color: #263f63;
            font-size: 25px;
            font-weight: 700;
        }

        .employee-label {
            display: flex;
            align-items: center;
            gap: 9px;
            background: #fff;
            padding: 10px 16px;
            border-radius: 12px;
            color: #3979cf;
            font-size: 12px;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(35, 75, 125, .05);
        }

        .employee-icon {
            width: 30px;
            height: 30px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 9px;
            background: #eaf3ff;
            font-weight: 700;
        }

        .intro {
            background: linear-gradient(120deg, #245da9, #3979cf);
            padding: 27px;
            border-radius: 17px;
            color: #fff;
            margin-bottom: 23px;
            box-shadow: 0 8px 22px rgba(57, 121, 207, .15);
        }

        .intro-label {
            display: inline-block;
            background: rgba(255, 255, 255, .16);
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            margin-bottom: 12px;
            letter-spacing: .5px;
        }

        .intro h2 {
            font-size: 21px;
            margin-bottom: 8px;
        }

        .intro p {
            max-width: 720px;
            font-size: 12px;
            line-height: 1.8;
            color: #eaf3ff;
        }

        .summary {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: #fff;
            padding: 22px;
            border-radius: 15px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 15px rgba(35, 75, 125, .04);
        }

        .summary-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 13px;
        }

        .summary-card p {
            color: #8995a8;
            font-size: 12px;
            font-weight: 500;
        }

        .summary-icon {
            width: 39px;
            height: 39px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 11px;
            background: #eaf3ff;
            color: #3979cf;
            font-weight: 700;
            font-size: 16px;
        }

        .summary-card:nth-child(2) .summary-icon {
            background: #fff0f6;
            color: #df6d9f;
        }

        .summary-card h2 {
            color: #245da9;
            font-size: 27px;
            font-weight: 700;
        }

        .summary-card:nth-child(2) h2 {
            color: #df6d9f;
        }

        .content {
            background: #fff;
            padding: 24px;
            border-radius: 16px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 15px rgba(35, 75, 125, .04);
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
            font-size: 17px;
            font-weight: 700;
        }

        .content-header p {
            color: #8995a8;
            font-size: 11px;
            margin-top: 5px;
        }

        .search-box {
            width: 290px;
            max-width: 100%;
            padding: 11px 14px;
            border: 1px solid #e0e7f0;
            border-radius: 10px;
            outline: none;
            font-family: inherit;
            font-size: 11px;
            color: #26344a;
            background: #fff;
        }

        .search-box:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .08);
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 760px;
            border-collapse: collapse;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            padding: 14px 13px;
            text-align: left;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        th:first-child {
            border-radius: 9px 0 0 9px;
        }

        th:last-child {
            border-radius: 0 9px 9px 0;
        }

        td {
            padding: 15px 13px;
            border-bottom: 1px solid #edf1f7;
            color: #65738a;
            font-size: 11px;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #f8fbff;
        }

        .number-cell {
            color: #8995a8;
            font-weight: 600;
        }

        .customer-name {
            color: #3979cf;
            font-weight: 600;
        }

        .phone-cell {
            white-space: nowrap;
        }

        .count-badge {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            background: #fff0f6;
            color: #df6d9f;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .date-cell {
            white-space: nowrap;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #8995a8;
            font-size: 12px;
        }

        .empty-search {
            display: none;
            text-align: center;
            padding: 25px;
            color: #8995a8;
            font-size: 12px;
        }

        .table-note {
            margin-top: 17px;
            padding: 12px 14px;
            border-radius: 10px;
            background: #f4f8ff;
            color: #65738a;
            font-size: 10px;
            line-height: 1.7;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 10px;
            margin-top: 28px;
            padding-bottom: 10px;
        }

        @media (max-width: 900px) {
            .main-content {
                padding: 22px;
            }
        }

        @media (max-width: 700px) {
            .main-content {
                margin-left: 0;
                padding: 18px 14px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .topbar h1 {
                font-size: 21px;
            }

            .intro {
                padding: 22px;
            }

            .content {
                padding: 17px;
            }

            .content-header {
                align-items: stretch;
                flex-direction: column;
            }

            .search-box {
                width: 100%;
            }
        }

        @media (max-width: 480px) {
            .summary {
                grid-template-columns: 1fr;
            }

            .summary-card {
                padding: 18px;
            }

            .intro h2 {
                font-size: 18px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/../includes/sidebar_karyawan.php"; ?>

<main class="main-content">

    <div class="breadcrumb">
        <a href="dashboard.php">SaVi Ride</a>
        <span>/</span>
        <span>Data Sistem</span>
        <span>/</span>
        <span>Data Pelanggan</span>
    </div>

    <header class="topbar">
        <h1>Data Pelanggan</h1>

        <div class="employee-label">
            <span class="employee-icon">K</span>
            <span>Panel Karyawan</span>
        </div>
    </header>

    <section class="intro">
        <span class="intro-label">DATA PELANGGAN SAVI RIDE</span>
        <h2>Informasi Pelanggan</h2>
        <p>
            Halaman ini menampilkan daftar pelanggan yang pernah melakukan
            pemesanan sepeda melalui SaVi Ride, termasuk informasi kontak,
            jumlah penyewaan, dan waktu terakhir melakukan pemesanan.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <div class="summary-top">
                <p>Total Pelanggan</p>
                <span class="summary-icon">P</span>
            </div>
            <h2><?= number_format($totalPelanggan, 0, ",", ".") ?></h2>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <p>Total Penyewaan</p>
                <span class="summary-icon">S</span>
            </div>
            <h2><?= number_format($totalPenyewaan, 0, ",", ".") ?></h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <div>
                <h2>Daftar Pelanggan</h2>
                <p>Informasi pelanggan berdasarkan riwayat booking.</p>
            </div>

            <input
                type="text"
                id="searchCustomer"
                class="search-box"
                placeholder="Cari nama atau nomor HP..."
                autocomplete="off"
            >
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pelanggan</th>
                        <th>Nomor HP</th>
                        <th>Jumlah Penyewaan</th>
                        <th>Terakhir Memesan</th>
                    </tr>
                </thead>

                <tbody id="customerTable">

                    <?php if ($totalPelanggan > 0): ?>

                        <?php foreach ($pelanggan as $i => $item): ?>
                            <tr class="customer-row">

                                <td class="number-cell">
                                    <?= $i + 1 ?>
                                </td>

                                <td class="customer-name">
                                    <?= ePelanggan($item["nama_pelanggan"]) ?>
                                </td>

                                <td class="phone-cell">
                                    <?= ePelanggan($item["no_hp_pelanggan"]) ?>
                                </td>

                                <td>
                                    <span class="count-badge">
                                        <?= (int) $item["jumlah_penyewaan"] ?> kali
                                    </span>
                                </td>

                                <td class="date-cell">
                                    <?= ePelanggan($item["terakhir_memesan"] ?? "-") ?>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5" class="empty">
                                Belum ada data pelanggan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div id="emptySearch" class="empty-search">
            Pelanggan yang dicari tidak ditemukan.
        </div>

        <div class="table-note">
            Data pelanggan ditampilkan berdasarkan riwayat booking.
            Informasi nama dan nomor HP menggunakan data booking, dengan
            data akun sebagai cadangan jika informasi booking belum tersedia.
        </div>

    </section>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

<script>
    const searchInput = document.getElementById("searchCustomer");
    const customerRows = document.querySelectorAll(".customer-row");
    const emptySearch = document.getElementById("emptySearch");

    searchInput.addEventListener("input", function () {
        const keyword = this.value.toLowerCase().trim();
        let visibleCount = 0;

        customerRows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            const cocok = text.includes(keyword);

            row.style.display = cocok ? "" : "none";

            if (cocok) {
                visibleCount++;
            }
        });

        emptySearch.style.display =
            visibleCount === 0 && customerRows.length > 0
                ? "block"
                : "none";
    });
</script>

</body>
</html>
