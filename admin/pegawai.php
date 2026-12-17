
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil akun penyewa aktif yang belum menjadi pegawai
$queryAkun = "
    SELECT u.id_user, u.nama, u.email, u.no_hp
    FROM users u
    LEFT JOIN employees e ON e.id_user = u.id_user
    WHERE u.role = 'penyewa'
      AND u.status = 'aktif'
      AND e.id_employee IS NULL
    ORDER BY u.nama ASC
";

$resultAkun = mysqli_query($conn, $queryAkun);

if (!$resultAkun) {
    die("Gagal mengambil akun penyewa: " . mysqli_error($conn));
}

// Ambil daftar pegawai
$queryPegawai = "
    SELECT
        e.id_employee,
        e.id_user,
        e.jabatan,
        e.alamat,
        e.tanggal_mulai_kerja,
        e.status_kerja,
        e.created_at,
        u.nama,
        u.email,
        u.no_hp,
        u.status AS status_akun
    FROM employees e
    JOIN users u ON e.id_user = u.id_user
    ORDER BY e.id_employee DESC
";

$resultPegawai = mysqli_query($conn, $queryPegawai);

if (!$resultPegawai) {
    die("Gagal mengambil data pegawai: " . mysqli_error($conn));
}

$pegawai = [];

while ($row = mysqli_fetch_assoc($resultPegawai)) {
    $pegawai[] = $row;
}

$totalPegawai = count($pegawai);

function aman($value) {
    return htmlspecialchars((string)($value ?? "-"), ENT_QUOTES, "UTF-8");
}

