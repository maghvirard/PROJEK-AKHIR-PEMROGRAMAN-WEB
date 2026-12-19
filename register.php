<?php
// Form pendaftaran pelanggan SaVi Ride.
// Proses registrasi tetap ditangani oleh actions/register.php.
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Daftar akun SaVi Ride untuk melakukan pemesanan sepeda.">
    <title>Daftar Akun | SaVi Ride</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/register.css">
</head>
<body class="register-page">
    <header class="register-header">
        <a class="register-brand" href="index.html" aria-label="SaVi Ride">
            <span class="register-brand-blue">SaVi</span><span class="register-brand-pink">Ride</span>
        </a>
        <a class="register-home" href="index.html">Kembali ke Beranda</a>
    </header>

    <main class="register-main">
        <section class="register-card">
            <div class="register-heading">
                <p class="register-eyebrow">GABUNG BERSAMA SAVI RIDE</p>
                <h1>Buat Akun</h1>
                <p>Daftar terlebih dahulu untuk mulai memesan sepeda dan menikmati perjalanan di Kota Padang.</p>
            </div>

            <form action="actions/register.php" method="POST" class="register-form">
                <div class="register-field">
                    <label for="nama">Nama Lengkap</label>
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" autocomplete="name" required>
                </div>

                <div class="register-field">
                    <label for="email">Email</label>
                    <input type="email" id="email" name="email" placeholder="contoh@email.com" autocomplete="email" required>
                </div>

                <div class="register-field">
                    <label for="no_hp">Nomor HP</label>
                    <input type="tel" id="no_hp" name="no_hp" placeholder="Masukkan nomor HP aktif" autocomplete="tel" required>
                </div>

                <div class="register-field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" autocomplete="new-password" minlength="8" required>
                </div>

                <div class="register-field">
                    <label for="konfirmasi_password">Konfirmasi Password</label>
                    <input type="password" id="konfirmasi_password" name="konfirmasi_password" placeholder="Ulangi password" autocomplete="new-password" minlength="8" required>
                </div>

                <button type="submit" class="register-submit">Daftar Sekarang</button>
            </form>

            <p class="register-login">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </section>
    </main>

    <footer class="register-footer">
        &copy; 2026 SaVi Ride. All rights reserved.
    </footer>
</body>
</html>

