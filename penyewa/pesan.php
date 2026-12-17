
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

$idSepeda = filter_input(INPUT_GET, 'id_sepeda', FILTER_VALIDATE_INT);

if (!$idSepeda) {
    header("Location: ../sepeda.html");
    exit;
}

$sql = "
    SELECT
        b.id_sepeda,
        b.kode_sepeda,
        b.nama_sepeda,
        b.merek,
        b.deskripsi,
        b.foto,
        bc.nama_kategori,
        cr.harga_per_jam,
        cr.jumlah_deposit
    FROM bikes b
    JOIN bike_categories bc ON b.id_kategori = bc.id_kategori
    JOIN category_rates cr ON b.id_kategori = cr.id_kategori
    WHERE b.id_sepeda = ?
      AND b.kondisi = 'baik'
      AND b.status = 'tersedia'
      AND cr.status = 'aktif'
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);

if (!$stmt) {
    die("Terjadi kesalahan saat mengambil data sepeda.");
}

mysqli_stmt_bind_param($stmt, "i", $idSepeda);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$sepeda = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$sepeda) {
    die("Sepeda tidak tersedia atau tarif belum aktif.");
}

$error = $_SESSION['booking_error'] ?? '';
unset($_SESSION['booking_error']);

function rupiah($angka) {
    return 'Rp' . number_format((float)$angka, 0, ',', '.');
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Formulir Pemesanan - SaVi Ride</title>

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
}

body {
    font-family: 'Poppins', sans-serif;
    background: #f4f8ff;
    color: #253858;
    padding: 30px 16px;
}

.container {
    max-width: 850px;
    margin: auto;
}

.topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 28px;
}

.logo {
    color: #3979cf;
    font-size: 23px;
    font-weight: 800;
}

.topbar a {
    color: #3979cf;
    text-decoration: none;
    font-weight: 600;
}

h1 {
    color: #245da9;
    font-size: 29px;
    margin-bottom: 7px;
}

.subtitle {
    color: #718096;
    margin-bottom: 25px;
    line-height: 1.7;
}

.card {
    background: white;
    padding: 27px;
    border-radius: 18px;
    box-shadow: 0 8px 30px rgba(40, 90, 150, .08);
    margin-bottom: 22px;
}

.bike {
    background: #eaf3ff;
    border-left: 5px solid #3979cf;
}

.bike h2 {
    color: #245da9;
    margin-bottom: 12px;
}

.bike p {
    margin: 6px 0;
    color: #586b85;
}

.price {
    color: #df6d9f !important;
    font-size: 20px;
    font-weight: 800;
    margin-top: 13px !important;
}

label {
    display: block;
    margin: 16px 0 7px;
    font-weight: 600;
    color: #34445a;
    font-size: 14px;
}

input, select, textarea {
    width: 100%;
    padding: 13px 14px;
    border: 1px solid #d8e2f0;
    border-radius: 9px;
    font: inherit;
    font-size: 14px;
    background: white;
    color: #34445a;
    outline: none;
}

input:focus, select:focus, textarea:focus {
    border-color: #3979cf;
    box-shadow: 0 0 0 3px rgba(57,121,207,.10);
}

textarea {
    min-height: 95px;
    resize: vertical;
}

.error {
    background: #fff0f6;
    color: #bd477d;
    padding: 14px;
    border-radius: 9px;
    margin-bottom: 18px;
    border-left: 4px solid #df6d9f;
}

