
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT
        cr.id_tarif,
        cr.id_kategori,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit,
        cr.status
    FROM category_rates cr
    JOIN bike_categories bc
        ON cr.id_kategori = bc.id_kategori
    ORDER BY cr.id_tarif ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data tarif: " . mysqli_error($conn));
}

$totalTarif = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tarif Sewa | SaVi Ride Admin</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Poppins", sans-serif;
            background: #f4f7fc;
            color: #26344a;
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
            gap: 20px;
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 25px;
            font-weight: 700;
            color: #245da9;
            margin-bottom: 6px;
        }

        .page-header p {
            color: #78869b;
            font-size: 13px;
        }

        .admin-name {
            background: #eaf3ff;
            color: #245da9;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }

        .summary-card {
            background: #fff;
            border-radius: 15px;
            padding: 22px;
            border: 1px solid #e7edf6;
            box-shadow: 0 4px 15px rgba(36, 93, 169, 0.05);
            margin-bottom: 25px;
            max-width: 300px;
        }

        .summary-card .summary-label {
            color: #8491a5;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .summary-card .summary-value {
            color: #245da9;
            font-size: 27px;
            font-weight: 700;
        }

        .content-card {
            background: #fff;
            border: 1px solid #e7edf6;
            border-radius: 15px;
            padding: 24px;
            box-shadow: 0 4px 15px rgba(36, 93, 169, 0.05);
        }

        .content-heading {
            margin-bottom: 20px;
        }

        .content-heading h2 {
            color: #26344a;
            font-size: 17px;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .content-heading p {
            color: #8491a5;
            font-size: 12px;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 700px;
        }

        thead {
            background: #eaf3ff;
        }

        th {
            color: #245da9;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            padding: 15px 14px;
            white-space: nowrap;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf1f7;
            font-size: 12px;
            color: #536176;
        }

        tbody tr:hover {
            background: #f8fbff;
        }

        .category-name {
            color: #26344a;
            font-weight: 600;
        }

        .price {
            color: #245da9;
            font-weight: 600;
            white-space: nowrap;
        }

        .deposit {
            color: #df6d9f;
            font-weight: 600;
            white-space: nowrap;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
            background: #eaf3ff;
            color: #245da9;
        }

        .status.nonaktif {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-edit {
            display: inline-block;
            text-decoration: none;
            background: #3979cf;
            color: #fff;
            padding: 8px 13px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 600;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-edit:hover {
            background: #245da9;
        }

        .empty-data {
            text-align: center;
            padding: 30px;
            color: #8491a5;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 16px;
            }

            .page-header {
                align-items: flex-start;
                flex-direction: column;
            }

            .page-header h1 {
                font-size: 21px;
            }

            .content-card {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Tarif Sewa</h1>
            <p>Kelola harga sewa per jam dan jumlah deposit setiap kategori sepeda.</p>
        </div>

        <div class="admin-name">
            Administrator: <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <section class="summary-card">
        <div class="summary-label">Total Data Tarif</div>
        <div class="summary-value"><?= $totalTarif; ?></div>
    </section>

    <section class="content-card">

        <div class="content-heading">
            <h2>Daftar Tarif Sewa Sepeda</h2>
            <p>Informasi tarif berdasarkan kategori sepeda yang tersedia.</p>
        </div>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Kategori Sepeda</th>
                        <th>Harga per Jam</th>
                        <th>Deposit</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($totalTarif > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                                $status = strtolower(trim($row["status"]));
                                $kelasStatus = ($status === "aktif") ? "" : "nonaktif";
                            ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="category-name">
                                    <?= htmlspecialchars($row["nama_kategori"]); ?>
                                </td>

                                <td class="price">
                                    Rp <?= number_format((float)$row["harga_per_jam"], 0, ",", "."); ?>
                                </td>

                                <td class="deposit">
                                    Rp <?= number_format((float)$row["jumlah_deposit"], 0, ",", "."); ?>
                                </td>

                                <td>
                                    <span class="status <?= $kelasStatus; ?>">
                                        <?= htmlspecialchars($row["status"]); ?>
                                    </span>
                                </td>

                                <td>
                                    <a
                                        href="edit_tarif.php?id=<?= (int)$row["id_tarif"]; ?>"
                                        class="btn-edit"
                                    >
                                        Edit Tarif
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada data tarif sewa.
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
mysqli_free_result($result);
?>
