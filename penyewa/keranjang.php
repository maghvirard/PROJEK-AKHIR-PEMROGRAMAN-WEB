<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("penyewa");
$token_csrf = buatTokenCSRF();

$keranjang = $_SESSION["keranjang_sepeda"] ?? [];

if (!is_array($keranjang)) {
    $keranjang = [];
}

$daftar_sepeda = [];
$total_sewa = 0;
$total_deposit = 0;

if (!empty($keranjang)) {
    $ids = array_values(array_unique(array_filter(
        array_map("intval", $keranjang),
        function ($id) {
            return $id > 0;
        }
    )));

    if (!empty($ids)) {
        $placeholder = implode(",", array_fill(0, count($ids), "?"));

        $query = "
            SELECT
                b.id_sepeda,
                b.kode_sepeda,
                b.nama_sepeda,
                b.merek,
                b.foto,
                b.kondisi,
                b.status,
                bc.nama_kategori,
                cr.harga_per_jam,
                cr.jumlah_deposit
            FROM bikes b
            INNER JOIN bike_categories bc
                ON b.id_kategori = bc.id_kategori
            INNER JOIN category_rates cr
                ON b.id_kategori = cr.id_kategori
               AND cr.status = 'aktif'
            WHERE b.id_sepeda IN ($placeholder)
            ORDER BY b.id_sepeda ASC
        ";

        $stmt = mysqli_prepare($conn, $query);

        if (!$stmt) {
            die("Gagal mengambil data keranjang.");
        }

        $types = str_repeat("i", count($ids));
        mysqli_stmt_bind_param($stmt, $types, ...$ids);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        while ($row = mysqli_fetch_assoc($result)) {
            if (
                $row["status"] !== "tersedia" ||
                $row["kondisi"] !== "baik"
            ) {
                unset($_SESSION["keranjang_sepeda"][$row["id_sepeda"]]);
                continue;
            }

            $daftar_sepeda[] = $row;
        }

        mysqli_stmt_close($stmt);
    }
}

function rupiahKeranjang($angka)
{
    return "Rp " . number_format((float)$angka, 0, ",", ".");
}

