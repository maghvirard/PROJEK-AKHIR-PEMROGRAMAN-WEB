
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

$query = "
    SELECT
        id_aksesori,
        nama_aksesori,
        harga_sewa,
        stok,
        stok_tersedia,
        status
    FROM accessories
    ORDER BY id_aksesori DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data aksesoris: " . mysqli_error($conn));
}

$totalAksesoris = mysqli_num_rows($result);

$totalStok = 0;
$totalStokTersedia = 0;

$aksesorisList = [];

while ($row = mysqli_fetch_assoc($result)) {
    $aksesorisList[] = $row;
    $totalStok += (int) $row["stok"];
    $totalStokTersedia += (int) $row["stok_tersedia"];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Aksesoris | SaVi Ride</title>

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
            background: linear-gradient(
                135deg,
                #dceeff 0%,
                #eaf1ff 38%,
                #f8e8f0 72%,
                #ffe4ed 100%
            );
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
            background: rgba(255, 255, 255, .85);
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #356da9;
            box-shadow: 0 5px 18px rgba(93, 130, 170, .12);
        }

        .welcome {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 28px 32px;
            border-radius: 22px;
            color: white;
            margin-bottom: 25px;
            box-shadow: 0 7px 22px rgba(57, 121, 207, .16);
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
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: rgba(255, 255, 255, .9);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
        }

        .stat-card .label {
            font-size: 12px;
            font-weight: 700;
            color: #8199b5;
            margin-bottom: 10px;
        }

        .stat-card .number {
            font-size: 26px;
            font-weight: 800;
            color: #356da9;
        }

        .section-title {
            font-size: 19px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 17px;
        }

        .table-container {
            background: rgba(255, 255, 255, .92);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 18px;
            padding: 23px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            overflow-x: auto;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .table-header h2 {
            font-size: 17px;
            font-weight: 800;
            color: #356da9;
        }

        .btn-tambah {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 18px;
            background: #3979cf;
            color: white;
            border-radius: 11px;
            font-size: 12px;
            font-weight: 700;
            transition: .2s;
        }

        .btn-tambah:hover {
            background: #245da9;
            transform: translateY(-2px);
        }

        .alert {
            padding: 13px 17px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .alert.success {
            background: #e2f7ef;
            color: #319b79;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 850px;
        }

        th {
            text-align: left;
            padding: 14px 10px;
            font-size: 11px;
            color: #8199b5;
            border-bottom: 1px solid #edf1f7;
            white-space: nowrap;
        }

        td {
            padding: 15px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .nama-aksesoris {
            color: #356da9;
            font-weight: 800;
        }

        .status {
            display: inline-block;
            padding: 6px 11px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 800;
        }

        .status.aktif,
        .status.tersedia {
            background: #e2f7ef;
            color: #319b79;
        }

        .status.nonaktif,
        .status.habis {
            background: #fff0f5;
            color: #df7897;
        }

        .aksi {
            display: flex;
            align-items: center;
            gap: 7px;
        }

        .btn-edit,
        .btn-hapus {
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            font-family: inherit;
            font-size: 11px;
            font-weight: 700;
            cursor: pointer;
            display: inline-block;
        }

        .btn-edit {
            background: #eaf3ff;
            color: #3979cf;
        }

        .btn-edit:hover {
            background: #d8e9ff;
        }

        .btn-hapus {
            background: #fff0f5;
            color: #df7897;
        }

        .btn-hapus:hover {
            background: #ffe0eb;
        }

        .empty {
            text-align: center;
            padding: 28px;
            color: #91a9c5;
            font-size: 12px;
        }

        .footer {
            text-align: center;
            color: #91a9c5;
            font-size: 11px;
            margin-top: 28px;
        }

        @media (max-width: 1100px) {
            .stats {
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

            .table-header {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 450px) {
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
            <h1>Data Aksesoris</h1>
            <p>Kelola inventaris aksesoris penyewaan SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <section class="welcome">
        <h2>Manajemen Aksesoris</h2>
        <p>
            Kelola informasi aksesoris, harga sewa, jumlah stok,
            stok tersedia, dan status aksesoris SaVi Ride.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="label">TOTAL JENIS AKSESORIS</div>
            <div class="number"><?= $totalAksesoris; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">TOTAL STOK</div>
            <div class="number"><?= $totalStok; ?></div>
        </div>

        <div class="stat-card">
            <div class="label">STOK TERSEDIA</div>
            <div class="number"><?= $totalStokTersedia; ?></div>
        </div>

    </section>

    <?php if (isset($_GET["status"])): ?>

        <?php
        $pesan = [
            "tambah_berhasil" => "Aksesoris berhasil ditambahkan.",
            "edit_berhasil" => "Aksesoris berhasil diperbarui.",
            "hapus_berhasil" => "Aksesoris berhasil dihapus."
        ];
        ?>

        <?php if (isset($pesan[$_GET["status"]])): ?>
            <div class="alert success">
                <?= htmlspecialchars($pesan[$_GET["status"]]); ?>
            </div>
        <?php endif; ?>

    <?php endif; ?>

    <h2 class="section-title">Daftar Inventaris Aksesoris</h2>

    <section class="table-container">

        <div class="table-header">
            <h2>Informasi Aksesoris</h2>

            <a href="tambah_aksesoris.php" class="btn-tambah">
                + Tambah Aksesoris
            </a>
        </div>

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Aksesoris</th>
                    <th>Harga Sewa</th>
                    <th>Stok</th>
                    <th>Stok Tersedia</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($totalAksesoris > 0): ?>

                    <?php foreach ($aksesorisList as $i => $aksesoris): ?>

                        <tr>
                            <td><?= $i + 1; ?></td>

                            <td class="nama-aksesoris">
                                <?= htmlspecialchars($aksesoris["nama_aksesori"]); ?>
                            </td>

                            <td>
                                Rp<?= number_format(
                                    (float) $aksesoris["harga_sewa"],
                                    0,
                                    ",",
                                    "."
                                ); ?>
                            </td>

                            <td>
                                <?= (int) $aksesoris["stok"]; ?>
                            </td>

                            <td>
                                <?= (int) $aksesoris["stok_tersedia"]; ?>
                            </td>

                            <td>
                                <?php
                                $status = strtolower($aksesoris["status"] ?? "");
                                $kelasStatus = preg_replace(
                                    '/[^a-z0-9_-]/',
                                    '',
                                    $status
                                );
                                ?>

                                <span class="status <?= htmlspecialchars($kelasStatus); ?>">
                                    <?= htmlspecialchars(ucfirst($aksesoris["status"] ?? "-")); ?>
                                </span>
                            </td>

                            <td>
                                <div class="aksi">

                                    <a
                                        href="edit_aksesoris.php?id=<?= (int) $aksesoris["id_aksesori"]; ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="../actions/hapus_aksesoris.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus aksesoris ini?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id_aksesori"
                                            value="<?= (int) $aksesoris["id_aksesori"]; ?>"
                                        >

                                        <button type="submit" class="btn-hapus">
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7" class="empty">
                            Belum ada data aksesoris.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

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
