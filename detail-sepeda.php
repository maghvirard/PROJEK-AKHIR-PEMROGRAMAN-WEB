
<?php
require_once "config/database.php";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function rupiah($value) {
    return "Rp" . number_format((float)$value, 0, ",", ".");
}

$id_sepeda = isset($_GET["id_sepeda"]) ? (int)$_GET["id_sepeda"] : 0;

if ($id_sepeda <= 0) {
    http_response_code(404);
    die("Sepeda tidak ditemukan. <a href='sepeda.php'>Kembali ke katalog</a>");
}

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
    WHERE b.id_sepeda = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);

if (!$stmt) {
    die("Gagal menyiapkan query: " . e(mysqli_error($conn)));
}

mysqli_stmt_bind_param($stmt, "i", $id_sepeda);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$sepeda = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$sepeda) {
    http_response_code(404);
    die("Sepeda tidak ditemukan. <a href='sepeda.php'>Kembali ke katalog</a>");
}

$foto = trim($sepeda["foto"] ?? "");
$lokasiFoto = __DIR__ . "/" . ltrim($foto, "/\\");
$fotoAda = $foto !== "" && is_file($lokasiFoto);

$bisaDisewa =
    $sepeda["status"] === "tersedia" &&
    $sepeda["kondisi"] === "baik" &&
    $sepeda["harga_per_jam"] !== null;

$status = [
    "tersedia" => "Tersedia",
    "disewa" => "Sedang Disewa",
    "nonaktif" => "Tidak Aktif"
];

