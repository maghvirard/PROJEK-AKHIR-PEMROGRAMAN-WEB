<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("admin");

$tokenCSRF = buatTokenCSRF();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Karyawan | SaVi Ride</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        *{box-sizing:border-box;margin:0;padding:0}
        body{font-family:Poppins,sans-serif;background:linear-gradient(135deg,#dceeff,#eaf1ff 45%,#fff0f6);min-height:100vh;color:#356da9}
        .main{margin-left:255px;padding:35px;min-height:100vh}
        .card{max-width:780px;margin:20px auto;background:#fff;padding:32px;border-radius:20px;box-shadow:0 8px 25px rgba(93,130,170,.12)}
        h1{font-size:24px;margin-bottom:8px}
        h2{font-size:16px;margin-top:25px;padding-bottom:10px;border-bottom:1px solid #e8eef7}
        .desc{font-size:13px;color:#7890aa;margin-bottom:20px}
        label{display:block;font-size:13px;font-weight:700;margin:17px 0 8px}
        input,textarea{width:100%;padding:12px 14px;border:1px solid #d8e5f3;border-radius:10px;font:13px Poppins,sans-serif;color:#52779e;background:#fff}
        textarea{min-height:100px;resize:vertical}
        input:focus,textarea:focus{outline:none;border-color:#8bb5e8;box-shadow:0 0 0 3px rgba(57,121,207,.08)}
        .hint{font-size:11px;color:#879bb1;margin-top:6px}
        .actions{display:flex;gap:10px;margin-top:28px;flex-wrap:wrap}
        button,.back{border:0;border-radius:10px;padding:11px 18px;font:600 13px Poppins,sans-serif;text-decoration:none;cursor:pointer}
        button{background:#3979cf;color:white}
        button:hover{background:#245da9}
        .back{background:#fff0f5;color:#df7897}
        .required{color:#df6d9f}
        @media(max-width:750px){.main{margin-left:0;padding:20px}.card{padding:22px}}
    </style>
</head>
<body>
<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">
    <section class="card">
        <h1>Tambah Karyawan</h1>
        <p class="desc">Buat akun login dan lengkapi informasi pekerjaan karyawan SaVi Ride.</p>

        <form action="../actions/tambah_karyawan.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($tokenCSRF); ?>">

            <h2>Informasi Akun</h2>

            <label for="nama">Nama Lengkap <span class="required">*</span></label>
            <input type="text" name="nama" id="nama" maxlength="100" required>

            <label for="email">Email <span class="required">*</span></label>
            <input type="email" name="email" id="email" maxlength="100" required>

            <label for="no_hp">Nomor HP <span class="required">*</span></label>
            <input type="tel" name="no_hp" id="no_hp" maxlength="20" required>

            <label for="password">Password <span class="required">*</span></label>
            <input type="password" name="password" id="password" minlength="8" required>
            <p class="hint">Password minimal 8 karakter.</p>

            <label for="konfirmasi_password">Konfirmasi Password <span class="required">*</span></label>
            <input type="password" name="konfirmasi_password" id="konfirmasi_password" minlength="8" required>

            <h2>Informasi Pekerjaan</h2>

            <label for="jabatan">Jabatan <span class="required">*</span></label>
            <input type="text" name="jabatan" id="jabatan" maxlength="100" placeholder="Contoh: Petugas Operasional" required>

            <label for="alamat">Alamat <span class="required">*</span></label>
            <textarea name="alamat" id="alamat" required></textarea>

            <label for="tanggal_mulai_kerja">Tanggal Mulai Kerja <span class="required">*</span></label>
            <input type="date" name="tanggal_mulai_kerja" id="tanggal_mulai_kerja" required>

            <div class="actions">
                <button type="submit">Simpan Karyawan</button>
                <a href="karyawan.php" class="back">Kembali</a>
            </div>
        </form>
    </section>
</main>
</body>
</html>
