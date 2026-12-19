
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

$id_sepeda = (int) ($_GET["id"] ?? 0);

if ($id_sepeda <= 0) {
    die("ID sepeda tidak valid.");
}

// Ambil data sepeda
$query = "
    SELECT
        id_sepeda,
        id_kategori,
        kode_sepeda,
        nama_sepeda,
        merek,
        kondisi,
        status,
        foto,
        deskripsi
    FROM bikes
    WHERE id_sepeda = ?
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $id_sepeda);
mysqli_stmt_execute($stmt);

$result = mysqli_stmt_get_result($stmt);
$sepeda = mysqli_fetch_assoc($result);

mysqli_stmt_close($stmt);

if (!$sepeda) {
    die("Data sepeda tidak ditemukan.");
}

// Ambil kategori
$queryKategori = "
    SELECT id_kategori, nama_kategori
    FROM bike_categories
    ORDER BY nama_kategori ASC
";

$resultKategori = mysqli_query($conn, $queryKategori);

if (!$resultKategori) {
    die("Gagal mengambil data kategori.");
}

// Periksa foto lama (Cloudinary atau lokal)
$fotoSepeda = trim($sepeda["foto"] ?? "");
$fotoEksternal = (bool) preg_match('#^https?://#i', $fotoSepeda);

$lokasiFoto = __DIR__ . "/../" . ltrim($fotoSepeda, "/\\");

$fotoAda = (
    $fotoSepeda !== "" &&
    (
        $fotoEksternal ||
        is_file($lokasiFoto)
    )
);

