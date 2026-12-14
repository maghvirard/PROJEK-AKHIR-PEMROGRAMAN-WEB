<?php
$halamanAktif = basename($_SERVER["PHP_SELF"]);

$kelompokMenu = [
    "master" => [
        "sepeda.php",
        "kategori.php",
        "aksesoris.php",
        "tarif.php"
    ],
    "operasional" => [
        "jam_operasional.php",
        "hari_libur.php",
        "syarat_ketentuan.php"
    ],
    "pengguna" => [
        "penyewa.php",
        "karyawan.php"
    ],
    "transaksi" => [
        "pembayaran.php",
        "denda.php",
        "riwayat_deposit.php"
    ],
    "laporan" => [
        "laporan.php",
        "aktivitas.php"
    ]
];

function menuAktif($halaman, $daftar)
{
    return in_array($halaman, $daftar, true) ? "active" : "";
}
?>

<style>
.sidebar {
    width: 255px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: linear-gradient(180deg, #245da9 0%, #3979cf 100%);
    padding: 28px 18px;
    overflow-y: auto;
    overflow-x: hidden;
    z-index: 100;
    box-shadow: 5px 0 20px rgba(36, 93, 169, .10);
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.35) transparent;
}

.sidebar::-webkit-scrollbar {
    width: 5px;
}

.sidebar::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,.35);
    border-radius: 10px;
}

.brand {
    font-size: 27px;
    font-weight: 800;
    text-align: center;
    color: #ffffff;
    margin-bottom: 5px;
    letter-spacing: -.7px;
}

.brand span {
    color: #ef8eb8;
}

.sidebar-subtitle {
    text-align: center;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 2px;
    color: rgba(255,255,255,.72);
    margin-bottom: 30px;
}

.menu-section {
    font-size: 10px;
    font-weight: 800;
    color: rgba(255,255,255,.65);
    letter-spacing: 1.5px;
    margin: 23px 12px 10px;
}

.menu-link {
    display: block;
    padding: 12px 14px;
    border-radius: 12px;
    margin-bottom: 6px;
    font-size: 12px;
    font-weight: 700;
    color: rgba(255,255,255,.90);
    text-decoration: none;
    transition: .2s ease;
}

.menu-link:hover {
    background: rgba(255,255,255,.13);
    color: #ffffff;
    transform: translateX(2px);
}

.menu-link.active {
    background: rgba(255,255,255,.22);
    color: #ffffff;
    box-shadow: inset 0 0 0 1px rgba(255,255,255,.10);
}

.menu-link.logout {
    color: #ffd1e3;
}

.menu-link.logout:hover {
    background: rgba(239,142,184,.20);
    color: #ffffff;
}

.menu-group {
    margin-bottom: 7px;
}

.menu-heading {
    list-style: none;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 13px 13px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 700;
    color: rgba(255,255,255,.90);
    transition: .2s ease;
}

.menu-heading::-webkit-details-marker {
    display: none;
}

.menu-heading::after {
    content: "›";
    font-size: 21px;
    line-height: 1;
    color: #ef8eb8;
    transition: transform .2s ease;
}

.menu-group[open] .menu-heading::after {
    transform: rotate(90deg);
}

.menu-heading:hover,
.menu-group[open] .menu-heading {
    background: rgba(255,255,255,.13);
    color: #ffffff;
}

.menu-sub {
    padding: 6px 0 5px 12px;
    margin: 4px 0 5px 10px;
    border-left: 2px solid rgba(255,255,255,.30);
}

.menu-sub .menu-link {
    padding: 10px 12px;
    font-size: 11px;
    font-weight: 600;
    color: rgba(255,255,255,.82);
}

.menu-sub .menu-link:hover {
    color: #ffffff;
    background: rgba(255,255,255,.13);
}

.menu-sub .menu-link.active {
    color: #ffffff;
    background: rgba(255,255,255,.22);
    font-weight: 700;
}

.menu-group[open] .menu-sub {
    animation: menuMuncul .2s ease;
}