$jumlah_sepeda = count($daftar_sepeda);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: radial-gradient(circle at 10% 10%, #dcecff, transparent 35%),
                radial-gradient(circle at 90% 15%, #ffe1ec, transparent 35%),
                linear-gradient(135deg, #f3f8ff, #fff5f8);
            color: #30445f;
            min-height: 100vh;
        }

        .navbar {
            background: #fff;
            padding: 17px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 3px 15px rgba(40,85,140,.08);
        }

        .logo {
            color: #4384d1;
            font-size: 27px;
            font-weight: 800;
            text-decoration: none;
        }

        .logo span {
            color: #e88eae;
        }

        .back-link {
            color: #245da9;
            background: #eaf3ff;
            padding: 10px 17px;
            border-radius: 10px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 700;
        }

        .container {
            width: 86%;
            max-width: 1050px;
            margin: 40px auto;
        }

        h1 {
            color: #245da9;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #74849a;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .message {
            padding: 14px 17px;
            margin-bottom: 20px;
            border-radius: 12px;
            background: #fff0f6;
            color: #b64e7c;
            font-size: 12px;
            font-weight: 600;
        }

        .item {
            background: #fff;
            padding: 20px;
            border-radius: 17px;
            margin-bottom: 16px;
            box-shadow: 0 5px 20px rgba(45,91,145,.08);
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .item img,
        .no-photo {
            width: 125px;
            height: 105px;
            object-fit: cover;
            border-radius: 12px;
            background: #eaf3ff;
            flex-shrink: 0;
        }

        .no-photo {
            display: flex;
            align-items: center;
            justify-content: center;
            color: #8494aa;
            font-size: 11px;
            text-align: center;
            padding: 10px;
        }

        .item-info {
            flex: 1;
        }

        .item-info h3 {
            color: #245da9;
            font-size: 16px;
            margin-bottom: 5px;
        }

        .item-info p {
            color: #8391a4;
            font-size: 11px;
            margin: 3px 0;
        }

        .price {
            color: #df6d9f !important;
            font-weight: 700;
        }

        .remove {
            display: inline-block;
            margin-top: 10px;
            color: #c34f78;
            font-size: 11px;
            font-weight: 700;
            text-decoration: none;
        }

        .summary {
            background: #fff;
            padding: 25px;
            border-radius: 17px;
            margin-top: 25px;
            box-shadow: 0 5px 20px rgba(45,91,145,.08);
        }

        .summary h3 {
            color: #245da9;
            margin-bottom: 15px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 15px;
            padding: 10px 0;
            border-bottom: 1px dashed #e1e6ef;
            font-size: 13px;
        }

        .summary-row strong {
            text-align: right;
        }

        .total {
            color: #bd4f80;
            font-size: 16px;
            font-weight: 800;
            border: none;
            margin-top: 8px;
        }

        .actions {
            display: flex;
            gap: 12px;
            margin-top: 22px;
        }

        .btn {
            flex: 1;
            display: block;
            padding: 14px;
            text-align: center;
            border-radius: 11px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 800;
        }

        .btn-primary {
            background: linear-gradient(110deg, #4384d1, #6b9fdb 65%, #e88eae);
            color: #fff;
        }

        .btn-secondary {
            background: #eaf3ff;
            color: #245da9;
        }

        .empty {
            background: #fff;
            border-radius: 17px;
            padding: 45px 20px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(45,91,145,.08);
        }

        .empty h3 {
            color: #245da9;
            margin-bottom: 9px;
        }

        .empty p {
            color: #7b8ba0;
            font-size: 12px;
            margin-bottom: 20px;
        }

        @media(max-width:600px) {
            .navbar {
                padding: 15px 5%;
            }

            .container {
                width: 90%;
                margin: 28px auto;
            }

            h1 {
                font-size: 22px;
            }

            .item {
                align-items: flex-start;
                flex-wrap: wrap;
                gap: 13px;
                padding: 15px;
            }

            .item img,
            .no-photo {
                width: 95px;
                height: 90px;
            }

            .item-info {
                min-width: 150px;
            }

            .actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">
    <a href="dashboard.php" class="logo">SaVi<span>Ride</span></a>
    <a href="daftar_sepeda.php" class="back-link">Kembali ke Katalog</a>
</nav>

<main class="container">

    <h1>Keranjang Sepeda</h1>
    <p class="subtitle">Periksa sepeda yang ingin kamu pesan sebelum melanjutkan.</p>

    <?php if (isset($_GET["pesan"])): ?>
        <div class="message">
            <?php
            $pesan = [
                "ditambahkan" => "Sepeda berhasil ditambahkan ke keranjang.",
                "sudah_ada" => "Sepeda tersebut sudah ada di keranjang.",
                "dihapus" => "Sepeda berhasil dihapus dari keranjang."
            ];

            echo htmlspecialchars(
                $pesan[$_GET["pesan"]] ?? "Informasi keranjang.",
                ENT_QUOTES,
                "UTF-8"
            );
            ?>
        </div>
    <?php endif; ?>

    <?php if ($jumlah_sepeda > 0): ?>

        <?php foreach ($daftar_sepeda as $sepeda): ?>

            <?php
            $foto = trim($sepeda["foto"] ?? "");
$fotoEksternal = (bool) preg_match('#^https?://#i', $foto);

$lokasiFoto = __DIR__ . "/../" . ltrim($foto, "/\\");
$fotoAda = $foto !== "" && (
    $fotoEksternal || is_file($lokasiFoto)
);

$urlFoto = $fotoEksternal
    ? $foto
    : "../" . ltrim($foto, "/\\");
            $harga = (float)$sepeda["harga_per_jam"];
            $deposit = (float)$sepeda["jumlah_deposit"];
            $total_sewa += $harga;
            $total_deposit += $deposit;
            ?>

            <article class="item">

                <?php if ($fotoAda): ?>
                    <img
                        src="<?= htmlspecialchars($urlFoto, ENT_QUOTES, "UTF-8"); ?>"
                        alt="<?= htmlspecialchars($sepeda["nama_sepeda"], ENT_QUOTES, "UTF-8"); ?>"
                    >
                <?php else: ?>
                    <div class="no-photo">Foto belum tersedia</div>
                <?php endif; ?>

                <div class="item-info">
                    <h3><?= htmlspecialchars($sepeda["nama_sepeda"], ENT_QUOTES, "UTF-8"); ?></h3>

                    <p>Kode: <?= htmlspecialchars($sepeda["kode_sepeda"], ENT_QUOTES, "UTF-8"); ?></p>
                    <p>Kategori: <?= htmlspecialchars($sepeda["nama_kategori"], ENT_QUOTES, "UTF-8"); ?></p>
                    <p>Merek: <?= htmlspecialchars($sepeda["merek"] ?? "-", ENT_QUOTES, "UTF-8"); ?></p>

                    <p class="price">
                        Sewa: <?= rupiahKeranjang($harga); ?>/jam
                    </p>

                    <p>Deposit: <?= rupiahKeranjang($deposit); ?></p>

                    <form
                        action="hapus_keranjang.php"
                        method="POST"
                        onsubmit="return confirm('Hapus sepeda ini dari keranjang?')"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= htmlspecialchars($token_csrf); ?>"
                        >
                        <input
                            type="hidden"
                            name="id_sepeda"
                            value="<?= (int)$sepeda["id_sepeda"]; ?>"
                        >
                        <button type="submit" class="remove">
                            Hapus dari Keranjang
                        </button>
                    </form>
                </div>

            </article>

        <?php endforeach; ?>

        <section class="summary">
            <h3>Ringkasan Pilihan</h3>

            <div class="summary-row">
                <span>Jumlah sepeda</span>
                <strong><?= $jumlah_sepeda; ?> sepeda</strong>
            </div>

            <div class="summary-row">
                <span>Tarif per jam seluruh sepeda</span>
                <strong><?= rupiahKeranjang($total_sewa); ?></strong>
            </div>

            <div class="summary-row">
                <span>Total deposit</span>
                <strong><?= rupiahKeranjang($total_deposit); ?></strong>
            </div>

            <div class="summary-row total">
                <span>Deposit + tarif per jam</span>
                <strong><?= rupiahKeranjang($total_sewa + $total_deposit); ?></strong>
            </div>

            <p style="margin-top:12px;color:#8492a5;font-size:11px;line-height:1.7;">
                Biaya sewa akhir dihitung berdasarkan durasi yang dipilih pada tahap pemesanan.
            </p>

            <div class="actions">
                <a href="daftar_sepeda.php" class="btn btn-secondary">
                    Tambah Sepeda Lain
                </a>

                <a href="form_pemesanan.php" class="btn btn-primary">
                    Lanjutkan Pemesanan
                </a>
            </div>
        </section>

    <?php else: ?>

        <div class="empty">
            <h3>Keranjang Masih Kosong</h3>
            <p>Silakan pilih sepeda dari katalog untuk memulai pemesanan.</p>

            <a href="daftar_sepeda.php" class="btn btn-primary">
                Lihat Katalog Sepeda
            </a>
        </div>

    <?php endif; ?>

</main>

</body>
</html>