button {
    width: 100%;
    border: none;
    border-radius: 10px;
    padding: 15px;
    margin-top: 25px;
    background: #3979cf;
    color: white;
    font: inherit;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

button:hover {
    background: #245da9;
}

footer {
    text-align: center;
    color: #8995a5;
    font-size: 13px;
    padding: 20px;
}

@media(max-width: 600px) {
    .card {
        padding: 20px;
    }

    .topbar {
        align-items: flex-start;
    }

    h1 {
        font-size: 24px;
    }
}
</style>
</head>

<body>
<div class="container">

    <div class="topbar">
        <div class="logo">SaVi Ride</div>
        <a href="../sepeda.html">Kembali ke Sepeda</a>
    </div>

    <h1>Formulir Pemesanan</h1>
    <p class="subtitle">
        Lengkapi data berikut untuk menyewa sepeda SaVi Ride.
    </p>

    <?php if ($error): ?>
        <div class="error"><?= e($error) ?></div>
    <?php endif; ?>

    <div class="card bike">
        <h2><?= e($sepeda['nama_sepeda']) ?></h2>
        <p>Kode: <?= e($sepeda['kode_sepeda']) ?></p>
        <p>Kategori: <?= e($sepeda['nama_kategori']) ?></p>
        <p>Merek: <?= e($sepeda['merek'] ?? '-') ?></p>

        <p class="price">
            <?= rupiah($sepeda['harga_per_jam']) ?> / jam
        </p>

        <p>Deposit: <?= rupiah($sepeda['jumlah_deposit']) ?></p>
    </div>

    <form action="proses-pesan.php" method="POST" class="card">

        <input type="hidden" name="id_sepeda"
               value="<?= (int)$sepeda['id_sepeda'] ?>">

        <label for="nama">Nama Lengkap</label>
        <input type="text" id="nama" name="nama"
               maxlength="100" autocomplete="name" required>

        <label for="no_hp">Nomor HP</label>
        <input type="tel" id="no_hp" name="no_hp"
               maxlength="20" autocomplete="tel" required>

        <label for="email">Email</label>
        <input type="email" id="email" name="email"
               autocomplete="email" required>

        <label for="tanggal">Tanggal Penyewaan</label>
        <input type="date" id="tanggal" name="tanggal"
               min="<?= date('Y-m-d') ?>" required>

        <label for="jam">Jam Mulai</label>
        <input type="time" id="jam" name="jam" required>

        <label for="durasi">Durasi Penyewaan</label>
        <select id="durasi" name="durasi" required>
            <option value="">Pilih durasi</option>
            <?php foreach ([1,2,3,4,5,6,8] as $durasi): ?>
                <option value="<?= $durasi ?>">
                    <?= $durasi ?> Jam
                </option>
            <?php endforeach; ?>
        </select>

        <label for="jenis_pengambilan">Jenis Pengambilan</label>
        <select id="jenis_pengambilan"
                name="jenis_pengambilan" required>
            <option value="">Pilih pengambilan</option>
            <option value="sekarang">Ambil Sekarang</option>
            <option value="nanti">Ambil Nanti</option>
        </select>

        <label for="lokasi">Lokasi Pengambilan</label>
        <input type="text" id="lokasi" name="lokasi"
               maxlength="255" placeholder="Masukkan lokasi pengambilan">

        <label for="catatan">Catatan Tambahan</label>
        <textarea id="catatan" name="catatan"
                  placeholder="Tambahkan catatan jika diperlukan"></textarea>

        <button type="submit">Lanjutkan Pemesanan</button>
    </form>

</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    const form = document.querySelector("form");

    if (!form) return;

    form.addEventListener("submit", function (event) {
        const nama = form.querySelector('[name="nama"]');
        const hp = form.querySelector('[name="no_hp"]');
        const email = form.querySelector('[name="email"]');
        const tanggal = form.querySelector('[name="tanggal"]');
        const jam = form.querySelector('[name="jam"]');
        const durasi = form.querySelector('[name="durasi"]');
        const pengambilan = form.querySelector('[name="jenis_pengambilan"]');

        const wajib = [
            nama, hp, email, tanggal,
            jam, durasi, pengambilan
        ];

        for (const input of wajib) {
            if (!input || !input.value.trim()) {
                event.preventDefault();
                alert("Mohon lengkapi seluruh data pemesanan.");
                if (input) input.focus();
                return;
            }
        }

        if (!/^[0-9]{10,15}$/.test(hp.value.trim())) {
            event.preventDefault();
            alert("Nomor HP harus terdiri dari 10–15 angka.");
            hp.focus();
            return;
        }

        if (!email.validity.valid) {
            event.preventDefault();
            alert("Masukkan alamat email yang valid.");
            email.focus();
            return;
        }

        if (Number(durasi.value) <= 0) {
            event.preventDefault();
            alert("Durasi penyewaan harus lebih dari nol.");
            durasi.focus();
        }
    });
});
</script>


<footer>
    &copy; 2026 SaVi Ride - Padang Rental Bike
</footer>
</body>
</html>