$fotoUrl = $fotoEksternal
    ? $fotoSepeda
    : "../" . ltrim($fotoSepeda, "/\\");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Edit Sepeda - SaVi Ride</title>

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
            background: linear-gradient(135deg, #eaf3ff, #fff0f6);
            color: #29415f;
            min-height: 100vh;
        }

        .main-content {
            margin-left: 255px;
            padding: 35px;
            min-height: 100vh;
        }

        .page-header {
            margin-bottom: 25px;
        }

        .page-header h1 {
            color: #245da9;
            font-size: 26px;
            font-weight: 700;
            margin-bottom: 7px;
        }

        .page-header p {
            color: #718096;
            font-size: 13px;
        }

        .form-card {
            background: #ffffff;
            max-width: 900px;
            padding: 30px;
            border-radius: 18px;
            box-shadow: 0 8px 25px rgba(53, 109, 169, 0.10);
        }

        .form-title {
            color: #245da9;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 1px solid #e8eef8;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .form-group label {
            font-size: 13px;
            font-weight: 600;
            color: #405875;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d9e4f2;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: #344b68;
            background: #fbfdff;
            outline: none;
            transition: 0.2s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, 0.10);
        }

        .form-group textarea {
            resize: vertical;
            min-height: 110px;
        }

        .current-photo {
            margin-bottom: 12px;
        }

        .current-photo img,
        .photo-preview img {
            width: 180px;
            height: 125px;
            object-fit: cover;
            border-radius: 12px;
            border: 1px solid #e2eaf5;
            background: #f5f8fc;
        }

        .no-photo {
            width: 180px;
            height: 125px;
            border-radius: 12px;
            background: #f1f5fb;
            color: #8999ad;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            border: 1px dashed #cbd8e8;
        }

        .photo-note {
            font-size: 11px;
            color: #8996a8;
            margin-top: 5px;
        }

        .form-actions {
            display: flex;
            gap: 12px;
            margin-top: 30px;
            padding-top: 22px;
            border-top: 1px solid #e8eef8;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 11px 22px;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            font-weight: 600;
            text-decoration: none;
            border: none;
            cursor: pointer;
            transition: 0.2s;
        }

        .btn-primary {
            color: white;
            background: linear-gradient(135deg, #3979cf, #245da9);
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 14px rgba(36, 93, 169, 0.20);
        }

        .btn-secondary {
            color: #526780;
            background: #edf2f8;
        }

        .btn-secondary:hover {
            background: #e1e9f3;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 25px 18px;
            }
        }

        @media (max-width: 600px) {
            .form-card {
                padding: 20px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Edit Data Sepeda</h1>
        <p>Perbarui informasi dan foto sepeda SaVi Ride.</p>
    </div>

    <section class="form-card">

        <h2 class="form-title">
            Formulir Edit Sepeda
        </h2>

        <form
            action="../actions/update_sepeda.php"
            method="POST"
            enctype="multipart/form-data"
        >

            <input
                type="hidden"
                name="id_sepeda"
                value="<?= (int) $sepeda["id_sepeda"]; ?>"
            >

            <div class="form-grid">

                <div class="form-group">
                    <label for="kode_sepeda">Kode Sepeda</label>
                    <input
                        type="text"
                        id="kode_sepeda"
                        name="kode_sepeda"
                        value="<?= htmlspecialchars($sepeda["kode_sepeda"], ENT_QUOTES, "UTF-8"); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="nama_sepeda">Nama Sepeda</label>
                    <input
                        type="text"
                        id="nama_sepeda"
                        name="nama_sepeda"
                        value="<?= htmlspecialchars($sepeda["nama_sepeda"], ENT_QUOTES, "UTF-8"); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="merek">Merek</label>
                    <input
                        type="text"
                        id="merek"
                        name="merek"
                        value="<?= htmlspecialchars($sepeda["merek"] ?? "", ENT_QUOTES, "UTF-8"); ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>
                            <option
                                value="<?= (int) $kategori["id_kategori"]; ?>"
                                <?= (int) $kategori["id_kategori"] === (int) $sepeda["id_kategori"] ? "selected" : ""; ?>
                            >
                                <?= htmlspecialchars($kategori["nama_kategori"], ENT_QUOTES, "UTF-8"); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="kondisi">Kondisi Sepeda</label>
                    <select id="kondisi" name="kondisi" required>
                        <option value="baik" <?= $sepeda["kondisi"] === "baik" ? "selected" : ""; ?>>
                            Baik
                        </option>
                        <option value="perawatan" <?= $sepeda["kondisi"] === "perawatan" ? "selected" : ""; ?>>
                            Perawatan
                        </option>
                        <option value="rusak" <?= $sepeda["kondisi"] === "rusak" ? "selected" : ""; ?>>
                            Rusak
                        </option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status Sepeda</label>
                    <select id="status" name="status" required>
                        <option value="tersedia" <?= $sepeda["status"] === "tersedia" ? "selected" : ""; ?>>
                            Tersedia
                        </option>
                        <option value="nonaktif" <?= $sepeda["status"] === "nonaktif" ? "selected" : ""; ?>>
                            Nonaktif
                        </option>
                    </select>
                </div>

                <div class="form-group full">
                    <label>Foto Sepeda Saat Ini</label>

                    <div class="current-photo">
                        <?php if ($fotoAda): ?>
                            <img
                                src="<?= htmlspecialchars($fotoUrl, ENT_QUOTES, "UTF-8"); ?>"
                                alt="Foto <?= htmlspecialchars($sepeda["nama_sepeda"], ENT_QUOTES, "UTF-8"); ?>"
                            >
                        <?php else: ?>
                            <div class="no-photo">
                                Belum ada foto
                            </div>
                        <?php endif; ?>
                    </div>

                    <label for="foto">Ganti Foto Sepeda</label>
                    <input
                        type="file"
                        id="foto"
                        name="foto"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <p class="photo-note">
                        Kosongkan jika tidak ingin mengganti foto. Format JPG, PNG, atau WEBP, maksimal 5 MB.
                    </p>

                    <div class="photo-preview" id="photo-preview" style="display:none; margin-top:12px;">
                        <p class="photo-note">Pratinjau foto baru:</p>
                        <img id="preview-image" src="" alt="Pratinjau foto baru">
                    </div>
                </div>

                <div class="form-group full">
                    <label for="deskripsi">Deskripsi Sepeda</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        placeholder="Masukkan deskripsi sepeda..."
                    ><?= htmlspecialchars($sepeda["deskripsi"] ?? "", ENT_QUOTES, "UTF-8"); ?></textarea>
                </div>

            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">
                    Simpan Perubahan
                </button>

                <a href="sepeda.php" class="btn btn-secondary">
                    Kembali
                </a>
            </div>

        </form>

    </section>

</main>

<script>
const inputFoto = document.getElementById("foto");
const preview = document.getElementById("photo-preview");
const previewImage = document.getElementById("preview-image");

inputFoto.addEventListener("change", function () {
    const file = this.files[0];

    if (!file) {
        preview.style.display = "none";
        previewImage.src = "";
        return;
    }

    const formatDiizinkan = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!formatDiizinkan.includes(file.type)) {
        alert("Format foto harus JPG, PNG, atau WEBP.");
        this.value = "";
        preview.style.display = "none";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        alert("Ukuran foto maksimal 5 MB.");
        this.value = "";
        preview.style.display = "none";
        return;
    }

    previewImage.src = URL.createObjectURL(file);
    preview.style.display = "block";
});
</script>

</body>
</html>

<?php
mysqli_free_result($resultKategori);
?>

