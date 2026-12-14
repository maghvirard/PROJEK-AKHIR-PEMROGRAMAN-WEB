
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

    <title>Tambah Aksesoris | SaVi Ride</title>

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            color: #356da9;
            background: linear-gradient(135deg, #dceeff, #eaf1ff 45%, #ffe4ed);
            background-attachment: fixed;
            min-height: 100vh;
        }

        a {
            text-decoration: none;
        }

        .main {
            margin-left: 255px;
            padding: 32px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
        }

        .topbar h1 {
            font-size: 25px;
            font-weight: 800;
        }

        .topbar p {
            font-size: 13px;
            color: #6686a9;
            margin-top: 5px;
        }

        .admin-profile {
            background: white;
            padding: 11px 18px;
            border-radius: 14px;
            font-size: 13px;
            font-weight: 700;
        }

        .welcome {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 25px 30px;
            border-radius: 20px;
            color: white;
            margin-bottom: 25px;
        }

        .welcome h2 {
            font-size: 21px;
            margin-bottom: 7px;
        }

        .welcome p {
            font-size: 13px;
            line-height: 1.8;
        }

        .form-container {
            max-width: 850px;
            background: rgba(255, 255, 255, .95);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 6px 20px rgba(93, 130, 170, .12);
        }

        .form-container h3 {
            font-size: 18px;
            margin-bottom: 23px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            margin-bottom: 8px;
            color: #52779e;
        }

        input,
        textarea {
            width: 100%;
            padding: 13px 15px;
            border: 1px solid #dce8f5;
            border-radius: 11px;
            font-family: inherit;
            font-size: 13px;
            color: #356da9;
            outline: none;
            background: #fbfdff;
        }

        input:focus,
        textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .1);
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 28px;
            flex-wrap: wrap;
        }

        .btn {
            border: none;
            padding: 12px 21px;
            border-radius: 10px;
            font-family: inherit;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            display: inline-block;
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
            background: #ffe0eb;
        }

        @media (max-width: 750px) {
            .main {
                margin-left: 0;
                padding: 20px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .form-row {
                grid-template-columns: 1fr;
                gap: 0;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <header class="topbar">
        <div>
            <h1>Tambah Aksesoris</h1>
            <p>Tambahkan inventaris aksesoris baru SaVi Ride.</p>
        </div>

        <div class="admin-profile">
            <?= htmlspecialchars($namaAdmin); ?>
        </div>
    </header>

    <section class="welcome">
        <h2>Formulir Aksesoris</h2>
        <p>
            Masukkan informasi aksesoris, harga sewa, deskripsi,
            dan jumlah stok yang tersedia.
        </p>
    </section>

    <section class="form-container">

        <h3>Informasi Aksesoris Baru</h3>

        <form action="../actions/tambah_aksesoris.php" method="POST">

            <div class="form-group">
                <label for="nama_aksesoris">Nama Aksesoris</label>
                <input
                    type="text"
                    id="nama_aksesoris"
                    name="nama_aksesoris"
                    maxlength="100"
                    placeholder="Contoh: Helm Sepeda"
                    required
                >
            </div>

            <div class="form-group">
                <label for="deskripsi">Deskripsi</label>
                <textarea
                    id="deskripsi"
                    name="deskripsi"
                    placeholder="Masukkan deskripsi aksesoris..."
                ></textarea>
            </div>

            <div class="form-row">

                <div class="form-group">
                    <label for="harga">Harga Sewa (Rp)</label>
                    <input
                        type="number"
                        id="harga"
                        name="harga"
                        min="0"
                        step="0.01"
                        placeholder="Contoh: 5000"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="stok">Jumlah Stok</label>
                    <input
                        type="number"
                        id="stok"
                        name="stok"
                        min="0"
                        step="1"
                        placeholder="Contoh: 10"
                        required
                    >
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Aksesoris
                </button>

                <a href="aksesoris.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

    </section>

</main>

</body>
</html>
