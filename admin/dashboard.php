
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

function hitungData($conn, $query) {
    $result = mysqli_query($conn, $query);
    if (!$result) return 0;

    $data = mysqli_fetch_assoc($result);
    return (int)($data["total"] ?? 0);
}

$total_sepeda = hitungData($conn, "SELECT COUNT(*) AS total FROM bikes");
$total_penyewa = hitungData($conn, "SELECT COUNT(*) AS total FROM users WHERE role = 'penyewa'");
$total_booking = hitungData($conn, "SELECT COUNT(*) AS total FROM bookings");
$total_pembayaran = hitungData($conn, "SELECT COUNT(*) AS total FROM payments WHERE status = 'menunggu'");
$nama_admin = htmlspecialchars($_SESSION["nama"] ?? "Admin");
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard Admin - SaVi Ride</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

<style>
*{margin:0;padding:0;box-sizing:border-box}
body{font-family:'Poppins',sans-serif;background:#f5f8ff;color:#26364b}
.sidebar{position:fixed;left:0;top:0;width:250px;height:100vh;background:linear-gradient(180deg,#245da9,#3979cf);padding:28px 18px;color:white;overflow-y:auto}
.brand{font-size:25px;font-weight:800;margin:0 12px 8px}
.brand span{color:#ffb4d2}
.sidebar p{font-size:12px;color:#dceaff;margin:0 12px 30px}
.menu-title{font-size:11px;color:#c9dcf7;margin:20px 12px 10px;text-transform:uppercase;letter-spacing:1px}
.sidebar a{display:block;text-decoration:none;color:white;padding:11px 13px;border-radius:10px;font-size:13px;margin:4px 0;transition:.2s}
.sidebar a:hover,.sidebar a.active{background:rgba(255,255,255,.2)}
.sidebar .logout{margin-top:25px;background:#ef8eb8;color:#fff}
.main{margin-left:250px;padding:35px;min-height:100vh}
.topbar{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;gap:15px}
.topbar h1{font-size:25px;color:#245da9}
.topbar p{font-size:13px;color:#8492a6;margin-top:5px}
.welcome{background:linear-gradient(120deg,#245da9,#3979cf);padding:25px 28px;border-radius:18px;color:white;margin-bottom:28px}
.welcome h2{font-size:20px;margin-bottom:6px}
.welcome p{font-size:13px;color:#e4efff}
.stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:18px;margin-bottom:32px}
.stat{background:white;padding:22px;border-radius:16px;box-shadow:0 5px 20px rgba(44,91,150,.06);border:1px solid #edf2fa}
.stat p{font-size:12px;color:#8290a4;margin-bottom:12px}
.stat h3{font-size:28px;color:#245da9}
.stat:nth-child(2) h3{color:#df6d9f}
.stat:nth-child(4) h3{color:#df6d9f}
.section-title{font-size:18px;color:#245da9;margin-bottom:16px}
.menu-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:15px}
.menu-card{display:block;text-decoration:none;background:white;padding:19px;border-radius:14px;border:1px solid #edf2fa;box-shadow:0 4px 15px rgba(44,91,150,.04);transition:.2s}
.menu-card:hover{transform:translateY(-3px);border-color:#ef8eb8}
.menu-card h3{font-size:14px;color:#245da9;margin-bottom:6px}
.menu-card p{font-size:11px;color:#8492a6;line-height:1.6}
@media(max-width:1050px){.stats{grid-template-columns:repeat(2,1fr)}.menu-grid{grid-template-columns:repeat(2,1fr)}}
@media(max-width:700px){.sidebar{position:relative;width:100%;height:auto}.main{margin-left:0;padding:20px}.stats,.menu-grid{grid-template-columns:1fr 1fr}.topbar h1{font-size:20px}}
@media(max-width:420px){.stats,.menu-grid{grid-template-columns:1fr}}
</style>
</head>

<body>

<aside class="sidebar">
    <div class="brand">SaVi <span>Ride</span></div>
    <p>Administrator Panel</p>

    <div class="menu-title">Utama</div>
    <a href="dashboard.php" class="active">Dashboard</a>

    <div class="menu-title">Manajemen</div>
    <a href="sepeda.php">Kelola Sepeda</a>
    <a href="kategori_sepeda.php">Kategori Sepeda</a>
    <a href="tarif.php">Tarif Sewa</a>
    <a href="aksesoris.php">Aksesoris</a>
    <a href="karyawan.php">Data Karyawan</a>
    <a href="penyewa.php">Data Penyewa</a>

    <div class="menu-title">Operasional</div>
    <a href="pembayaran.php">Pembayaran</a>
    <a href="denda.php">Denda</a>
    <a href="jam_operasional.php">Jam Operasional</a>
    <a href="hari_libur.php">Hari Libur</a>
    <a href="syarat_ketentuan.php">Syarat dan Ketentuan</a>

    <div class="menu-title">Laporan</div>
    <a href="laporan.php">Laporan Transaksi</a>
    <a href="riwayat_deposit.php">Riwayat Deposit</a>
    <a href="aktivitas.php">Riwayat Aktivitas</a>

    <a href="../actions/logout.php" class="logout">Logout</a>
</aside>

<main class="main">
    <div class="topbar">
        <div>
            <h1>Dashboard Admin</h1>
            <p>Ringkasan pengelolaan SaVi Ride</p>
        </div>
    </div>

    <section class="welcome">
        <h2>Selamat datang, <?= $nama_admin ?>!</h2>
        <p>Kelola operasional dan pantau aktivitas penyewaan sepeda SaVi Ride.</p>
    </section>

    <section class="stats">
        <div class="stat">
            <p>Total Sepeda</p>
            <h3><?= $total_sepeda ?></h3>
        </div>
        <div class="stat">
            <p>Total Penyewa</p>
            <h3><?= $total_penyewa ?></h3>
        </div>
        <div class="stat">
            <p>Total Booking</p>
            <h3><?= $total_booking ?></h3>
        </div>
        <div class="stat">
            <p>Pembayaran Menunggu</p>
            <h3><?= $total_pembayaran ?></h3>
        </div>
    </section>

    <h2 class="section-title">Menu Pengelolaan</h2>

    <section class="menu-grid">
        <a class="menu-card" href="sepeda.php"><h3>Kelola Sepeda</h3><p>Tambah, edit, dan kelola data sepeda.</p></a>
        <a class="menu-card" href="kategori_sepeda.php"><h3>Kategori Sepeda</h3><p>Atur kategori sepeda rental.</p></a>
        <a class="menu-card" href="tarif.php"><h3>Tarif Sewa</h3><p>Kelola harga sewa dan deposit.</p></a>
        <a class="menu-card" href="aksesoris.php"><h3>Aksesoris</h3><p>Kelola perlengkapan penyewaan.</p></a>
        <a class="menu-card" href="karyawan.php"><h3>Data Karyawan</h3><p>Kelola akun karyawan.</p></a>
        <a class="menu-card" href="penyewa.php"><h3>Data Penyewa</h3><p>Lihat dan kelola data penyewa.</p></a>
        <a class="menu-card" href="pembayaran.php"><h3>Pembayaran</h3><p>Pantau dan verifikasi pembayaran.</p></a>
        <a class="menu-card" href="denda.php"><h3>Denda</h3><p>Kelola denda penyewaan.</p></a>
        <a class="menu-card" href="laporan.php"><h3>Laporan Transaksi</h3><p>Lihat laporan keuangan dan transaksi.</p></a>
        <a class="menu-card" href="riwayat_deposit.php"><h3>Riwayat Deposit</h3><p>Pantau pengembalian deposit.</p></a>
        <a class="menu-card" href="aktivitas.php"><h3>Riwayat Aktivitas</h3><p>Pantau aktivitas pengguna sistem.</p></a>
        <a class="menu-card" href="jam_operasional.php"><h3>Jam Operasional</h3><p>Atur jadwal operasional rental.</p></a>
        <a class="menu-card" href="hari_libur.php"><h3>Hari Libur</h3><p>Atur tanggal rental tutup.</p></a>
        <a class="menu-card" href="syarat_ketentuan.php"><h3>Syarat dan Ketentuan</h3><p>Kelola ketentuan penyewaan.</p></a>
    </section>
</main>

</body>
</html>
