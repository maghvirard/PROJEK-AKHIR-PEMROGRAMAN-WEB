
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT id_libur, tanggal, alasan
    FROM closed_dates
    ORDER BY tanggal ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data hari libur: " . mysqli_error($conn));
}

$totalLibur = mysqli_num_rows($result);
$status = $_GET["status"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Hari Libur - SaVi Ride</title>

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
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354d;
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
            flex-wrap: wrap;
            margin-bottom: 28px;
        }

        .page-header h1 {
            font-size: 25px;
            color: #245da9;
            margin-bottom: 5px;
        }

        .page-header p {
            font-size: 13px;
            color: #7b8798;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            border: none;
            border-radius: 9px;
            background: #3979cf;
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn:hover {
            background: #245da9;
        }

        .btn-danger {
            background: #fff0f3;
            color: #d94d70;
            padding: 8px 13px;
        }

        .btn-danger:hover {
            background: #df6d9f;
            color: white;
        }

        .alert {
            padding: 13px 17px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert-success {
            background: #e8f8ef;
            color: #25834e;
            border: 1px solid #c8ecd6;
        }

        .summary-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
            margin-bottom: 24px;
            max-width: 280px;
        }

        .summary-card .label {
            color: #8290a3;
            font-size: 12px;
            margin-bottom: 8px;
        }

        .summary-card .number {
            font-size: 28px;
            font-weight: 700;
            color: #3979cf;
        }

        .table-card {
            background: white;
            padding: 24px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
        }

        .table-header {
            margin-bottom: 18px;
        }

        .table-header h2 {
            font-size: 17px;
            color: #30435f;
        }

        .table-header p {
            font-size: 12px;
            color: #8995a5;
            margin-top: 4px;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 600px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            font-size: 12px;
            font-weight: 600;
            text-align: left;
            padding: 14px;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            font-size: 12px;
            color: #536176;
        }

        tbody tr:hover {
            background: #fafcff;
        }

        .date {
            font-weight: 600;
            color: #354965;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #929eae;
        }

        .empty-icon {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .action-form {
            display: inline;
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

            .page-header h1 {
                font-size: 21px;
            }

            .table-card {
                padding: 16px;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Kelola Hari Libur</h1>
            <p>Halo, <?= htmlspecialchars($namaAdmin); ?>. Atur tanggal ketika layanan SaVi Ride tidak beroperasi.</p>
        </div>

        <a href="tambah_hari_libur.php" class="btn">
            + Tambah Hari Libur
        </a>
    </div>

    <?php if ($status === "tambah_berhasil"): ?>
        <div class="alert alert-success">
            Hari libur berhasil ditambahkan.
        </div>
    <?php elseif ($status === "hapus_berhasil"): ?>
        <div class="alert alert-success">
            Hari libur berhasil dihapus.
        </div>
    <?php endif; ?>

    <section class="summary-card">
        <div class="label">Total Hari Libur Terdaftar</div>
        <div class="number"><?= $totalLibur; ?></div>
    </section>

    <section class="table-card">
        <div class="table-header">
            <h2>Daftar Hari Libur</h2>
            <p>Data tanggal libur yang telah ditambahkan ke sistem.</p>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tanggal Libur</th>
                        <th>Alasan</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php $no = 1; ?>

                    <?php if ($totalLibur > 0): ?>
                        <?php while ($libur = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="date">
                                    <?= htmlspecialchars($libur["tanggal"]); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($libur["alasan"] ?? "-"); ?>
                                </td>

                                <td>
                                    <form
                                        class="action-form"
                                        action="../actions/hapus_hari_libur.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus hari libur ini?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id_libur"
                                            value="<?= (int) $libur["id_libur"]; ?>"
                                        >

                                        <button type="submit" class="btn btn-danger">
                                            Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" class="empty">
                                <div class="empty-icon">-</div>
                                Belum ada data hari libur.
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
