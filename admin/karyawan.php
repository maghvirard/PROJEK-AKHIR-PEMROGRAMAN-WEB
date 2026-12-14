<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$kataKunci = trim($_GET["cari"] ?? "");

// Statistik akun karyawan
$totalKaryawan = 0;
$totalAktif = 0;
$totalNonaktif = 0;
$totalDataPekerjaan = 0;

$resultTotal = mysqli_query($conn, "
    SELECT
        COUNT(*) AS total,
        COALESCE(SUM(status = 'aktif'), 0) AS aktif,
        COALESCE(SUM(status = 'nonaktif'), 0) AS nonaktif
    FROM users
    WHERE role = 'karyawan'
");

if ($resultTotal) {
    $statistik = mysqli_fetch_assoc($resultTotal);
    $totalKaryawan = (int)$statistik["total"];
    $totalAktif = (int)$statistik["aktif"];
    $totalNonaktif = (int)$statistik["nonaktif"];
}

$resultPekerjaan = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM employees e
    JOIN users u ON e.id_user = u.id_user
    WHERE u.role = 'karyawan'
");

if ($resultPekerjaan) {
    $totalDataPekerjaan = (int)mysqli_fetch_assoc($resultPekerjaan)["total"];
}

// Mengambil data akun beserta data pekerjaan
$sql = "
    SELECT
        u.id_user,
        u.nama,
        u.email,
        u.no_hp,
        u.status AS status_akun,
        u.created_at,
        e.id_employee,
        e.jabatan,
        e.alamat,
        e.tanggal_mulai_kerja,
        e.status_kerja
    FROM users u
    LEFT JOIN employees e ON u.id_user = e.id_user
    WHERE u.role = 'karyawan'
";

if ($kataKunci !== "") {
    $sql .= "
        AND (
            u.nama LIKE ?
            OR u.email LIKE ?
            OR u.no_hp LIKE ?
            OR e.jabatan LIKE ?
        )
    ";
}

$sql .= " ORDER BY u.created_at DESC";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Gagal menyiapkan data karyawan.");
}

if ($kataKunci !== "") {
    $pencarian = "%" . $kataKunci . "%";

    mysqli_stmt_bind_param(
        $stmt,
        "ssss",
        $pencarian,
        $pencarian,
        $pencarian,
        $pencarian
    );
}

mysqli_stmt_execute($stmt);
$dataKaryawan = mysqli_stmt_get_result($stmt);

