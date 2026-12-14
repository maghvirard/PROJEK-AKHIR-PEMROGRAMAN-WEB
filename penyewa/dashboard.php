
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");

$nama = $_SESSION["nama"] ?? "Penyewa";
$email = $_SESSION["email"] ?? "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Penyewa - SaVi Ride</title>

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
            min-height: 100vh;
            color: #34445a;
            background:
                radial-gradient(circle at 10% 10%, #dcecff, transparent 35%),
                radial-gradient(circle at 90% 15%, #ffe1ec, transparent 35%),
                linear-gradient(135deg, #f3f8ff, #fff5f8);
        }

        .navbar {
            background: white;
            padding: 17px 8%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 3px 18px rgba(50, 85, 130, .07);
        }

        .logo {
            color: #4384d1;
            font-size: 27px;
            font-weight: 800;
            text-decoration: none;
            letter-spacing: -1px;
        }

        .logo span {
            color: #e88eae;
        }

        .nav-links {
            display: flex;
            gap: 22px;
            align-items: center;
        }

        .nav-links a {
            text-decoration: none;
            color: #63748a;
            font-size: 13px;
            font-weight: 600;
        }

        .nav-links a:hover {
            color: #4384d1;
        }

        .logout {
            background: #fff0f5;
            color: #d76f98 !important;
            padding: 10px 17px;
            border-radius: 25px;
        }

        .container {
            width: min(1100px, 88%);
            margin: 55px auto;
        }

        .welcome {
            padding: 38px;
            border-radius: 24px;
            color: white;
            background: linear-gradient(110deg, #4384d1, #6b9fdb 65%, #e88eae);
            box-shadow: 0 15px 35px rgba(67, 132, 209, .18);
        }

        .welcome small {
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 2px;
            opacity: .9;
        }

        .welcome h1 {
            margin-top: 12px;
            font-size: clamp(25px, 4vw, 35px);
        }

        .welcome p {
            margin-top: 8px;
            font-size: 13px;
            opacity: .95;
        }

        .section-title {
            margin: 42px 0 20px;
        }

        .section-title h2 {
            color: #376fae;
            font-size: 22px;
        }

        .section-title p {
            margin-top: 5px;
            color: #8995a5;
            font-size: 13px;
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 22px;
        }

        .menu-card {
            padding: 27px;
            background: white;
            border: 1px solid #edf0f5;
            border-radius: 19px;
            text-decoration: none;
            color: inherit;
            box-shadow: 0 8px 25px rgba(60, 90, 130, .06);
            transition: .25s;
        }

        .menu-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 14px 30px rgba(60, 90, 130, .12);
        }

        .menu-icon {
            width: 52px;
            height: 52px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 15px;
            background: #edf5ff;
            color: #4384d1;
            font-size: 24px;
            margin-bottom: 19px;
        }

        .menu-card:nth-child(2) .menu-icon {
            background: #fff0f5;
            color: #df82a5;
        }

        .menu-card:nth-child(3) .menu-icon {
            background: #f1efff;
            color: #8b7bc9;
        }

        .menu-card h3 {
            color: #3c5e84;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .menu-card p {
            color: #8995a5;
            font-size: 12px;
            line-height: 1.8;
        }

        .account-card {
            margin-top: 28px;
            padding: 23px 27px;
            background: white;
            border: 1px solid #edf0f5;
            border-radius: 18px;
        }

        .account-card h3 {
            color: #376fae;
            font-size: 15px;
            margin-bottom: 13px;
        }

        .account-info {
            display: flex;
            flex-wrap: wrap;
            gap: 35px;
        }

        .account-info div {
            font-size: 12px;
            color: #8490a0;
        }

        .account-info strong {
            display: block;
            color: #405873;
            font-size: 13px;
            margin-top: 5px;
        }

        footer {
            padding: 20px;
            text-align: center;
            color: #8b98a8;
            font-size: 11px;
        }

        @media(max-width: 750px) {
            .navbar {
                padding: 15px 6%;
            }

            .nav-links {
                gap: 12px;
            }

            .nav-links a {
                font-size: 11px;
            }

            .menu-grid {
                grid-template-columns: 1fr;
            }

            .container {
                margin: 30px auto;
            }

            .welcome {
                padding: 27px;
            }
        }

        @media(max-width: 480px) {
            .navbar {
                align-items: flex-start;
                flex-direction: column;
                gap: 12px;
            }

            .nav-links {
                flex-wrap: wrap;
            }
        }
    </style>
</head>

<body>

<nav class="navbar">

    <a href="../index.html" class="logo">
        SaVi<span>Ride</span>
    </a>

    <div class="nav-links">
        <a href="../index.html">Beranda</a>
        <a href="daftar_sepeda.php">Sepeda</a>
        <a href="riwayat.php">Riwayat</a>
        <a href="../actions/logout.php" class="logout">Logout</a>
    </div>

</nav>

<main class="container">

    <section class="welcome">

        <small>DASHBOARD PENYEWA</small>

        <h1>
            Selamat Datang, <?php echo htmlspecialchars($nama); ?>!
        </h1>

        <p>
            Selamat datang di SaVi Ride. Siap menjelajahi Kota Padang
            dengan pengalaman bersepeda yang menyenangkan?
        </p>

    </section>

    <section class="section-title">

        <h2>Menu Penyewa</h2>

        <p>Pilih layanan yang ingin kamu gunakan.</p>

    </section>

        <section class="menu-grid">

        <a href="daftar_sepeda.php" class="menu-card">
            <div class="menu-icon">&#128690;</div>

            <h3>Katalog Sepeda</h3>

            <p>
                Lihat pilihan sepeda yang tersedia dan lakukan pemesanan
                sesuai kebutuhan perjalananmu.
            </p>

        </a>

        <a href="riwayat.php" class="menu-card">

            <div class="menu-icon">&#128203;</div>
            <h3>Riwayat Penyewaan</h3>

            <p>
                Lihat daftar pemesanan dan perkembangan status penyewaanmu.
            </p>

        </a>

        <a href="profil.php" class="menu-card">

            <div class="menu-icon">&#128100;</div>
            <h3>Profil Saya</h3>

            <p>
                Lihat informasi akun dan data pribadi yang terdaftar.
            </p>

        </a>

    </section>

    <section class="account-card">

        <h3>Informasi Akun</h3>

        <div class="account-info">

            <div>
                Nama Penyewa
                <strong><?php echo htmlspecialchars($nama); ?></strong>
            </div>

            <div>
                Email
                <strong><?php echo htmlspecialchars($email); ?></strong>
            </div>

            <div>
                Status Akun
                <strong>Aktif</strong>
            </div>

        </div>

    </section>

</main>

<footer>
    &copy; 2026 SaVi Ride &middot; Padang Bike Rental
</footer>

</body>
</html>




