
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT
        c.id_kategori,
        c.nama_kategori,
        COUNT(DISTINCT b.id_sepeda) AS jumlah_sepeda,
        MIN(cr.harga_per_jam) AS harga_per_jam,
        MIN(cr.jumlah_deposit) AS jumlah_deposit
    FROM bike_categories c
    LEFT JOIN bikes b
        ON c.id_kategori = b.id_kategori
    LEFT JOIN category_rates cr
        ON c.id_kategori = cr.id_kategori
        AND cr.status = 'aktif'
    GROUP BY c.id_kategori, c.nama_kategori
    ORDER BY c.id_kategori ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil kategori: " . mysqli_error($conn));
}

$kategori = [];

while ($row = mysqli_fetch_assoc($result)) {
    $kategori[] = $row;
}

function rupiah($angka) {
    return 'Rp' . number_format((float) $angka, 0, ',', '.');
}

$totalKategori = count($kategori);
$totalSepeda = 0;

foreach ($kategori as $item) {
    $totalSepeda += (int) $item["jumlah_sepeda"];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kategori Sepeda | SaVi Ride</title>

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
            background: linear-gradient(135deg, #dceeff 0%, #eaf1ff 38%, #f8e8f0 72%, #ffe4ed 100%);
            background-attachment: fixed;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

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
            background: rgba(255,255,255,.85);
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #356da9;
            box-shadow: 0 5px 18px rgba(93,130,170,.12);
        }

        .welcome {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 28px 32px;
            border-radius: 22px;
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 7px 22px rgba(57,121,207,.16);
        }

        .welcome h2 {
            font-size: 21px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .welcome p {
            font-size: 13px;
            line-height: 1.8;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: rgba(255,255,255,.9);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(93,130,170,.12);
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

        .category-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .category-card {
            background: rgba(255,255,255,.92);
            border-radius: 18px;
            padding: 23px;
            box-shadow: 0 6px 20px rgba(93,130,170,.10);
            border-top: 4px solid #3979cf;
            transition: .2s;
        }

        .category-card:nth-child(even) {
            border-top-color: #ef8eb8;
        }

        .category-card:hover {
            transform: translateY(-3px);
        }

        .category-icon {
            width: 48px;
            height: 48px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 13px;
            background: #eaf3ff;
            color: #3979cf;
            font-size: 20px;
            font-weight: 800;
            margin-bottom: 17px;
        }

        .category-card:nth-child(even) .category-icon {
            background: #fff0f6;
            color: #df6d9f;
        }

        .category-card h3 {
            color: #356da9;
            font-size: 16px;
            font-weight: 800;
            margin-bottom: 15px;
        }

        .category-info {
            padding: 11px 0;
            border-bottom: 1px solid #edf1f7;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            font-size: 12px;
        }

        .category-info:last-child {
            border-bottom: none;
        }

        .category-info span {
            color: #8199b5;
        }

        .category-info strong {
            color: #3979cf;
            text-align: right;
        }

        .table-container {
            background: rgba(255,255,255,.92);
            border: 1px solid rgba(255,255,255,.8);
            border-radius: 18px;
            padding: 23px;
            box-shadow: 0 6px 20px rgba(93,130,170,.12);
        }

        .table-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .table-heading h2 {
            color: #356da9;
            font-size: 17px;
            font-weight: 800;
        }

        .btn-add-category {
            display: inline-block;
            padding: 10px 17px;
            border-radius: 8px;
            background: #3979cf;
            color: white;
            font-size: 12px;
            font-weight: 600;
            transition: .2s;
        }

        .btn-add-category:hover {
            background: #245da9;
        }

        .btn-edit-category {
            display: inline-block;
            padding: 7px 13px;
            border-radius: 7px;
            background: #fff0f6;
            color: #df6d9f;
            font-size: 12px;
            font-weight: 600;
        }

        .btn-edit-category:hover {
            background: #ef8eb8;
            color: white;
        }

        .btn-delete-category {
            display: inline-block;
            padding: 7px 13px;
            border: none;
            border-radius: 7px;
            background: #ffe8e8;
            color: #d9534f;
            font-family: 'Poppins', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
        }

        .btn-delete-category:hover {
            background: #d9534f;
            color: white;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            text-align: left;
            padding: 14px;
            font-size: 11px;
            color: #8199b5;
            border-bottom: 1px solid #edf1f7;
            white-space: nowrap;
        }

        td {
            padding: 15px 14px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .action-buttons {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .empty {
            text-align: center;
            padding: 28px;
            color: #91a9c5;
            font-size: 12px;
        }

        .alert {
            padding: 13px 17px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .alert-success {
            background: #e5f8ed;
            color: #27834d;
        }

        .alert-error {
            background: #ffe8e8;
            color: #c74747;
        }

        .footer {
            text-align: center;
            color: #91a9c5;
            font-size: 11px;
            margin-top: 28px;
        }

        @media (max-width: 1100px) {
            .category-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 750px) {
            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 550px) {
            .category-grid,
            .stats {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Kategori Sepeda</h1>
            <p>Kelola informasi kategori dan tarif sepeda SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <?php if (isset($_GET["status"]) && $_GET["status"] === "hapus_berhasil"): ?>
        <div class="alert alert-success">
            Kategori berhasil dihapus.
        </div>
    <?php elseif (isset($_GET["status"]) && $_GET["status"] === "berhasil"): ?>
        <div class="alert alert-success">
            Data kategori berhasil disimpan.
        </div>
    <?php endif; ?>

    <section class="welcome">
        <h2>Manajemen Kategori dan Tarif</h2>
        <p>
            Lihat kategori sepeda, jumlah unit, harga sewa per jam,
            dan deposit yang berlaku pada sistem SaVi Ride.
        </p>
    </section>

    <section class="stats">
        <div class="stat-card">
            <div class="label">TOTAL KATEGORI</div>
            <div class="number"><?= $totalKategori; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">TOTAL UNIT SEPEDA</div>
            <div class="number"><?= $totalSepeda; ?></div>
        </div>
    </section>

    <h2 class="section-title">Ringkasan Kategori Sepeda</h2>

    <section class="category-grid">

        <?php foreach ($kategori as $item): ?>

            <?php
            $namaKategori = $item["nama_kategori"];
            $inisial = "S";

            if (stripos($namaKategori, "Gunung") !== false) {
                $inisial = "G";
            } elseif (stripos($namaKategori, "Lipat") !== false) {
                $inisial = "L";
            } elseif (stripos($namaKategori, "Listrik") !== false) {
                $inisial = "E";
            }
            ?>

            <article class="category-card">
                <div class="category-icon">
                    <?= htmlspecialchars($inisial); ?>
                </div>

                <h3><?= htmlspecialchars($namaKategori); ?></h3>

                <div class="category-info">
                    <span>Jumlah Sepeda</span>
                    <strong><?= (int) $item["jumlah_sepeda"]; ?> Unit</strong>
                </div>

                <div class="category-info">
                    <span>Harga Sewa</span>
                    <strong>
                        <?= $item["harga_per_jam"] !== null
                            ? rupiah($item["harga_per_jam"]) . "/jam"
                            : "-"; ?>
                    </strong>
                </div>

                <div class="category-info">
                    <span>Deposit</span>
                    <strong>
                        <?= $item["jumlah_deposit"] !== null
                            ? rupiah($item["jumlah_deposit"])
                            : "-"; ?>
                    </strong>
                </div>
            </article>

        <?php endforeach; ?>

        <?php if ($totalKategori === 0): ?>
            <p class="empty">Belum ada kategori sepeda.</p>
        <?php endif; ?>

    </section>

    <section class="table-container">

        <div class="table-heading">
            <h2>Daftar Kategori Sepeda</h2>

            <a href="tambah_kategori.php" class="btn-add-category">
                + Tambah Kategori
            </a>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Kategori</th>
                        <th>Jumlah Sepeda</th>
                        <th>Harga per Jam</th>
                        <th>Deposit</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($totalKategori > 0): ?>

                        <?php foreach ($kategori as $i => $item): ?>

                            <tr>
                                <td><?= $i + 1; ?></td>

                                <td>
                                    <?= htmlspecialchars($item["nama_kategori"]); ?>
                                </td>

                                <td>
                                    <?= (int) $item["jumlah_sepeda"]; ?> Unit
                                </td>

                                <td>
                                    <?= $item["harga_per_jam"] !== null
                                        ? rupiah($item["harga_per_jam"])
                                        : "-"; ?>
                                </td>

                                <td>
                                    <?= $item["jumlah_deposit"] !== null
                                        ? rupiah($item["jumlah_deposit"])
                                        : "-"; ?>
                                </td>

                                <td>
                                    <div class="action-buttons">

                                        <a
                                            href="edit_kategori.php?id=<?= (int) $item["id_kategori"]; ?>"
                                            class="btn-edit-category">
                                            Edit
                                        </a>

                                        <form
                                            action="../actions/hapus_kategori.php"
                                            method="POST"
                                            onsubmit="return confirm('Yakin ingin menghapus kategori <?= htmlspecialchars($item["nama_kategori"], ENT_QUOTES); ?>?');">

                                            <input
                                                type="hidden"
                                                name="id_kategori"
                                                value="<?= (int) $item["id_kategori"]; ?>">

                                            <button
                                                type="submit"
                                                class="btn-delete-category">
                                                Hapus
                                            </button>

                                        </form>

                                    </div>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada data kategori.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>
        </div>

    </section>

    <div class="footer">
        SaVi Ride - Administrator Panel
    </div>

</main>

</body>
</html>

<?php
mysqli_free_result($result);
?>
