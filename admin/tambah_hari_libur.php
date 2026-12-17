
<?php
require_once "../includes/auth.php";

wajibRole("admin");

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Hari Libur - SaVi Ride</title>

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
            max-width: 700px;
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
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #dce4ef;
            border-radius: 9px;
            font-family: inherit;
            font-size: 13px;
            color: #354965;
            outline: none;
            background: #fff;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.1);
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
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
        <h1>Tambah Hari Libur</h1>
        <p>Halo, <?= htmlspecialchars($namaAdmin); ?>. Tambahkan tanggal ketika layanan SaVi Ride tidak beroperasi.</p>
    </div>

    <section class="form-card">
        <h2>Formulir Hari Libur</h2>
        <p class="form-description">
            Lengkapi informasi tanggal dan alasan penutupan layanan.
        </p>

        <form action="../actions/tambah_hari_libur.php" method="POST">

            <div class="form-group">
                <label for="tanggal">Tanggal Libur</label>
                <input
                    type="date"
                    id="tanggal"
                    name="tanggal"
                    required
                >
                <small>Pilih tanggal ketika layanan SaVi Ride tidak beroperasi.</small>
            </div>

            <div class="form-group">
                <label for="alasan">Alasan Libur</label>
                <textarea
                    id="alasan"
                    name="alasan"
                    placeholder="Contoh: Libur hari raya atau pemeliharaan sepeda."
                    required
                ></textarea>
                <small>Masukkan alasan penetapan hari libur.</small>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Hari Libur
                </button>

                <a href="hari_libur.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

        <div class="info-box">
            Pastikan tanggal dan alasan sudah benar sebelum menyimpan data hari libur.
        </div>
    </section>

</main>

</body>
</html>
