
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Syarat dan Ketentuan - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f7fc;
            color: #26354d;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            font-size: 25px;
            color: #245da9;
            margin-bottom: 5px;
        }

        .page-header p {
            font-size: 13px;
            color: #7b8798;
        }

        .form-card {
            background: white;
            max-width: 800px;
            padding: 28px;
            border-radius: 13px;
            box-shadow: 0 3px 15px rgba(38, 65, 105, 0.05);
        }

        .form-card h2 {
            font-size: 18px;
            color: #30435f;
            margin-bottom: 6px;
        }

        .form-description {
            font-size: 12px;
            color: #8995a5;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 21px;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 600;
            color: #40516b;
            margin-bottom: 9px;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce4ef;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            color: #354965;
            outline: none;
            background: white;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.1);
        }

        .form-group textarea {
            min-height: 250px;
            resize: vertical;
            line-height: 1.8;
        }

        .form-group small {
            display: block;
            color: #929eae;
            font-size: 11px;
            margin-top: 7px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 28px;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 19px;
            border: none;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary {
            background: #3979cf;
            color: white;
        }

        .btn-primary:hover {
            background: #245da9;
        }

        .btn-secondary {
            background: #fff0f6;
            color: #df6d9f;
        }

        .btn-secondary:hover {
            background: #df6d9f;
            color: white;
        }

        .info-box {
            margin-top: 22px;
            padding: 14px 16px;
            background: #eaf3ff;
            border-left: 4px solid #3979cf;
            border-radius: 7px;
            color: #49688f;
            font-size: 12px;
            line-height: 1.7;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 600px) {
            .main-content {
                padding: 16px;
            }

            .page-header h1 {
                font-size: 21px;
            }

            .form-card {
                padding: 20px;
            }

            .form-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Tambah Syarat & Ketentuan</h1>
        <p>
            Halo, <?= htmlspecialchars($namaAdmin); ?>.
            Tambahkan ketentuan baru untuk layanan rental SaVi Ride.
        </p>
    </div>

    <section class="form-card">

        <h2>Formulir Ketentuan Baru</h2>
        <p class="form-description">
            Lengkapi versi, isi, dan status ketentuan sebelum menyimpan.
        </p>

        <form action="../actions/tambah_syarat_ketentuan.php" method="POST">

            <div class="form-group">
                <label for="versi">Versi Ketentuan</label>
                <input
                    type="text"
                    id="versi"
                    name="versi"
                    placeholder="Contoh: 1.0"
                    required
                >
                <small>Masukkan nomor versi ketentuan yang akan dibuat.</small>
            </div>

            <div class="form-group">
                <label for="isi_ketentuan">Isi Ketentuan</label>
                <textarea
                    id="isi_ketentuan"
                    name="isi_ketentuan"
                    placeholder="Masukkan syarat dan ketentuan rental SaVi Ride..."
                    required
                ></textarea>
                <small>Tuliskan ketentuan penggunaan layanan rental secara jelas.</small>
            </div>

            <div class="form-group">
                <label for="status">Status Ketentuan</label>
                <select id="status" name="status" required>
                    <option value="aktif">Aktif</option>
                    <option value="nonaktif">Nonaktif</option>
                </select>
                <small>Pilih status ketentuan yang akan disimpan.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Ketentuan
                </button>

                <a href="syarat_ketentuan.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

        <div class="info-box">
            Periksa kembali isi ketentuan dan versi sebelum menyimpan data.
        </div>

    </section>

</main>

</body>
</html>