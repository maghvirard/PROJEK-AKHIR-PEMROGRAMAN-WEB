
<?php
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../config/database.php";

wajibRole("karyawan");

// Mengambil data armada sepeda dan kategori.
$sql = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.kondisi,
        b.status,
        b.foto,
        c.nama_kategori
    FROM bikes b
    LEFT JOIN bike_categories c
        ON b.id_kategori = c.id_kategori
    ORDER BY b.id_sepeda ASC
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    die("Gagal mengambil data sepeda: " . htmlspecialchars(mysqli_error($conn)));
}

$sepeda = [];

while ($row = mysqli_fetch_assoc($result)) {
    $sepeda[] = $row;
}

$totalSepeda = count($sepeda);
$tersedia = 0;
$disewa = 0;
$perawatan = 0;

foreach ($sepeda as $item) {
    if ($item["status"] === "tersedia") {
        $tersedia++;
    }

    if ($item["status"] === "disewa") {
        $disewa++;
    }

    if ($item["kondisi"] !== "baik") {
        $perawatan++;
    }
}

function eSepeda($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
}

function labelSepeda($value)
{
    return ucwords(str_replace("_", " ", (string) $value));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Sepeda - SaVi Ride</title>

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
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 16px;
            margin-bottom: 24px;
        }

        .summary-card {
            background: #fff;
            padding: 21px;
            border-radius: 15px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 15px rgba(35, 75, 125, .04);
        }

        .summary-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 13px;
        }

        .summary-card p {
            color: #8995a8;
            font-size: 11px;
            font-weight: 500;
        }

        .summary-icon {
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            background: #eaf3ff;
            color: #3979cf;
            font-weight: 700;
            font-size: 14px;
        }

        .summary-card:nth-child(2) .summary-icon {
            background: #eaf3ff;
            color: #3979cf;
        }

        .summary-card:nth-child(3) .summary-icon {
            background: #fff0f6;
            color: #df6d9f;
        }

        .summary-card:nth-child(4) .summary-icon {
            background: #fff5e7;
            color: #c18424;
        }

        .summary-card h2 {
            color: #245da9;
            font-size: 27px;
            font-weight: 700;
        }

        .summary-card:nth-child(3) h2 {
            color: #df6d9f;
        }

        .summary-card:nth-child(4) h2 {
            color: #c18424;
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
            width: 320px;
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
            min-width: 850px;
            border-collapse: collapse;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            padding: 14px 12px;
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
            padding: 14px 12px;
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

        .bike-code {
            color: #3979cf;
            font-weight: 700;
            white-space: nowrap;
        }

        .bike-name {
            color: #263f63;
            font-weight: 600;
        }

        .badge {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            white-space: nowrap;
        }

        .badge-good {
            background: #eaf3ff;
            color: #3979cf;
        }

        .badge-pink {
            background: #fff0f6;
            color: #df6d9f;
        }

        .badge-orange {
            background: #fff5e7;
            color: #c18424;
        }

        .badge-neutral {
            background: #f0f2f5;
            color: #65738a;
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

        @media (max-width: 1150px) {
            .summary {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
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
        <span>Data Sepeda</span>
    </div>

    <header class="topbar">
        <h1>Data Sepeda</h1>

        <div class="employee-label">
            <span class="employee-icon">K</span>
            <span>Panel Karyawan</span>
        </div>
    </header>

    <section class="intro">
        <span class="intro-label">INFORMASI ARMADA SAVI RIDE</span>
        <h2>Informasi Armada Sepeda</h2>
        <p>
            Halaman ini menampilkan seluruh armada sepeda SaVi Ride
            berdasarkan kode, nama, merek, kategori, kondisi, dan
            status ketersediaannya.
        </p>
    </section>

    <section class="summary">

        <div class="summary-card">
            <div class="summary-top">
                <p>Total Sepeda</p>
                <span class="summary-icon">S</span>
            </div>
            <h2><?= number_format($totalSepeda, 0, ",", ".") ?></h2>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <p>Sepeda Tersedia</p>
                <span class="summary-icon">T</span>
            </div>
            <h2><?= number_format($tersedia, 0, ",", ".") ?></h2>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <p>Sedang Disewa</p>
                <span class="summary-icon">D</span>
            </div>
            <h2><?= number_format($disewa, 0, ",", ".") ?></h2>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <p>Perlu Pemeriksaan</p>
                <span class="summary-icon">!</span>
            </div>
            <h2><?= number_format($perawatan, 0, ",", ".") ?></h2>
        </div>

    </section>

    <section class="content">

        <div class="content-header">
            <div>
                <h2>Daftar Armada Sepeda</h2>
                <p>Informasi seluruh sepeda yang tercatat dalam sistem.</p>
            </div>

            <input
                type="text"
                id="searchBike"
                class="search-box"
                placeholder="Cari kode, nama, merek, kategori..."
                autocomplete="off"
            >
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Kode Sepeda</th>
                        <th>Nama Sepeda</th>
                        <th>Merek</th>
                        <th>Kategori</th>
                        <th>Kondisi</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody id="bikeTable">

                    <?php if ($totalSepeda > 0): ?>

                        <?php foreach ($sepeda as $i => $item): ?>
                            <tr class="bike-row">

                                <td class="number-cell">
                                    <?= $i + 1 ?>
                                </td>

                                <td class="bike-code">
                                    <?= eSepeda($item["kode_sepeda"]) ?>
                                </td>

                                <td class="bike-name">
                                    <?= eSepeda($item["nama_sepeda"]) ?>
                                </td>

                                <td>
                                    <?= eSepeda($item["merek"]) ?>
                                </td>

                                <td>
                                    <?= eSepeda($item["nama_kategori"] ?? "-") ?>
                                </td>

                                <td>
                                    <?php if ($item["kondisi"] === "baik"): ?>
                                        <span class="badge badge-good">
                                            Baik
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-orange">
                                            <?= eSepeda(labelSepeda($item["kondisi"])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <?php if ($item["status"] === "tersedia"): ?>
                                        <span class="badge badge-good">
                                            Tersedia
                                        </span>
                                    <?php elseif ($item["status"] === "disewa"): ?>
                                        <span class="badge badge-pink">
                                            Disewa
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge-neutral">
                                            <?= eSepeda(labelSepeda($item["status"])) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>

                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="empty">
                                Belum ada data sepeda.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

        <div id="emptySearch" class="empty-search">
            Sepeda yang dicari tidak ditemukan.
        </div>

        <div class="table-note">
            Informasi kondisi dan status sepeda ditampilkan berdasarkan
            data armada yang tercatat dalam database SaVi Ride.
            Halaman ini hanya digunakan untuk melihat data operasional.
        </div>

    </section>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. Semua hak dilindungi.
    </footer>

</main>

<script>
    const searchInput = document.getElementById("searchBike");
    const bikeRows = document.querySelectorAll(".bike-row");
    const emptySearch = document.getElementById("emptySearch");

    searchInput.addEventListener("input", function () {
        const keyword = this.value.toLowerCase().trim();
        let visibleCount = 0;

        bikeRows.forEach(function (row) {
            const text = row.textContent.toLowerCase();
            const cocok = text.includes(keyword);

            row.style.display = cocok ? "" : "none";

            if (cocok) {
                visibleCount++;
            }
        });

        emptySearch.style.display =
            visibleCount === 0 && bikeRows.length > 0
                ? "block"
                : "none";
    });
</script>

</body>
</html>