@keyframes menuMuncul {
    from {
        opacity: 0;
        transform: translateY(-4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@media (max-width: 750px) {
    .sidebar {
        width: 100%;
        height: auto;
        min-height: auto;
        position: relative;
        padding: 20px 17px;
    }

    .sidebar-subtitle {
        margin-bottom: 20px;
    }
}
</style>

<aside class="sidebar">

    <div class="brand">SaVi<span>Ride</span></div>
    <div class="sidebar-subtitle">ADMINISTRATOR PANEL</div>

    <div class="menu-section">NAVIGASI UTAMA</div>

    <a href="index.php"
       class="menu-link <?= $halamanAktif === 'index.php' ? 'active' : ''; ?>">
        Dashboard
    </a>

    <div class="menu-section">PENGELOLAAN SISTEM</div>

    <details class="menu-group"
        <?= in_array($halamanAktif, $kelompokMenu["master"], true) ? "open" : ""; ?>>
        <summary class="menu-heading">Master Data</summary>
        <div class="menu-sub">
            <a href="sepeda.php" class="menu-link <?= $halamanAktif === "sepeda.php" ? "active" : ""; ?>">Data Sepeda</a>
            <a href="kategori.php" class="menu-link <?= $halamanAktif === "kategori.php" ? "active" : ""; ?>">Kategori Sepeda</a>
            <a href="aksesoris.php" class="menu-link <?= $halamanAktif === "aksesoris.php" ? "active" : ""; ?>">Aksesoris</a>
            <a href="tarif.php" class="menu-link <?= $halamanAktif === "tarif.php" ? "active" : ""; ?>">Tarif Sewa</a>
        </div>
    </details>

    <details class="menu-group"
        <?= in_array($halamanAktif, $kelompokMenu["operasional"], true) ? "open" : ""; ?>>
        <summary class="menu-heading">Operasional</summary>
        <div class="menu-sub">
            <a href="jam_operasional.php" class="menu-link <?= $halamanAktif === "jam_operasional.php" ? "active" : ""; ?>">Jam Operasional</a>
            <a href="hari_libur.php" class="menu-link <?= $halamanAktif === "hari_libur.php" ? "active" : ""; ?>">Hari Libur</a>
            <a href="syarat_ketentuan.php" class="menu-link <?= $halamanAktif === "syarat_ketentuan.php" ? "active" : ""; ?>">Syarat & Ketentuan</a>
        </div>
    </details>

    <details class="menu-group"
        <?= in_array($halamanAktif, $kelompokMenu["pengguna"], true) ? "open" : ""; ?>>
        <summary class="menu-heading">Manajemen Pengguna</summary>
        <div class="menu-sub">
            <a href="penyewa.php" class="menu-link <?= $halamanAktif === "penyewa.php" ? "active" : ""; ?>">Data Penyewa</a>
            <a href="karyawan.php" class="menu-link <?= $halamanAktif === "karyawan.php" ? "active" : ""; ?>">Data Karyawan</a>
        </div>
    </details>

    <details class="menu-group"
        <?= in_array($halamanAktif, $kelompokMenu["transaksi"], true) ? "open" : ""; ?>>
        <summary class="menu-heading">Transaksi & Keuangan</summary>
        <div class="menu-sub">
            <a href="pembayaran.php" class="menu-link <?= $halamanAktif === "pembayaran.php" ? "active" : ""; ?>">Pembayaran</a>
            <a href="denda.php" class="menu-link <?= $halamanAktif === "denda.php" ? "active" : ""; ?>">Denda</a>
            <a href="riwayat_deposit.php" class="menu-link <?= $halamanAktif === "riwayat_deposit.php" ? "active" : ""; ?>">Riwayat Deposit</a>
        </div>
    </details>

    <details class="menu-group"
        <?= in_array($halamanAktif, $kelompokMenu["laporan"], true) ? "open" : ""; ?>>
        <summary class="menu-heading">Laporan & Aktivitas</summary>
        <div class="menu-sub">
            <a href="laporan.php" class="menu-link <?= $halamanAktif === "laporan.php" ? "active" : ""; ?>">Laporan</a>
            <a href="aktivitas.php" class="menu-link <?= $halamanAktif === "aktivitas.php" ? "active" : ""; ?>">Log Aktivitas</a>
        </div>
    </details>

    <div class="menu-section">KONFIGURASI</div>
    <a href="pengaturan.php" class="menu-link <?= $halamanAktif === "pengaturan.php" ? "active" : ""; ?>">Pengaturan Website</a>

    <div class="menu-section">AKUN</div>
    <a href="../logout.php" class="menu-link logout">Keluar</a>

</aside>
