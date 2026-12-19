
<?php
require_once "config/database.php";

$query = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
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
    WHERE b.status = 'tersedia'
      AND b.kondisi = 'baik'
    ORDER BY b.id_sepeda ASC
";

$result = mysqli_query($conn, $query);

if (!$result) {
    die("Gagal mengambil data sepeda: " . htmlspecialchars(mysqli_error($conn)));
}

function saviEscape($data) {
    return htmlspecialchars((string)($data ?? ""), ENT_QUOTES, "UTF-8");
}

function saviRupiah($angka) {
    return "Rp" . number_format((float)$angka, 0, ",", ".");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pilihan Sepeda - SaVi Ride</title>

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
.nav-links{display:flex;gap:25px;align-items:center}
.nav-links a{color:#53677f;font-size:13px;font-weight:600}
.nav-links a:hover{color:#3979cf}
.nav-button{background:#3979cf;color:white!important;padding:11px 19px;border-radius:25px}
.hero{background:linear-gradient(120deg,#245da9,#3979cf);color:white;text-align:center;padding:75px 20px}
.hero small{color:#ffd8e9;font-weight:700;letter-spacing:3px}
.hero h1{font-size:38px;margin:13px 0}
.hero p{max-width:650px;margin:auto;font-size:14px;line-height:1.9;color:#eaf3ff}
.container{max-width:1200px;margin:55px auto;padding:0 22px}
.section-heading{text-align:center;margin-bottom:35px}
.section-heading small{color:#ef8eb8;font-weight:700;letter-spacing:2px}
.section-heading h2{color:#245da9;font-size:29px;margin:8px 0}
.section-heading p{color:#8090a5;font-size:13px}
.filter-list{display:flex;justify-content:center;gap:12px;flex-wrap:wrap;margin-bottom:35px}
.filter-btn{border:1px solid #dce7f5;background:white;color:#53677f;padding:10px 19px;border-radius:25px;font-family:inherit;font-size:12px;font-weight:600;cursor:pointer}
.filter-btn:hover,.filter-btn.active{background:#3979cf;color:white;border-color:#3979cf}
.bike-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:25px}
.bike-card{background:white;border-radius:18px;overflow:hidden;box-shadow:0 7px 25px rgba(44,91,150,.07);transition:.3s}
.bike-card:hover{transform:translateY(-6px);box-shadow:0 12px 30px rgba(44,91,150,.12)}
.bike-image{height:220px;background:#eaf3ff;overflow:hidden}
.bike-image img{width:100%;height:100%;object-fit:cover;transition:.4s}
.bike-card:hover .bike-image img{transform:scale(1.05)}
.no-photo{height:220px;display:flex;align-items:center;justify-content:center;background:linear-gradient(135deg,#eaf3ff,#fff0f6);color:#8090a5;font-size:13px}
.bike-content{padding:22px}
.bike-category{display:inline-block;background:#fff0f6;color:#df6d9f;padding:6px 12px;border-radius:20px;font-size:11px;font-weight:700}
.bike-content h3{color:#245da9;font-size:18px;margin:13px 0 7px}
.bike-code{color:#91a0b2;font-size:11px;margin-bottom:8px}
.bike-content p{color:#8090a5;font-size:12px;line-height:1.8;min-height:43px}
.bike-price{display:flex;justify-content:space-between;align-items:center;gap:8px;padding:15px 0;margin-top:10px;border-top:1px solid #edf1f7}
.bike-price strong{color:#3979cf;font-size:17px}
.bike-price span{color:#8090a5;font-size:11px}
.bike-deposit{font-size:11px;color:#8090a5;margin-bottom:15px}
.detail-btn{display:block;text-align:center;background:#3979cf;color:white;padding:12px;border-radius:9px;font-size:12px;font-weight:700;transition:.3s}
.detail-btn:hover{background:#245da9}
.cta{background:#fff0f6;text-align:center;padding:55px 20px;margin-top:65px}
.cta h2{color:#245da9;font-size:27px;margin-bottom:10px}
.cta p{color:#718096;font-size:13px;margin-bottom:22px}
.cta a{display:inline-block;background:#3979cf;color:white;padding:13px 25px;border-radius:25px;font-size:13px;font-weight:700}
footer{background:#245da9;color:white;text-align:center;padding:23px;font-size:12px}
.empty-state{grid-column:1/-1;background:white;border-radius:18px;padding:45px 20px;text-align:center;color:#8090a5;font-size:13px;line-height:1.8}
@media(max-width:900px){.bike-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:600px){.bike-grid{grid-template-columns:1fr}.hero h1{font-size:28px}.nav-links{gap:12px}.nav-links a:not(.nav-button){display:none}}
</style>
</head>

<body>
<nav class="navbar">
    <a href="index.html" class="logo">SaVi<span>Ride</span></a>
    <div class="nav-links">
        <a href="index.html">Beranda</a>
        <a href="index.html#tentang">Tentang Kami</a>
        <a href="sepeda.php">Sepeda</a>
        <a href="index.html#kontak">Kontak</a>
        <a href="#pilihan-sepeda" class="nav-button">Pesan Sekarang</a>
    </div>
</nav>

<section class="hero">
    <small>SaVi RIDE - PADANG RENTAL BIKE</small>
    <h1>Pilihan Sepeda Kami</h1>
    <p>Temukan sepeda yang sesuai dengan kebutuhan perjalananmu. Pilih sepeda favorit dan nikmati pengalaman berkeliling Kota Padang bersama SaVi Ride.</p>
</section>

<main class="container" id="pilihan-sepeda">
    <div class="section-heading">
        <small>KOLEKSI SEPEDA</small>
        <h2>Pilih Sepeda Favoritmu</h2>
        <p>Tersedia berbagai jenis sepeda dengan harga sewa terjangkau.</p>
    </div>

    <div class="filter-list">
        <button class="filter-btn active" data-filter="semua">Semua Sepeda</button>
        <button class="filter-btn" data-filter="gunung">Sepeda Gunung</button>
        <button class="filter-btn" data-filter="lipat">Sepeda Lipat</button>
        <button class="filter-btn" data-filter="listrik">Sepeda Listrik</button>
    </div>

    <div class="bike-grid">
    <?php if (mysqli_num_rows($result) > 0): ?>
        <?php while ($sepeda = mysqli_fetch_assoc($result)): ?>
            <?php
                $namaKategori = strtolower($sepeda["nama_kategori"]);

                if (strpos($namaKategori, "gunung") !== false) {
                    $kategori = "gunung";
                } elseif (strpos($namaKategori, "lipat") !== false) {
                    $kategori = "lipat";
                } elseif (strpos($namaKategori, "listrik") !== false) {
                    $kategori = "listrik";
                } else {
                    $kategori = "lainnya";
                }

                $foto = trim($sepeda["foto"] ?? "");
$fotoEksternal = (bool) preg_match('#^https?://#i', $foto);

$lokasiFoto = __DIR__ . "/" . ltrim($foto, "/\\");
$fotoAda = $foto !== "" && (
    $fotoEksternal || is_file($lokasiFoto)
);

$urlFoto = $fotoEksternal
    ? $foto
    : ltrim($foto, "/\\");
?>

            <article class="bike-card" data-category="<?= saviEscape($kategori) ?>">
                <div class="bike-image">
                    <?php if ($fotoAda): ?>
                        <img src="<?= saviEscape($urlFoto) ?>" alt="<?= saviEscape($sepeda["nama_sepeda"]) ?>" loading="lazy">
                    <?php else: ?>
                        <div class="no-photo">Foto sepeda belum tersedia</div>
                    <?php endif; ?>
                </div>

                <div class="bike-content">
                    <span class="bike-category"><?= saviEscape($sepeda["nama_kategori"]) ?></span>
                    <h3><?= saviEscape($sepeda["nama_sepeda"]) ?></h3>
                    <div class="bike-code">Kode: <?= saviEscape($sepeda["kode_sepeda"]) ?></div>
                    <p><?= saviEscape($sepeda["deskripsi"] ?: "Sepeda siap digunakan untuk perjalananmu.") ?></p>

                    <div class="bike-price">
                        <strong>
                            <?= $sepeda["harga_per_jam"] !== null ? saviRupiah($sepeda["harga_per_jam"]) : "Tarif belum tersedia" ?>
                        </strong>
                        <span>/ jam</span>
                    </div>

                    <div class="bike-deposit">
                        Deposit:
                        <?= $sepeda["jumlah_deposit"] !== null ? saviRupiah($sepeda["jumlah_deposit"]) : "Belum tersedia" ?>
                    </div>

                    <a href="detail-sepeda.php?id_sepeda=<?= (int)$sepeda["id_sepeda"] ?>" class="detail-btn">
                        Lihat Detail
                    </a>
                </div>
            </article>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="empty-state">
            <h3>Belum Ada Sepeda Tersedia</h3>
            <p>Sepeda yang tersedia akan ditampilkan di halaman ini.</p>
        </div>
    <?php endif; ?>
    </div>
</main>

<section class="cta">
    <h2>Sudah Menemukan Sepeda Favoritmu?</h2>
    <p>Yuk, mulai rencanakan perjalanan seru bersama SaVi Ride!</p>
    <a href="#pilihan-sepeda">Pilih Sepeda Sekarang</a>
</section>

<footer>&copy; 2026 SaVi Ride - Padang Rental Bike</footer>

<script>
const tombolFilter = document.querySelectorAll(".filter-btn");
const kartuSepeda = document.querySelectorAll(".bike-card");

tombolFilter.forEach(tombol => {
    tombol.addEventListener("click", function () {
        tombolFilter.forEach(item => item.classList.remove("active"));
        this.classList.add("active");

        const kategori = this.dataset.filter;

        kartuSepeda.forEach(kartu => {
            kartu.style.display =
                kategori === "semua" || kartu.dataset.category === kategori
                ? ""
                : "none";
        });
    });
});
</script>
</body>
</html>

<?php
mysqli_free_result($result);
?>

