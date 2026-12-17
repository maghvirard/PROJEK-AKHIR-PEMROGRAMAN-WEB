<?php
$halamanAktif = basename($_SERVER["PHP_SELF"]);

function menuKaryawanAktif($halaman, $daftar)
{
    return in_array($halaman, $daftar, true) ? "active" : "";
}

$menuOperasional = [
    "scan_booking.php",
    "serah_terima.php",
    "proses_serah_terima.php",
    "pengembalian.php",
    "proses_pengembalian.php"
];

$menuData = [
    "penyewaan.php",
    "pelanggan.php",
    "sepeda.php"
];
?>

<style>
.sidebar-karyawan {
    width: 255px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    z-index: 100;
    overflow-y: auto;
    padding: 28px 18px;
    background: linear-gradient(180deg, #245da9 0%, #3979cf 100%);
    color: #ffffff;
    font-family: 'Poppins', sans-serif;
    scrollbar-width: thin;
    scrollbar-color: rgba(255,255,255,.35) transparent;
}

.sidebar-karyawan::-webkit-scrollbar {
    width: 6px;
}

.sidebar-karyawan::-webkit-scrollbar-thumb {
    background: rgba(255,255,255,.35);
    border-radius: 10px;
}

.sidebar-karyawan .brand {
    text-align: center;
    margin-bottom: 5px;
    font-size: 30px;
    line-height: 1.3;
    font-weight: 800;
    letter-spacing: -1px;
    color: #ffffff;
}

.sidebar-karyawan .brand span {
    color: #ef8eb8;
}

.sidebar-karyawan .sidebar-subtitle {
    text-align: center;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2.5px;
    color: rgba(255,255,255,.75);
    margin-bottom: 35px;
}

.sidebar-karyawan .menu-section {
    margin: 24px 12px 12px;
    font-size: 10px;
    font-weight: 800;
    color: rgba(255,255,255,.65);
    letter-spacing: 1.8px;
}

.sidebar-karyawan .menu-link {
    display: block;
    padding: 12px 14px;
    margin-bottom: 5px;
    border-radius: 12px;
    color: rgba(255,255,255,.88);
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: .2s ease;
}

.sidebar-karyawan .menu-link:visited {
    color: rgba(255,255,255,.88);
    text-decoration: none;
}

.sidebar-karyawan .menu-link:hover,
.sidebar-karyawan .menu-link.active {
    background: rgba(255,255,255,.20);
    color: #ffffff;
    text-decoration: none;
}

.sidebar-karyawan .menu-group {
    margin-bottom: 7px;
}

.sidebar-karyawan .menu-heading {
    list-style: none;
    cursor: pointer;
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 12px 13px;
    border-radius: 12px;
    color: #ffffff;
    font-size: 12px;
    font-weight: 800;
    transition: .2s;
}

.sidebar-karyawan .menu-heading::-webkit-details-marker {
    display: none;
}

.sidebar-karyawan .menu-heading::after {
    content: "›";
    font-size: 23px;
    line-height: 1;
    color: #ef8eb8;
    transition: transform .2s;
}

.sidebar-karyawan .menu-group[open] .menu-heading::after {
    transform: rotate(90deg);
}

.sidebar-karyawan .menu-heading:hover,
.sidebar-karyawan .menu-group[open] .menu-heading {
    background: rgba(255,255,255,.13);
}

.sidebar-karyawan .menu-sub {
    padding: 5px 0 4px 12px;
    margin-left: 10px;
    border-left: 2px solid rgba(255,255,255,.25);
}

.sidebar-karyawan .menu-sub .menu-link {
    padding: 10px 12px;
    font-size: 11px;
}

.sidebar-karyawan .menu-link.logout {
    color: #ffd5e5;
}

.sidebar-karyawan .menu-link.logout:hover {
    background: rgba(255,255,255,.16);
    color: #ffffff;
}

@keyframes menuKaryawanMuncul {
    from {
        opacity: 0;
        transform: translateY(-4px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.sidebar-karyawan .menu-group[open] .menu-sub {
    animation: menuKaryawanMuncul .2s ease;
}

@media (max-width: 700px) {
    .sidebar-karyawan {
        width: 100%;
        height: auto;
        max-height: none;
        position: relative;
        padding: 22px 18px;
    }

    .sidebar-karyawan .sidebar-subtitle {
        margin-bottom: 20px;
    }

    .sidebar-karyawan .menu-section {
        margin-top: 17px;
    }
}
</style>

<aside class="sidebar-karyawan">

    <div class="brand">SaVi<span>Ride</span></div>
    <div class="sidebar-subtitle">KARYAWAN PANEL</div>

    <div class="menu-section">NAVIGASI UTAMA</div>

    <a href="dashboard.php"
       class="menu-link <?= $halamanAktif === 'dashboard.php' ? 'active' : ''; ?>">
        Dashboard
    </a>

    <div class="menu-section">OPERASIONAL PENYEWAAN</div>

    <details class="menu-group"
        <?= in_array($halamanAktif, $menuOperasional, true) ? "open" : ""; ?>>
        <summary class="menu-heading">Layanan Penyewaan</summary>

        <div class="menu-sub">
            <a href="scan_booking.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["scan_booking.php"]) ?>">
                Scan QR Booking
            </a>

            <a href="serah_terima.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["serah_terima.php", "proses_serah_terima.php"]) ?>">
                Serah Terima Sepeda
            </a>

            <a href="pengembalian.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["pengembalian.php", "proses_pengembalian.php"]) ?>">
                Pengembalian Sepeda
            </a>
        </div>
    </details>

    <div class="menu-section">DATA SISTEM</div>

    <details class="menu-group"
        <?= in_array($halamanAktif, $menuData, true) ? "open" : ""; ?>>
        <summary class="menu-heading">Data Operasional</summary>

        <div class="menu-sub">
            <a href="penyewaan.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["penyewaan.php"]) ?>">
                Data Penyewaan
            </a>

            <a href="pelanggan.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["pelanggan.php"]) ?>">
                Data Pelanggan
            </a>

            <a href="sepeda.php"
               class="menu-link <?= menuKaryawanAktif($halamanAktif, ["sepeda.php"]) ?>">
                Data Sepeda
            </a>
        </div>
    </details>

    <div class="menu-section">AKUN</div>

    <a href="../actions/logout.php" class="menu-link logout">
        Keluar
    </a>

</aside>
