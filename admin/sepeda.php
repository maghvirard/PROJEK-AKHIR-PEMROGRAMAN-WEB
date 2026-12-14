
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";

// Ambil seluruh data sepeda beserta nama kategorinya
$query = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.kondisi,
        b.status,
        b.foto,
        k.nama_kategori
    FROM bikes b
    LEFT JOIN bike_categories k
        ON b.id_kategori = k.id_kategori
    ORDER BY b.id_sepeda DESC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . mysqli_error($conn));
}

$totalSepeda = mysqli_num_rows($result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Sepeda | SaVi Ride</title>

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
            color: inherit;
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
            background: rgba(255, 255, 255, .78);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 22px;
            padding: 28px 32px;
            margin-bottom: 25px;
            box-shadow: 0 7px 22px rgba(93, 130, 170, .10);
        }

        .welcome h2 {
            font-size: 21px;
            font-weight: 800;
            color: #356da9;
            margin-bottom: 7px;
        }

        .welcome p {
            color: #6686a9;
            font-size: 13px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 25px;
        }

        .stat-card {
            background: rgba(255, 255, 255, .9);
            padding: 22px;
            border-radius: 18px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
            border: 1px solid rgba(255, 255, 255, .8);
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

        .table-container {
            background: rgba(255, 255, 255, .92);
            border: 1px solid rgba(255, 255, 255, .8);
            border-radius: 18px;
            padding: 22px;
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
            font-size: 16px;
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
            min-width: 900px;
        }

        th {
            text-align: left;
            padding: 13px 10px;
            font-size: 11px;
            color: #8aa0b9;
            border-bottom: 1px solid #edf1f7;
            white-space: nowrap;
        }

        td {
            padding: 14px 10px;
            font-size: 12px;
            font-weight: 600;
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .nama-sepeda {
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

        .status.tersedia,
        .status.aktif,
        .status.baik {
            background: #e2f7ef;
            color: #319b79;
        }

        .status.disewa,
        .status.dipinjam {
            background: #eaf3ff;
            color: #3979cf;
        }

        .status.nonaktif,
        .status.rusak,
        .status.perbaikan {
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
            padding: 30px 15px;
            color: #91a9c5;
            font-size: 12px;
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

    <div class="topbar">
        <div>
            <h1>Data Sepeda</h1>
            <p>Kelola seluruh inventaris sepeda SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </div>

    <section class="welcome">
        <h2>Manajemen Data Sepeda</h2>
        <p>
            Halaman ini digunakan untuk melihat, menambahkan,
            memperbarui, dan mengelola data sepeda SaVi Ride.
        </p>
    </section>

    <section class="stats">
        <div class="stat-card">
            <div class="label">TOTAL DATA SEPEDA</div>
            <div class="number"><?= $totalSepeda; ?></div>
        </div>
    </section>

    <?php if (isset($_GET["status"])): ?>
        <?php if (in_array($_GET["status"], [
            "tambah_berhasil",
            "edit_berhasil",
            "hapus_berhasil"
        ], true)): ?>

            <div class="alert success">
                <?php
                $pesan = [
                    "tambah_berhasil" => "Data sepeda berhasil ditambahkan.",
                    "edit_berhasil" => "Data sepeda berhasil diperbarui.",
                    "hapus_berhasil" => "Data sepeda berhasil dihapus."
                ];

                echo htmlspecialchars($pesan[$_GET["status"]]);
                ?>
            </div>

        <?php endif; ?>
    <?php endif; ?>

    <h2 class="section-title">Daftar Inventaris Sepeda</h2>

    <section class="table-container">

        <div class="table-header">
            <h2>Informasi Sepeda</h2>

            <a href="tambah_sepeda.php" class="btn-tambah">
                + Tambah Sepeda
            </a>
        </div>

        <table>

            <thead>
                <tr>
                    <th>No.</th>
                    <th>Foto</th>
                    <th>Kode Sepeda</th>
                    <th>Nama Sepeda</th>
                    <th>Merek</th>
                    <th>Kategori</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($totalSepeda > 0): ?>

                    <?php $nomor = 1; ?>

                    <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>

                        <tr>
                                                        <td><?= $nomor++; ?></td>

                            <td>
                                <?php
                                $fotoSepeda = trim($sepeda["foto"] ?? "");
                                $lokasiFoto = __DIR__ . "/../" . ltrim($fotoSepeda, "/\\");

                                if (
                                    $fotoSepeda !== "" &&
                                    is_file($lokasiFoto)
                                ):
                                ?>
                                    <img
                                        src="<?= htmlspecialchars("../" . ltrim($fotoSepeda, "/\\"), ENT_QUOTES, "UTF-8"); ?>"
                                        alt="Foto <?= htmlspecialchars($sepeda["nama_sepeda"] ?? "Sepeda", ENT_QUOTES, "UTF-8"); ?>"
                                        loading="lazy"
                                        style="width: 85px; height: 65px; object-fit: cover; border-radius: 10px; border: 2px solid #dceeff;"
                                    >
                                <?php else: ?>
                                    <span style="font-size: 11px; color: #999;">Belum ada foto</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($sepeda["kode_sepeda"] ?? "-"); ?>
                            </td>

                            <td class="nama-sepeda">
                                <?= htmlspecialchars($sepeda["nama_sepeda"] ?? "-"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($sepeda["merek"] ?? "-"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($sepeda["nama_kategori"] ?? "-"); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($sepeda["kondisi"] ?? "-"); ?>
                            </td>

                            <td>
                                <?php
                                $statusSepeda = strtolower($sepeda["status"] ?? "");
                                $kelasStatus = preg_replace(
                                    '/[^a-z0-9_-]/',
                                    '',
                                    $statusSepeda
                                );
                                ?>

                                <span class="status <?= htmlspecialchars($kelasStatus); ?>">
                                    <?= htmlspecialchars(ucfirst($sepeda["status"] ?? "-")); ?>
                                </span>
                            </td>

                            <td>
                                <div class="aksi">

                                    <a
                                        href="edit_sepeda.php?id=<?= (int) $sepeda["id_sepeda"]; ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        action="../actions/hapus_sepeda.php"
                                        method="POST"
                                        onsubmit="return confirm('Yakin ingin menghapus sepeda ini?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="id_sepeda"
                                            value="<?= (int) $sepeda["id_sepeda"]; ?>"
                                        >

                                        <button type="submit" class="btn-hapus">
                                            Hapus
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            Belum ada data sepeda.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>

        </table>

    </section>

</main>

</body>
</html>

<?php
mysqli_free_result($result);
?>

