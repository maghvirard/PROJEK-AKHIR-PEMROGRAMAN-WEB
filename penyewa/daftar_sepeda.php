
<?php
require_once "../includes/auth.php";
wajibRole("penyewa");
$jumlah_keranjang = count($_SESSION["keranjang_sepeda"] ?? []);

require_once "../config/database.php";

// Mengambil sepeda yang layak dan tersedia untuk disewa
$query = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.kondisi,
        b.status,
        b.foto,
        b.deskripsi,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit
    FROM bikes b
    INNER JOIN bike_categories bc
        ON b.id_kategori = bc.id_kategori
    LEFT JOIN category_rates cr
        ON b.id_kategori = cr.id_kategori
        AND cr.status = 'aktif'
    WHERE b.kondisi = 'baik'
        AND b.status = 'tersedia'
    ORDER BY b.id_sepeda ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . mysqli_error($conn));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Sepeda - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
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
            background: white;
            padding: 17px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 3px 15px rgba(40, 85, 140, 0.08);
        }

        .logo {
            color: #4384d1;
            font-size: 27px;
            font-weight: 800;
            text-decoration: none;
            letter-spacing: -1px;
        }

        .back-link {
            text-decoration: none;
            background: #eaf3ff;
            color: #245da9;
            padding: 10px 18px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
        }

        .container {
            width: 86%;
            max-width: 1200px;
            margin: 40px auto;
        }

        .heading {
            margin-bottom: 28px;
        }

        .heading h1 {
            color: #245da9;
            font-size: 27px;
            margin-bottom: 8px;
        }

        .heading p {
            color: #74849a;
            font-size: 14px;
        }

        .jumlah {
            display: inline-block;
            margin-top: 15px;
            background: #fff0f6;
            color: #df6d9f;
            padding: 8px 15px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
        }

        .bike-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 25px;
        }

        .bike-card {
            background: white;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(45, 91, 145, 0.09);
            transition: 0.25s;
        }

        .bike-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(45, 91, 145, 0.15);
        }

        .bike-photo {
            width: 100%;
            height: 200px;
            object-fit: cover;
            background: #eaf3ff;
            display: block;
        }

        .no-photo {
            height: 200px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at 10% 10%, #dcecff, transparent 35%),
                radial-gradient(circle at 90% 15%, #ffe1ec, transparent 35%),
                linear-gradient(135deg, #f3f8ff, #fff5f8);
            color: #8b9bb0;
            font-size: 13px;
        }

        .bike-content {
            padding: 20px;
        }

        .bike-content h3 {
            color: #245da9;
            font-size: 17px;
            margin-bottom: 5px;
        }

        .bike-code {
            color: #91a0b2;
            font-size: 11px;
            margin-bottom: 15px;
        }

        .category {
            display: inline-block;
            background: #eaf3ff;
            color: #3979cf;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .bike-info {
            border-top: 1px solid #edf0f5;
            padding-top: 13px;
            display: grid;
            gap: 9px;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            font-size: 12px;
        }

        .info-label {
            color: #8997a9;
        }

        .info-value {
            color: #40536b;
            font-weight: 600;
            text-align: right;
        }

        .price {
            color: #df6d9f;
        }

        .description {
            margin-top: 14px;
            padding-top: 12px;
            border-top: 1px solid #edf0f5;
            color: #78879a;
            font-size: 12px;
            line-height: 1.7;
        }

        .add-cart {
            width: 100%;
            margin-top: 16px;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: linear-gradient(110deg, #4384d1, #6b9fdb 65%, #e88eae);
            color: white;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
        }

        .add-cart:hover {
            background: #245da9;
        }

        .add-cart:disabled {
            background: #aeb8c5;
            cursor: not-allowed;
        }


        .logo span {
            color: #e88eae;
        }
        .cart-actions { display: flex; align-items: center; gap: 10px; }
        .cart-link { text-decoration: none; background: #fff0f6; color: #df6d9f; padding: 10px 18px; border-radius: 10px; font-size: 13px; font-weight: 600; }
        .empty {
            background: white;
            border-radius: 16px;
            padding: 45px 20px;
            text-align: center;
            color: #7d8da2;
            box-shadow: 0 5px 20px rgba(45, 91, 145, 0.07);
        }

        .empty h3 {
            color: #245da9;
            margin-bottom: 8px;
        }

        @media (max-width: 600px) {
            .navbar {
                padding: 15px 5%;
            }

            .container {
                width: 90%;
                margin: 28px auto;
            }

            .heading h1 {
                font-size: 22px;
            }

            .bike-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>

    <nav class="navbar">
        <a href="dashboard.php" class="logo">SaVi<span>Ride</span></a>
        <div class="cart-actions">
            <a href="keranjang.php" class="cart-link">Keranjang (<?= $jumlah_keranjang; ?>)</a>
            <a href="dashboard.php" class="back-link">Kembali ke Dashboard</a>
        </div>
    </nav>

    <main class="container">

        <section class="heading">
            <h1>Daftar Sepeda</h1>
            <p>Pilih sepeda yang tersedia dan nikmati perjalanan bersama SaVi Ride.</p>

            <span class="jumlah">
                <?= mysqli_num_rows($result); ?> sepeda tersedia
            </span>
        </section>

        <?php if (mysqli_num_rows($result) > 0): ?>

            <div class="bike-grid">

                <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>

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
?>

                    <article class="bike-card">

                        <?php if ($fotoAda): ?>
                            <img
                                src="<?= e($urlFoto); ?>"
                                alt="<?= e($sepeda["nama_sepeda"]); ?>"
                                class="bike-photo"
                            >
                        <?php else: ?>
                            <div class="no-photo">
                                Foto sepeda belum tersedia
                            </div>
                        <?php endif; ?>

                        <div class="bike-content">

                            <h3><?= e($sepeda["nama_sepeda"]); ?></h3>

                            <p class="bike-code">
                                Kode: <?= e($sepeda["kode_sepeda"]); ?>
                            </p>

                            <span class="category">
                                <?= e($sepeda["nama_kategori"]); ?>
                            </span>

                            <div class="bike-info">

                                <div class="info-row">
                                    <span class="info-label">Merek</span>
                                    <span class="info-value">
                                        <?= e($sepeda["merek"] ?: "-"); ?>
                                    </span>
                                </div>

                                <div class="info-row">
                                    <span class="info-label">Kondisi</span>
                                    <span class="info-value">
                                        Baik
                                    </span>
                                </div>

                                <div class="info-row">
                                    <span class="info-label">Status</span>
                                    <span class="info-value">
                                        Tersedia
                                    </span>
                                </div>

                                <div class="info-row">
                                    <span class="info-label">Harga sewa</span>
                                    <span class="info-value price">
                                        <?php
                                        echo $sepeda["harga_per_jam"] !== null
                                            ? "Rp" . number_format((float)$sepeda["harga_per_jam"], 0, ",", ".") . "/jam"
                                            : "Tarif belum tersedia";
                                        ?>
                                    </span>
                                </div>

                                <div class="info-row">
                                    <span class="info-label">Deposit</span>
                                    <span class="info-value">
                                        <?php
                                        echo $sepeda["jumlah_deposit"] !== null
                                            ? "Rp" . number_format((float)$sepeda["jumlah_deposit"], 0, ",", ".")
                                            : "Belum tersedia";
                                        ?>
                                    </span>
                                </div>

                            </div>

                            <p class="description">
                                <?= e($sepeda["deskripsi"] ?: "Belum ada deskripsi sepeda."); ?>
                            </p>

                            <form action="tambah_keranjang.php" method="POST">
                                <input
                                    type="hidden"
                                    name="id_sepeda"
                                    value="<?= (int)$sepeda["id_sepeda"]; ?>"
                                >

                                <button
                                    type="submit"
                                    class="add-cart"
                                    <?= ($sepeda["harga_per_jam"] === null || $sepeda["jumlah_deposit"] === null) ? "disabled" : ""; ?>
                                >
                                    <?= ($sepeda["harga_per_jam"] === null || $sepeda["jumlah_deposit"] === null) ? "Tarif Belum Tersedia" : "Tambah ke Keranjang"; ?>
                                </button>
                            </form>
                            </p>

                        </div>
                    </article>

                <?php endwhile; ?>

            </div>

        <?php else: ?>

            <div class="empty">
                <h3>Belum Ada Sepeda Tersedia</h3>
                <p>Saat ini belum ada sepeda yang dapat disewa.</p>
            </div>

        <?php endif; ?>

    </main>

    <?php mysqli_free_result($result); ?>

</body>
</html>




