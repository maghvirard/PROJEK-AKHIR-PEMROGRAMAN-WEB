
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$status = $_GET["status"] ?? "";

$query = "
    SELECT id_jam, hari, jam_buka, jam_tutup, status_buka
    FROM operating_hours
    ORDER BY id_jam ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data jam operasional: " . mysqli_error($conn));
}

$totalJam = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jam Operasional | SaVi Ride Admin</title>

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
            margin-bottom: 25px;
        }

        h1 {
            color: #245da9;
            font-size: 25px;
            margin-bottom: 6px;
        }

        .subtitle {
            color: #8491a5;
            font-size: 12px;
        }

        .admin-name {
            background: #eaf3ff;
            color: #245da9;
            padding: 10px 16px;
            border-radius: 10px;
            font-size: 12px;
            font-weight: 600;
        }

        .summary-card,
        .content-card {
            background: #fff;
            border: 1px solid #e7edf6;
            border-radius: 15px;
            padding: 23px;
            box-shadow: 0 4px 15px rgba(36, 93, 169, .05);
        }

        .summary-card {
            max-width: 280px;
            margin-bottom: 24px;
        }

        .summary-label {
            color: #8491a5;
            font-size: 12px;
        }

        .summary-value {
            color: #245da9;
            font-size: 27px;
            font-weight: 700;
            margin-top: 5px;
        }

        .content-card h2 {
            font-size: 17px;
            margin-bottom: 5px;
        }

        .content-card .description {
            color: #8491a5;
            font-size: 12px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #eaf8ef;
            color: #21834a;
            border: 1px solid #c8ead3;
            border-radius: 9px;
            padding: 13px 16px;
            font-size: 12px;
            margin-bottom: 20px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 650px;
            border-collapse: collapse;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            padding: 14px;
            text-align: left;
            font-size: 12px;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf1f7;
            font-size: 12px;
            color: #536176;
        }

        tbody tr:hover {
            background: #f8fbff;
        }

        .day-name {
            font-weight: 600;
            color: #26344a;
        }

        .badge-status {
            display: inline-block;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 600;
        }

        .open {
            background: #eaf8ef;
            color: #21834a;
        }

        .closed {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-edit {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 7px;
            background: #3979cf;
            color: white;
            text-decoration: none;
            font-size: 11px;
            font-weight: 600;
        }

        .btn-edit:hover {
            background: #245da9;
        }

        .empty-data {
            text-align: center;
            padding: 25px;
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
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <header class="page-header">
        <div>
            <h1>Jam Operasional</h1>
            <p>Atur jadwal buka dan tutup layanan SaVi Ride.</p>
        </div>

        <div class="admin-name">
            Administrator: <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <?php if ($status === "berhasil"): ?>
        <div class="alert-success">
            Jam operasional berhasil diperbarui.
        </div>
    <?php endif; ?>

    <section class="summary-card">
        <div class="summary-label">Total Jadwal Operasional</div>
        <div class="summary-value"><?= $totalJam; ?></div>
    </section>

    <section class="content-card">
        <h2>Daftar Jam Operasional</h2>
        <p class="description">
            Berikut jadwal operasional yang berlaku untuk setiap hari.
        </p>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Hari</th>
                        <th>Jam Buka</th>
                        <th>Jam Tutup</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($totalJam > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="day-name">
                                    <?= htmlspecialchars(ucfirst($row["hari"])); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row["jam_buka"], 0, 5)); ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(substr($row["jam_tutup"], 0, 5)); ?>
                                </td>

                                <td>
                                    <?php if ((int)$row["status_buka"] === 1): ?>
                                        <span class="badge-status open">Buka</span>
                                    <?php else: ?>
                                        <span class="badge-status closed">Tutup</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <a
                                        class="btn-edit"
                                        href="edit_jam_operasional.php?id=<?= (int)$row["id_jam"]; ?>"
                                    >
                                        Edit Jadwal
                                    </a>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty-data">
                                Belum ada jadwal operasional.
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
