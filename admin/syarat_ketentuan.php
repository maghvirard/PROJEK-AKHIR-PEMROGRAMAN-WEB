@'
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT
        tv.id_terms,
        tv.versi,
        tv.isi_ketentuan,
        tv.status,
        tv.tanggal_dibuat,
        COUNT(bc.id_consent) AS jumlah_persetujuan
    FROM terms_versions tv
    LEFT JOIN booking_consents bc
        ON bc.id_terms = tv.id_terms
    GROUP BY
        tv.id_terms,
        tv.versi,
        tv.isi_ketentuan,
        tv.status,
        tv.tanggal_dibuat
    ORDER BY tv.tanggal_dibuat DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data: " . mysqli_error($conn));
}

$totalKetentuan = mysqli_num_rows($result);

$statusPesan = $_GET["status"] ?? "";

$pesan = "";
$jenisPesan = "success";

switch ($statusPesan) {
    case "tambah_berhasil":
        $pesan = "Syarat dan ketentuan berhasil ditambahkan.";
        break;

    case "edit_berhasil":
        $pesan = "Syarat dan ketentuan berhasil diperbarui.";
        break;

    case "hapus_berhasil":
        $pesan = "Syarat dan ketentuan berhasil dihapus.";
        break;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Syarat dan Ketentuan - SaVi Ride</title>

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
            flex-wrap: wrap;
            gap: 18px;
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
            padding: 9px 14px;
            border: none;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
            white-space: nowrap;
        }

        .btn-primary {
            background: #3979cf;
            color: white;
            padding: 11px 18px;
            font-size: 13px;
        }

        .btn-primary:hover {
            background: #245da9;
        }

        .btn-edit {
            background: #eaf3ff;
            color: #3979cf;
        }

        .btn-edit:hover {
            background: #3979cf;
            color: white;
        }

        .btn-delete {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-delete:hover {
            background: #df6d9f;
            color: white;
        }

        .summary-card {
            background: white;
            max-width: 280px;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
            margin-bottom: 24px;
        }

        .summary-card .label {
            font-size: 12px;
            color: #8290a3;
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

        .alert {
            padding: 13px 16px;
            border-radius: 9px;
            margin-bottom: 22px;
            font-size: 12px;
            line-height: 1.6;
        }

        .alert-success {
            background: #eaf8f0;
            color: #27764a;
            border-left: 4px solid #45a875;
        }

        .table-responsive {
            width: 100%;
            overflow-x: auto;
        }

        table {
            width: 100%;
            min-width: 1000px;
            border-collapse: collapse;
        }

        th {
            padding: 14px;
            background: #eaf3ff;
            color: #245da9;
            text-align: left;
            font-size: 12px;
            font-weight: 600;
        }

        td {
            padding: 14px;
            border-bottom: 1px solid #edf0f5;
            color: #536176;
            font-size: 12px;
            vertical-align: top;
        }

        tbody tr:hover {
            background: #fafcff;
        }

        .version {
            font-weight: 600;
            color: #354965;
            white-space: nowrap;
        }

        .content-cell {
            min-width: 280px;
            max-width: 400px;
            line-height: 1.8;
            white-space: normal;
            overflow-wrap: anywhere;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            white-space: nowrap;
        }

        .status-active {
            background: #eaf8f0;
            color: #278252;
        }

        .status-inactive {
            background: #fff0f6;
            color: #df6d9f;
        }

        .date {
            white-space: nowrap;
        }

        .action-buttons {
            display: flex;
            gap: 7px;
            flex-wrap: wrap;
        }

        .action-note {
            display: block;
            margin-top: 7px;
            font-size: 10px;
            color: #929eae;
            max-width: 150px;
            line-height: 1.5;
        }

        .empty {
            text-align: center;
            padding: 35px 15px;
            color: #929eae;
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

            .page-header .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <div>
            <h1>Syarat & Ketentuan</h1>
            <p>
                Halo, <?= htmlspecialchars($namaAdmin, ENT_QUOTES, "UTF-8"); ?>.
                Kelola ketentuan penggunaan layanan rental SaVi Ride.
            </p>
        </div>

        <a href="tambah_syarat_ketentuan.php" class="btn btn-primary">
            + Tambah Ketentuan Baru
        </a>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($pesan, ENT_QUOTES, "UTF-8"); ?>
        </div>
    <?php endif; ?>

    <section class="summary-card">
        <div class="label">Total Versi Ketentuan</div>
        <div class="number"><?= $totalKetentuan; ?></div>
    </section>

    <section class="table-card">

        <div class="table-header">
            <h2>Daftar Syarat dan Ketentuan</h2>
            <p>Riwayat versi ketentuan yang tersimpan dalam sistem.</p>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Versi</th>
                        <th>Isi Ketentuan</th>
                        <th>Status</th>
                        <th>Tanggal Dibuat</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($totalKetentuan > 0): ?>
                        <?php $no = 1; ?>

                        <?php while ($row = mysqli_fetch_assoc($result)): ?>
                            <?php
                                $idTerms = (int) $row["id_terms"];
                                $isAktif = $row["status"] === "aktif";
                                $sudahDisetujui = (int) $row["jumlah_persetujuan"] > 0;
                            ?>

                            <tr>
                                <td><?= $no++; ?></td>

                                <td class="version">
                                    <?= htmlspecialchars($row["versi"], ENT_QUOTES, "UTF-8"); ?>
                                </td>

                                <td class="content-cell">
                                    <?= nl2br(htmlspecialchars($row["isi_ketentuan"], ENT_QUOTES, "UTF-8")); ?>
                                </td>

                                <td>
                                    <?php if ($isAktif): ?>
                                        <span class="status status-active">Aktif</span>
                                    <?php else: ?>
                                        <span class="status status-inactive">Tidak Aktif</span>
                                    <?php endif; ?>
                                </td>

                                <td class="date">
                                    <?= htmlspecialchars($row["tanggal_dibuat"], ENT_QUOTES, "UTF-8"); ?>
                                </td>

                                <td>
                                    <div class="action-buttons">

                                        <a
                                            href="edit_syarat_ketentuan.php?id=<?= $idTerms; ?>"
                                            class="btn btn-edit"
                                        >
                                            Edit
                                        </a>

                                        <?php if (!$isAktif && !$sudahDisetujui): ?>
                                            <form
                                                action="../actions/hapus_syarat_ketentuan.php"
                                                method="POST"
                                                onsubmit="return confirm('Yakin ingin menghapus ketentuan versi <?= htmlspecialchars($row["versi"], ENT_QUOTES, "UTF-8"); ?>?');"
                                            >
                                                <input
                                                    type="hidden"
                                                    name="id_terms"
                                                    value="<?= $idTerms; ?>"
                                                >

                                                <button type="submit" class="btn btn-delete">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="action-note">
                                                <?= $isAktif
                                                    ? "Ketentuan aktif tidak dapat dihapus."
                                                    : "Memiliki riwayat persetujuan penyewa."; ?>
                                            </span>
                                        <?php endif; ?>

                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="empty">
                                Belum ada syarat dan ketentuan.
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

<?php mysqli_free_result($result); ?>