$kondisi = [
    "baik" => "Baik",
    "perawatan" => "Dalam Perawatan",
    "rusak" => "Rusak"
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($sepeda["nama_sepeda"]) ?> - SaVi Ride</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Poppins',sans-serif;background:#f5f8ff;color:#26364b}
a{text-decoration:none}
.navbar{background:white;padding:17px 7%;display:flex;justify-content:space-between;align-items:center;box-shadow:0 3px 15px rgba(0,0,0,.05)}
.logo{color:#3979cf;font-size:25px;font-weight:800}
.logo span{color:#ef8eb8}
.nav-links{display:flex;gap:25px}
.nav-links a{color:#53677f;font-size:13px;font-weight:600}
.nav-links a:hover{color:#3979cf}
.hero{background:linear-gradient(120deg,#245da9,#3979cf);padding:45px 20px;text-align:center;color:white}
.hero h1{font-size:30px}
.hero p{font-size:13px;color:#eaf3ff;margin-top:8px}
.container{max-width:1050px;margin:55px auto;padding:0 22px}
.breadcrumb{font-size:12px;color:#8090a5;margin-bottom:25px}
.breadcrumb a{color:#3979cf}
.detail-card{display:grid;grid-template-columns:1fr 1fr;background:white;border-radius:20px;overflow:hidden;box-shadow:0 8px 30px rgba(44,91,150,.08)}
.photo{background:#ffffff;min-height:430px;display:flex;align-items:center;justify-content:center}
.photo img{width:100%;height:100%;min-height:430px;object-fit:contain}
.no-photo{color:#8090a5;font-size:14px}
.content{padding:38px;background:linear-gradient(135deg,#eaf3ff 0%,#f5f8ff 65%,#fff0f6 100%)}
.category{display:inline-block;background:#fff0f6;color:#df6d9f;padding:7px 14px;border-radius:20px;font-size:11px;font-weight:700}
h2{font-size:27px;color:#245da9;margin:15px 0 5px}
.code{font-size:12px;color:#91a0b2;margin-bottom:20px}
.description{font-size:13px;color:#718096;line-height:1.9;margin-bottom:25px}
.info{border-top:1px solid #edf1f7}
.info-row{display:flex;justify-content:space-between;gap:12px;padding:13px 0;border-bottom:1px solid #edf1f7;font-size:12px}
.info-row span:first-child{color:#8090a5}
.info-row strong{color:#245da9;text-align:right}
.price{font-size:21px!important;color:#3979cf!important}
.status{color:#21966b!important}
.actions{display:flex;flex-direction:column;gap:12px;margin-top:25px}
.btn{display:block;text-align:center;padding:13px;border-radius:10px;font-size:13px;font-weight:700}
.btn-primary{background:#3979cf;color:white}
.btn-primary:hover{background:#245da9}
.btn-disabled{background:#dce3ed;color:#8090a5}
.btn-back{border:1px solid #3979cf;color:#3979cf}
@media(max-width:750px){
.detail-card{grid-template-columns:1fr}
.photo,.photo img{min-height:280px}
.content{padding:25px}
.nav-links a:not(:first-child){display:none}
}
</style>
</head>
<body>

<nav class="navbar">
    <a href="index.html" class="logo">SaVi<span>Ride</span></a>
    <div class="nav-links">
        <a href="index.html">Beranda</a>
        <a href="sepeda.php">Sepeda</a>
    </div>
</nav>

<section class="hero">
    <h1>Detail Sepeda</h1>
    <p>Informasi lengkap sepeda SaVi Ride</p>
</section>

<main class="container">
    <div class="breadcrumb">
        <a href="sepeda.php">Katalog Sepeda</a> / Detail Sepeda
    </div>

    <section class="detail-card">
        <div class="photo">
            <?php if ($fotoAda): ?>
                <img src="<?= e(ltrim($foto, "/\\")) ?>" alt="<?= e($sepeda["nama_sepeda"]) ?>">
            <?php else: ?>
                <div class="no-photo">Foto sepeda belum tersedia</div>
            <?php endif; ?>
        </div>

        <div class="content">
            <span class="category"><?= e($sepeda["nama_kategori"]) ?></span>

            <h2><?= e($sepeda["nama_sepeda"]) ?></h2>
            <div class="code">Kode Sepeda: <?= e($sepeda["kode_sepeda"]) ?></div>

            <p class="description">
                <?= e($sepeda["deskripsi"] ?: "Sepeda siap menemani perjalananmu bersama SaVi Ride.") ?>
            </p>

            <div class="info">
                <div class="info-row">
                    <span>Merek</span>
                    <strong><?= e($sepeda["merek"] ?: "-") ?></strong>
                </div>

                <div class="info-row">
                    <span>Kategori</span>
                    <strong><?= e($sepeda["nama_kategori"]) ?></strong>
                </div>

                <div class="info-row">
                    <span>Kondisi</span>
                    <strong><?= e($kondisi[$sepeda["kondisi"]] ?? $sepeda["kondisi"]) ?></strong>
                </div>

                <div class="info-row">
                    <span>Status</span>
                    <strong class="<?= $bisaDisewa ? "status" : "" ?>">
                        <?= e($status[$sepeda["status"]] ?? $sepeda["status"]) ?>
                    </strong>
                </div>

                <div class="info-row">
                    <span>Harga Sewa</span>
                    <strong class="price">
                        <?= $sepeda["harga_per_jam"] !== null
                            ? rupiah($sepeda["harga_per_jam"]) . " / jam"
                            : "Tarif belum tersedia" ?>
                    </strong>
                </div>

                <div class="info-row">
                    <span>Deposit</span>
                    <strong>
                        <?= $sepeda["jumlah_deposit"] !== null
                            ? rupiah($sepeda["jumlah_deposit"])
                            : "Belum tersedia" ?>
                    </strong>
                </div>
            </div>

            <div class="actions">
                <?php if ($bisaDisewa): ?>
                    <a class="btn btn-primary"
                       href="penyewa/form_pemesanan.php?id_sepeda=<?= (int)$sepeda["id_sepeda"] ?>">
                        Pesan Sepeda Ini
                    </a>
                <?php else: ?>
                    <span class="btn btn-disabled">Sepeda Tidak Dapat Disewa</span>
                <?php endif; ?>

                <a href="sepeda.php" class="btn btn-back">Kembali ke Katalog</a>
            </div>
        </div>
    </section>
</main>
</body>
</html>