function e($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

$pesanStatus = [
    "tambah_berhasil" => "Data karyawan berhasil ditambahkan.",
    "edit_berhasil" => "Data karyawan berhasil diperbarui.",
    "password_berhasil" => "Password akun karyawan berhasil diperbarui."
];

$statusHalaman = $_GET["status"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Karyawan | SaVi Ride</title>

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
            background: linear-gradient(135deg, #dceeff, #eaf1ff 38%, #f8e8f0 72%, #ffe4ed);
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
            margin-bottom: 28px;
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
            background: rgba(255,255,255,.9);
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
            color: #356da9;
            box-shadow: 0 5px 18px rgba(93,130,170,.12);
        }

        .welcome {
            background: rgba(255,255,255,.85);
            border: 1px solid white;
            border-radius: 20px;
            padding: 25px 28px;
            margin-bottom: 24px;
            box-shadow: 0 7px 22px rgba(93,130,170,.10);
        }

        .welcome h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .welcome p {
            color: #6686a9;
            font-size: 13px;
            line-height: 1.7;
        }

        .alert-success {
            background: #e2f7ef;
            color: #258566;
            border: 1px solid #bcebd9;
            padding: 13px 17px;
            border-radius: 10px;
            font-size: 13px;
            margin-bottom: 20px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 28px;
        }

        .stat-card {
            background: rgba(255,255,255,.93);
            padding: 21px;
            border-radius: 17px;
            box-shadow: 0 6px 20px rgba(93,130,170,.10);
            border: 1px solid white;
        }

        .stat-card .label {
            font-size: 11px;
            font-weight: 700;
            color: #8199b5;
            margin-bottom: 9px;
        }

        .stat-card .number {
            font-size: 27px;
            font-weight: 800;
            color: #356da9;
        }

        .stat-card.aktif .number {
            color: #319b79;
        }

        .stat-card.nonaktif .number {
            color: #df7897;
        }

        .stat-card.pekerjaan .number {
            color: #a66ab0;
        }

        .section-title {
            font-size: 19px;
            font-weight: 800;
            margin-bottom: 16px;
        }

        .table-container {
            background: rgba(255,255,255,.94);
            border: 1px solid white;
            border-radius: 18px;
            padding: 22px;
            box-shadow: 0 6px 20px rgba(93,130,170,.12);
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
        }

        .header-actions {
            display: flex;
            gap: 10px;
            align-items: center;
            flex-wrap: wrap;
        }

        .search-form {
            display: flex;
            gap: 8px;
        }

        .search-form input {
            width: 250px;
            padding: 10px 13px;
            border: 1px solid #d8e5f3;
            border-radius: 9px;
            outline: none;
            font-family: inherit;
            font-size: 12px;
        }

        .search-form input:focus {
            border-color: #3979cf;
        }

        .search-form button,
        .btn-add {
            border: none;
            background: #3979cf;
            color: white;
            padding: 10px 15px;
            border-radius: 9px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .search-form button:hover,
        .btn-add:hover {
            background: #245da9;
        }

        .reset-search {
            display: inline-flex;
            align-items: center;
            padding: 9px 12px;
            border-radius: 9px;
            background: #fff0f5;
            color: #df7897;
            font-size: 12px;
            font-weight: 700;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 1050px;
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
            color: #52779e;
            border-bottom: 1px solid #f1f4f8;
            vertical-align: middle;
        }

        tbody tr:hover {
            background: #fbfdff;
        }

        .nama-karyawan {
            color: #356da9;
            font-weight: 800;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: 700;
            white-space: nowrap;
        }

        .status.aktif {
            background: #e2f7ef;
            color: #319b79;
        }

        .status.nonaktif {
            background: #fff0f5;
            color: #df7897;
        }

        .status.belum {
            background: #fff5df;
            color: #b98531;
        }

        .btn-edit,
        .btn-complete {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 7px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .btn-edit {
            background: #eaf3ff;
            color: #3979cf;
        }

        .btn-complete {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-edit:hover {
            background: #3979cf;
            color: white;
        }

        .btn-reset {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-complete:hover {
            background: #ef8eb8;
            color: white;
        }

        .btn-reset:hover {
            background: #ef8eb8;
            color: white;
        }

        .empty {
            text-align: center;
            padding: 30px 15px;
            color: #91a9c5;
            font-size: 12px;
        }

        @media (max-width: 1200px) {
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

            .header-actions,
            .search-form {
                width: 100%;
            }

            .search-form input {
                width: 100%;
            }
        }

        @media (max-width: 450px) {
            .stats {
                grid-template-columns: 1fr;
            }

            .header-actions {
                align-items: stretch;
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <div class="topbar">
        <div>
            <h1>Data Karyawan</h1>
            <p>Kelola akun dan informasi pekerjaan karyawan SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= e($namaAdmin); ?>
        </div>
    </div>

    <?php if (isset($pesanStatus[$statusHalaman])): ?>
        <div class="alert-success">
            <?= e($pesanStatus[$statusHalaman]); ?>
        </div>
    <?php endif; ?>

    <section class="welcome">
        <h2>Manajemen Data Karyawan</h2>
        <p>
            Halaman ini menampilkan akun karyawan beserta informasi jabatan,
            tanggal mulai kerja, dan status pekerjaan yang tersimpan di sistem.
        </p>
    </section>

    <section class="stats">

        <div class="stat-card">
            <div class="label">TOTAL AKUN KARYAWAN</div>
            <div class="number"><?= $totalKaryawan; ?></div>
        </div>

        <div class="stat-card aktif">
            <div class="label">AKUN AKTIF</div>
            <div class="number"><?= $totalAktif; ?></div>
        </div>

        <div class="stat-card nonaktif">
            <div class="label">AKUN NONAKTIF</div>
            <div class="number"><?= $totalNonaktif; ?></div>
        </div>

        <div class="stat-card pekerjaan">
            <div class="label">DATA PEKERJAAN TERISI</div>
            <div class="number"><?= $totalDataPekerjaan; ?></div>
        </div>

    </section>

    <h2 class="section-title">Daftar Karyawan</h2>

    <section class="table-container">

        <div class="table-header">
            <h2>Informasi Karyawan</h2>

            <div class="header-actions">

                <form method="GET" class="search-form">
                    <input
                        type="text"
                        name="cari"
                        placeholder="Cari nama, email, HP, jabatan..."
                        value="<?= e($kataKunci); ?>"
                    >

                    <button type="submit">Cari</button>

                    <?php if ($kataKunci !== ""): ?>
                        <a href="karyawan.php" class="reset-search">Reset</a>
                    <?php endif; ?>
                </form>

                <a href="tambah_karyawan.php" class="btn-add">
                    + Tambah Data Karyawan
                </a>

            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Karyawan</th>
                    <th>Email</th>
                    <th>Nomor HP</th>
                    <th>Jabatan</th>
                    <th>Status Kerja</th>
                    <th>Status Akun</th>
                    <th>Tanggal Daftar</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>

                <?php if ($dataKaryawan && $dataKaryawan->num_rows > 0): ?>

                    <?php $nomor = 1; ?>

                    <?php while ($karyawan = mysqli_fetch_assoc($dataKaryawan)): ?>

                        <?php
                        $statusKerja = $karyawan["status_kerja"] ?? "";
                        $kelasKerja = $statusKerja === "aktif"
                            ? "aktif"
                            : ($statusKerja === "nonaktif" ? "nonaktif" : "belum");
                        ?>

                        <tr>
                            <td><?= $nomor++; ?></td>

                            <td class="nama-karyawan">
                                <?= e($karyawan["nama"]); ?>
                            </td>

                            <td><?= e($karyawan["email"]); ?></td>

                            <td><?= e($karyawan["no_hp"] ?: "-"); ?></td>

                            <td><?= e($karyawan["jabatan"] ?: "Belum diisi"); ?></td>

                            <td>
                                <span class="status <?= e($kelasKerja); ?>">
                                    <?= $statusKerja !== ""
                                        ? e(ucfirst($statusKerja))
                                        : "Belum diatur"; ?>
                                </span>
                            </td>

                            <td>
                                <span class="status <?= e($karyawan["status_akun"]); ?>">
                                    <?= e(ucfirst($karyawan["status_akun"])); ?>
                                </span>
                            </td>

                            <td>
                                <?= $karyawan["created_at"]
                                    ? date("d-m-Y", strtotime($karyawan["created_at"]))
                                    : "-"; ?>
                            </td>

                            <td>
                                <?php if (!empty($karyawan["id_employee"])): ?>
                                    <a
                                        href="edit_karyawan.php?id=<?= (int)$karyawan["id_employee"]; ?>"
                                        class="btn-edit"
                                    >
                                        Edit
                                    </a>
                                    <a
                                        href="reset_password_karyawan.php?id=<?= (int)$karyawan["id_employee"]; ?>"
                                        class="btn-reset"
                                    >
                                        Reset Password
                                    </a>
                                <?php else: ?>
                                    <a href="tambah_karyawan.php" class="btn-complete">
                                        Lengkapi Data
                                    </a>
                                <?php endif; ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            <?php if ($kataKunci !== ""): ?>
                                Data karyawan tidak ditemukan.
                            <?php else: ?>
                                Belum ada akun dengan role karyawan.
                            <?php endif; ?>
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
mysqli_stmt_close($stmt);
?>


