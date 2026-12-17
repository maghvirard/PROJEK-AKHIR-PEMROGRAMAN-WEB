<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

$nama = $_SESSION["nama"] ?? "Karyawan";

$query_serah = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM bookings
    WHERE status = 'dikonfirmasi'
");

$total_serah = $query_serah
    ? (int)(mysqli_fetch_assoc($query_serah)["total"] ?? 0)
    : 0;

$query_sewa = mysqli_query($conn, "
    SELECT COUNT(*) AS total
    FROM booking_items bi
    INNER JOIN bookings b ON bi.id_booking = b.id_booking
    WHERE b.status = 'berlangsung'
");

$total_sewa = $query_sewa
    ? (int)(mysqli_fetch_assoc($query_sewa)["total"] ?? 0)
    : 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Karyawan | SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root {
            --blue: #3979cf;
            --blue-dark: #245da9;
            --blue-light: #eaf3ff;
            --pink: #ef8eb8;
            --pink-dark: #df6d9f;
            --pink-light: #fff0f6;
            --text: #26364b;
            --muted: #8491a3;
            --border: #e9edf4;
            --background: #f5f8fd;
            --shadow: 0 8px 28px rgba(37,79,130,.07);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: var(--background);
            color: var(--text);
            min-height: 100vh;
        }

        a {
            text-decoration: none;
            color: inherit;
        }

        .main {
            margin-left: 255px;
            padding: 32px 38px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 32px;
        }

        .page-label {
            font-size: 11px;
            font-weight: 600;
            color: var(--muted);
            margin-bottom: 5px;
        }

        .page-title {
            font-size: 25px;
            font-weight: 800;
            color: var(--blue-dark);
        }

        .user-box {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 9px 15px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 14px;
            box-shadow: var(--shadow);
        }

        .user-avatar {
            width: 39px;
            height: 39px;
            display: grid;
            place-items: center;
            border-radius: 12px;
            background: var(--pink-light);
            color: var(--pink-dark);
            font-weight: 800;
        }

        .user-name {
            font-size: 12px;
            font-weight: 800;
        }

        .user-role {
            font-size: 10px;
            font-weight: 600;
            color: var(--muted);
        }

        .welcome {
            position: relative;
            overflow: hidden;
            padding: 30px 34px;
            margin-bottom: 28px;
            border-radius: 20px;
            color: white;
            background: linear-gradient(110deg, #245da9 0%, #3979cf 70%, #659de0 100%);
            box-shadow: 0 12px 28px rgba(36,93,169,.17);
        }

        .welcome::after {
            content: "";
            position: absolute;
            width: 220px;
            height: 220px;
            right: -55px;
            top: -100px;
            border-radius: 50%;
            border: 35px solid rgba(255,255,255,.10);
        }

        .welcome::before {
            content: "";
            position: absolute;
            width: 115px;
            height: 115px;
            right: 100px;
            bottom: -75px;
            border-radius: 50%;
            background: rgba(239,142,184,.45);
        }

        .welcome-label {
            font-size: 11px;
            font-weight: 700;
            color: rgba(255,255,255,.82);
            margin-bottom: 7px;
            letter-spacing: 1px;
        }

        .welcome h2 {
            position: relative;
            z-index: 1;
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .welcome p {
            position: relative;
            z-index: 1;
            max-width: 540px;
            font-size: 12px;
            font-weight: 500;
            line-height: 1.8;
            color: rgba(255,255,255,.9);
        }

        .section-heading {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 17px;
        }

        .section-heading h3 {
            font-size: 16px;
            font-weight: 800;
        }

        .section-heading p {
            font-size: 11px;
            font-weight: 500;
            color: var(--muted);
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0,1fr));
            gap: 20px;
            margin-bottom: 32px;
        }

        .stat-card {
            display: flex;
            align-items: center;
            gap: 18px;
            padding: 23px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 17px;
            box-shadow: var(--shadow);
        }

        .stat-icon {
            flex-shrink: 0;
            width: 57px;
            height: 57px;
            display: grid;
            place-items: center;
            border-radius: 16px;
            font-size: 22px;
            font-weight: 800;
        }

        .stat-icon.blue {
            background: var(--blue-light);
            color: var(--blue);
        }

        .stat-icon.pink {
            background: var(--pink-light);
            color: var(--pink-dark);
        }

        .stat-label {
            font-size: 11px;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 4px;
        }

        .stat-number {
            font-size: 27px;
            line-height: 1.3;
            font-weight: 800;
            color: var(--text);
        }

        .menu-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0,1fr));
            gap: 17px;
        }

        .menu-card {
            display: block;
            padding: 22px 20px;
            background: white;
            border: 1px solid var(--border);
            border-radius: 16px;
            box-shadow: var(--shadow);
            transition: .2s;
        }

        .menu-card:hover {
            transform: translateY(-4px);
            border-color: #c8dcf7;
            box-shadow: 0 12px 28px rgba(37,79,130,.12);
        }

        .menu-card-icon {
            width: 45px;
            height: 45px;
            display: grid;
            place-items: center;
            border-radius: 13px;
            margin-bottom: 16px;
            background: var(--blue-light);
            color: var(--blue);
            font-size: 20px;
            font-weight: 800;
        }

        .menu-card:nth-child(2) .menu-card-icon {
            background: var(--pink-light);
            color: var(--pink-dark);
        }

        .menu-card:nth-child(3) .menu-card-icon {
            background: #edf7f3;
            color: #319875;
        }

        .menu-card h4 {
            font-size: 13px;
            font-weight: 800;
            margin-bottom: 7px;
        }

        .menu-card p {
            font-size: 10px;
            font-weight: 500;
            line-height: 1.8;
            color: var(--muted);
        }

        .menu-arrow {
            display: block;
            margin-top: 15px;
            font-size: 11px;
            font-weight: 800;
            color: var(--blue);
        }

        .footer {
            margin-top: 38px;
            padding: 18px 0;
            border-top: 1px solid var(--border);
            color: var(--muted);
            font-size: 10px;
            font-weight: 500;
            text-align: center;
        }

        @media (max-width: 1050px) {
            .main {
                padding: 27px 25px;
            }

            .menu-grid {
                grid-template-columns: repeat(2,minmax(0,1fr));
            }
        }

        @media (max-width: 700px) {
            .main {
                margin-left: 0;
                padding: 22px 16px;
            }

            .topbar {
                align-items: flex-start;
                margin-bottom: 22px;
            }

            .page-title {
                font-size: 20px;
            }

            .user-box {
                padding: 7px;
            }

            .user-name {
                max-width: 95px;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }

            .welcome {
                padding: 24px 21px;
                border-radius: 16px;
            }

            .welcome h2 {
                font-size: 19px;
            }

            .stats-grid,
            .menu-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }

            .stat-card,
            .menu-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_karyawan.php"; ?>