function tanggalIndonesia($tanggal) {
    if (!$tanggal) {
        return "-";
    }

    return date("d-m-Y", strtotime($tanggal));
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Data Pegawai - Admin SaVi Ride</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #26344a;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: white;
            padding: 25px 18px;
            box-shadow: 3px 0 15px rgba(0,0,0,.05);
            overflow-y: auto;
        }

        .brand {
            font-size: 25px;
            font-weight: bold;
            color: #3979cf;
        }

        .brand span {
            color: #ef8eb8;
        }

        .role {
            color: #8995a8;
            font-size: 12px;
            margin-top: 7px;
            margin-bottom: 28px;
        }

        .menu-title {
            color: #a0aabb;
            font-size: 11px;
            font-weight: bold;
            margin: 20px 0 10px;
        }

        .menu a {
            display: block;
            padding: 11px 13px;
            margin-bottom: 6px;
            color: #65738a;
            text-decoration: none;
            border-radius: 9px;
            font-size: 13px;
        }

        .menu a:hover,
        .menu a.active {
            background: #eaf3ff;
            color: #3979cf;
            font-weight: bold;
        }

        .menu a.logout {
            color: #df6d9f;
        }

        .main {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 27px;
        }

        .topbar h1 {
            font-size: 25px;
            color: #263f63;
        }

        .admin-label {
            background: white;
            padding: 11px 17px;
            border-radius: 10px;
            color: #3979cf;
            font-size: 13px;
            font-weight: bold;
        }

        .intro {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            color: white;
            padding: 25px;
            border-radius: 16px;
            margin-bottom: 25px;
        }

        .intro h2 {
            font-size: 21px;
            margin-bottom: 9px;
        }

        .intro p {
            font-size: 14px;
            line-height: 1.7;
        }

        .summary {
            background: white;
            padding: 22px;
            border-radius: 13px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
        }

        .summary p {
            color: #8995a8;
            font-size: 13px;
            margin-bottom: 10px;
        }

        .summary h2 {
            color: #3979cf;
            font-size: 28px;
        }

        .content {
            background: white;
            padding: 23px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
            margin-bottom: 25px;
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
            font-size: 19px;
        }

        .search {
            padding: 11px 13px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            min-width: 230px;
            font-size: 13px;
        }

        .search:focus,
        .form-control:focus {
            border-color: #3979cf;
            outline: none;
        }

        .btn {
            display: inline-block;
            border: none;
            padding: 11px 17px;
            border-radius: 8px;
            background: #3979cf;
            color: white;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
        }

        .btn:hover {
            background: #2865b5;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 17px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 13px;
            font-weight: bold;
            color: #52647e;
        }

        .form-control {
            width: 100%;
            padding: 12px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            font-size: 13px;
            color: #26344a;
            background: white;
        }

        textarea.form-control {
            min-height: 90px;
            resize: vertical;
        }

        .form-note {
            color: #8995a8;
            font-size: 12px;
            line-height: 1.6;
            margin-bottom: 17px;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 950px;
        }

        th, td {
            padding: 14px 12px;
            border-bottom: 1px solid #edf0f5;
            text-align: left;
            font-size: 13px;
        }

        th {
            background: #eaf3ff;
            color: #245da9;
            white-space: nowrap;
        }

        td {
            color: #65738a;
        }

        .empty {
            text-align: center;
            padding: 30px;
            color: #8995a8;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status.aktif {
            background: #e5f8ed;
            color: #23834b;
        }

        .status.nonaktif {
            background: #fff0f0;
            color: #c34e4e;
        }

        .alert {
            padding: 14px 17px;
            border-radius: 9px;
            margin-bottom: 20px;
            font-size: 13px;
        }

        .alert.success {
            background: #e5f8ed;
            color: #23834b;
        }

        .alert.error {
            background: #fff0f0;
            color: #c34e4e;
        }

        .back {
            display: inline-block;
            margin-top: 5px;
            color: #3979cf;
            text-decoration: none;
            font-size: 14px;
            font-weight: bold;
        }

        .footer {
            text-align: center;
            color: #9aa5b5;
            font-size: 12px;
            margin-top: 30px;
        }

        @media (max-width: 800px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 20px 15px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }

        @media (max-width: 550px) {
            .search {
                width: 100%;
                min-width: 0;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<aside class="sidebar">

    <div class="brand">SaVi<span>Ride</span></div>
    <div class="role">ADMINISTRATOR PANEL</div>

    <div class="menu-title">DASHBOARD</div>

    <nav class="menu">
        <a href="index.php">Dashboard</a>
    </nav>

    <div class="menu-title">MANAJEMEN DATA</div>

    <nav class="menu">
        <a href="sepeda.php">Data Sepeda</a>
        <a href="kategori.php">Kategori Sepeda</a>
        <a href="penyewaan.php">Data Penyewaan</a>
        <a href="pelanggan.php">Data Pelanggan</a>
        <a href="pegawai.php" class="active">Data Pegawai</a>
        <a href="pembayaran.php">Data Pembayaran</a>
    </nav>

    <div class="menu-title">LAINNYA</div>

    <nav class="menu">
        <a href="laporan.php">Laporan</a>
        <a href="pengaturan.php">Pengaturan Website</a>
        <a href="../logout.php" class="logout">Keluar</a>
    </nav>

</aside>

<main class="main">

    <header class="topbar">
        <h1>Data Pegawai</h1>
        <div class="admin-label">Administrator SaVi Ride</div>
    </header>

    <section class="intro">
        <h2>Manajemen Data Pegawai</h2>
        <p>
            Pilih akun penyewa yang sudah terdaftar untuk dijadikan
            karyawan SaVi Ride.
        </p>
    </section>

    <?php if (($_GET["status"] ?? "") === "tambah_berhasil"): ?>
        <div class="alert success">
            Pegawai berhasil ditambahkan dan role akun sudah diubah menjadi karyawan.
        </div>
    <?php endif; ?>

    <section class="summary">
        <p>Total Data Pegawai</p>
        <h2><?= $totalPegawai ?></h2>
    </section>

    <!-- FORM TAMBAH PEGAWAI -->
    <section class="content">

        <div class="content-header">
            <h2>Tambah Pegawai</h2>
        </div>

        <p class="form-note">
            Pilih akun penyewa aktif yang akan dijadikan karyawan.
            Akun tersebut akan otomatis berubah role menjadi karyawan setelah disimpan.
        </p>

        <?php if (mysqli_num_rows($resultAkun) > 0): ?>

            <form action="../actions/tambah_karyawan.php" method="POST">

                <div class="form-grid">

                    <div class="form-group full">
                        <label for="id_user">Pilih Akun Penyewa</label>

                        <select
                            name="id_user"
                            id="id_user"
                            class="form-control"
                            required
                        >
                            <option value="">-- Pilih Akun --</option>

                            <?php while ($akun = mysqli_fetch_assoc($resultAkun)): ?>
                                <option value="<?= (int)$akun["id_user"] ?>">
                                    <?= aman($akun["nama"]) ?>
                                    - <?= aman($akun["email"]) ?>
                                    (<?= aman($akun["no_hp"]) ?>)
                                </option>
                            <?php endwhile; ?>

                        </select>
                    </div>

                    <div class="form-group">
                        <label for="jabatan">Jabatan</label>

                        <input
                            type="text"
                            name="jabatan"
                            id="jabatan"
                            class="form-control"
                            placeholder="Contoh: Karyawan Operasional"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="tanggal_mulai_kerja">Tanggal Mulai Kerja</label>

                        <input
                            type="date"
                            name="tanggal_mulai_kerja"
                            id="tanggal_mulai_kerja"
                            class="form-control"
                            max="<?= date('Y-m-d') ?>"
                            required
                        >
                    </div>

                    <div class="form-group full">
                        <label for="alamat">Alamat</label>

                        <textarea
                            name="alamat"
                            id="alamat"
                            class="form-control"
                            placeholder="Masukkan alamat pegawai"
                            required
                        ></textarea>
                    </div>

                    <div class="form-group full">
                        <button type="submit" class="btn">
                            + Simpan Pegawai
                        </button>
                    </div>

                </div>

            </form>

        <?php else: ?>

            <div class="alert error">
                Belum ada akun penyewa aktif yang bisa dipilih.
            </div>

        <?php endif; ?>

    </section>

    <!-- DAFTAR PEGAWAI -->
    <section class="content">

        <div class="content-header">
            <h2>Daftar Pegawai</h2>

            <input
                type="text"
                id="searchPegawai"
                class="search"
                placeholder="Cari nama, email, atau jabatan..."
            >
        </div>

        <div class="table-wrapper">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nama</th>
                        <th>Email</th>
                        <th>No. HP</th>
                        <th>Jabatan</th>
                        <th>Alamat</th>
                        <th>Tanggal Mulai</th>
                        <th>Status Kerja</th>
                        <th>Status Akun</th>
                    </tr>
                </thead>

                <tbody id="pegawaiTable">

                    <?php if ($totalPegawai > 0): ?>

                        <?php foreach ($pegawai as $i => $item): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><?= aman($item["nama"]) ?></td>
                                <td><?= aman($item["email"]) ?></td>
                                <td><?= aman($item["no_hp"]) ?></td>
                                <td><?= aman($item["jabatan"]) ?></td>
                                <td><?= aman($item["alamat"]) ?></td>
                                <td><?= tanggalIndonesia($item["tanggal_mulai_kerja"]) ?></td>

                                <td>
                                    <span class="status <?= aman($item["status_kerja"]) ?>">
                                        <?= aman(ucfirst($item["status_kerja"])) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="status <?= aman($item["status_akun"]) ?>">
                                        <?= aman(ucfirst($item["status_akun"])) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="empty">
                                Belum ada data pegawai.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </section>

    <a href="index.php" class="back">← Kembali ke Dashboard</a>

    <footer class="footer">
        © 2026 SaVi Ride - Padang Rental Bike. All Rights Reserved.
    </footer>

</main>

<script>
    const searchPegawai = document.getElementById('searchPegawai');
    const rows = document.querySelectorAll('#pegawaiTable tr');

    searchPegawai.addEventListener('input', function () {
        const keyword = this.value.toLowerCase();

        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(keyword) ? '' : 'none';
        });
    });
</script>

</body>
</html>
