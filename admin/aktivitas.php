
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$keyword = trim($_GET["keyword"] ?? "");

$query = "
    SELECT
        a.id_log,
        a.aktivitas,
        a.detail,
        a.waktu_aktivitas,
        u.nama
    FROM activity_logs a
    LEFT JOIN users u ON a.id_user = u.id_user
";

if ($keyword !== "") {
    $query .= "
        WHERE a.aktivitas LIKE ?
        OR a.detail LIKE ?
        OR u.nama LIKE ?
    ";
}

$query .= " ORDER BY a.waktu_aktivitas DESC";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . htmlspecialchars(mysqli_error($conn)));
}

if ($keyword !== "") {
    $cari = "%" . $keyword . "%";
    mysqli_stmt_bind_param($stmt, "sss", $cari, $cari, $cari);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$totalAktivitas = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Aktivitas | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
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
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #245da9;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .page-header p {
            color: #78869b;
            font-size: 13px;
        }

        .summary-card {
            background: linear-gradient(120deg, #3979cf, #245da9);
            color: white;
            border-radius: 15px;
            padding: 23px 26px;
            margin-bottom: 25px;
            max-width: 350px;
            box-shadow: 0 5px 15px rgba(57, 121, 207, 0.15);
        }

        .summary-card .label {
            font-size: 13px;
            opacity: 0.9;
            margin-bottom: 8px;
        }

        .summary-card .number {
            font-size: 29px;
            font-weight: 700;
        }

        .content-card {
            background: #fff;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(35, 65, 110, 0.05);
            border: 1px solid #edf1f7;
        }

        .content-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }

        .content-heading h2 {
            font-size: 17px;
            color: #245da9;
        }

        .content-heading span {
            font-size: 12px;
            color: #8995a8;
        }

        .search-form {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 22px;
        }

        .search-form input {
            flex: 1;
            min-width: 220px;
            padding: 11px 14px;
            border: 1px solid #dce5f1;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
        }

        .search-form input:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.1);
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 17px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-search {
            background: #3979cf;
            color: white;
        }

        .btn-search:hover {
            background: #245da9;
        }

        .btn-reset {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-reset:hover {
            background: #fce0ec;
        }

        .table-wrapper {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        thead {
            background: #eaf3ff;
        }

        th {
            padding: 14px 13px;
            text-align: left;
            color: #245da9;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        td {
            padding: 14px 13px;
            border-bottom: 1px solid #edf1f7;
            font-size: 12px;
            color: #59677c;
            vertical-align: top;
        }

        tbody tr:hover {
            background: #f9fbff;
        }

        .number-cell {
            color: #3979cf;
            font-weight: 600;
        }

        .activity-name {
            color: #334967;
            font-weight: 600;
        }

        .detail-cell {
            max-width: 300px;
            line-height: 1.7;
        }

        .time-cell {
            white-space: nowrap;
            color: #78869b;
            font-size: 11px;
        }

        .empty-state {
            text-align: center;
            padding: 35px 15px;
            color: #8995a8;
        }

        .empty-state strong {
            display: block;
            color: #52647d;
            font-size: 14px;
            margin-bottom: 6px;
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

            .content-card {
                padding: 17px;
            }

            .search-form {
                flex-direction: column;
            }

            .search-form input {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Riwayat Aktivitas Sistem</h1>
        <p>Pantau dan telusuri aktivitas pengguna dalam sistem SaVi Ride.</p>
    </div>

    <div class="summary-card">
        <div class="label">Total Aktivitas Ditemukan</div>
        <div class="number"><?= number_format($totalAktivitas, 0, ",", "."); ?></div>
    </div>

    <section class="content-card">

        <div class="content-heading">
            <h2>Daftar Riwayat Aktivitas</h2>
            <span>Aktivitas terbaru ditampilkan terlebih dahulu</span>
        </div>

        <form method="GET" action="aktivitas.php" class="search-form">

            <input
                type="text"
                name="keyword"
                placeholder="Cari aktivitas, detail, atau nama pengguna..."
                value="<?= htmlspecialchars($keyword, ENT_QUOTES, 'UTF-8'); ?>"
            >

            <button type="submit" class="btn btn-search">
                Cari
            </button>

            <a href="aktivitas.php" class="btn btn-reset">
                Reset
            </a>

        </form>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama Pengguna</th>
                        <th>Aktivitas</th>
                        <th>Detail</th>
                        <th>Waktu Aktivitas</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($totalAktivitas > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>

                            <tr>
                                <td class="number-cell">
                                    <?= $no++; ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $row["nama"] ?? "Pengguna tidak ditemukan",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td class="activity-name">
                                    <?= htmlspecialchars(
                                        $row["aktivitas"],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td class="detail-cell">
                                    <?= htmlspecialchars(
                                        $row["detail"] ?? "-",
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>

                                <td class="time-cell">
                                    <?= htmlspecialchars(
                                        $row["waktu_aktivitas"],
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ); ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <strong>Belum Ada Riwayat Aktivitas</strong>
                                    <?php if ($keyword !== ""): ?>
                                        Tidak ditemukan aktivitas yang sesuai dengan pencarian.
                                    <?php else: ?>
                                        Riwayat aktivitas akan ditampilkan ketika tersedia.
                                    <?php endif; ?>
                                </div>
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
mysqli_stmt_close($stmt);
?>