<main class="main">

    <header class="topbar">
        <div>
            <div class="page-label">SaVi Ride / Panel Karyawan</div>
            <h1 class="page-title">Dashboard</h1>
        </div>

        <div class="user-box">
            <div class="user-avatar">
                <?= htmlspecialchars(mb_strtoupper(mb_substr($nama, 0, 1, "UTF-8"), "UTF-8"), ENT_QUOTES, "UTF-8"); ?>
            </div>
            <div>
                <div class="user-name">
                    <?= htmlspecialchars($nama, ENT_QUOTES, "UTF-8"); ?>
                </div>
                <div class="user-role">Karyawan SaVi Ride</div>
            </div>
        </div>
    </header>

    <section class="welcome">
        <div class="welcome-label">PANEL OPERASIONAL SAVI RIDE</div>
        <h2>Selamat datang, <?= htmlspecialchars($nama, ENT_QUOTES, "UTF-8"); ?>!</h2>
        <p>
            Kelola aktivitas penyewaan sepeda dengan mudah.
            Pantau booking, lakukan serah terima, dan proses pengembalian
            sepeda melalui panel karyawan SaVi Ride.
        </p>
    </section>

    <section>
        <div class="section-heading">
            <div>
                <h3>Ringkasan Aktivitas</h3>
                <p>Informasi aktivitas penyewaan saat ini</p>
            </div>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon blue">B</div>
                <div>
                    <div class="stat-label">Booking Siap Diserahkan</div>
                    <div class="stat-number">
                        <?= number_format($total_serah, 0, ",", "."); ?>
                    </div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-icon pink">S</div>
                <div>
                    <div class="stat-label">Sepeda Sedang Disewa</div>
                    <div class="stat-number">
                        <?= number_format($total_sewa, 0, ",", "."); ?>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section>
        <div class="section-heading">
            <div>
                <h3>Akses Menu Karyawan</h3>
                <p>Pilih menu untuk menjalankan aktivitas operasional</p>
            </div>
        </div>

        <div class="menu-grid">
            <a href="scan_booking.php" class="menu-card">
                <div class="menu-card-icon">1</div>
                <h4>Scan QR Booking</h4>
                <p>Pindai QR Code atau masukkan kode booking penyewa untuk memeriksa pesanan.</p>
                <span class="menu-arrow">Buka menu &rarr;</span>
            </a>

            <a href="serah_terima.php" class="menu-card">
                <div class="menu-card-icon">2</div>
                <h4>Serah Terima Sepeda</h4>
                <p>Periksa data booking dan lakukan proses penyerahan sepeda kepada penyewa.</p>
                <span class="menu-arrow">Buka menu &rarr;</span>
            </a>

            <a href="pengembalian.php" class="menu-card">
                <div class="menu-card-icon">3</div>
                <h4>Pengembalian Sepeda</h4>
                <p>Catat pengembalian, kondisi sepeda, keterlambatan, dan deposit.</p>
                <span class="menu-arrow">Buka menu &rarr;</span>
            </a>
        </div>
    </section>

    <footer class="footer">
        &copy; <?= date("Y"); ?> SaVi Ride - Padang Rental Bike.
        Semua hak dilindungi.
    </footer>

</main>

</body>
</html>
