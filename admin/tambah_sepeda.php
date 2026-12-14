<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("admin");

// Ambil kategori sepeda
$queryKategori = "
    SELECT id_kategori, nama_kategori
    FROM bike_categories
    ORDER BY nama_kategori ASC
";

$resultKategori = mysqli_query($conn, $queryKategori);

if (!$resultKategori) {
    die("Gagal mengambil data kategori: " . htmlspecialchars(mysqli_error($conn)));
}

$totalKategori = mysqli_num_rows($resultKategori);

if ($totalKategori === 0) {
    die("Kategori sepeda belum tersedia. Tambahkan kategori terlebih dahulu.");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Sepeda | SaVi Ride</title>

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
            background: linear-gradient(
                135deg,
                #dceeff 0%,
                #eaf1ff 38%,
                #f8e8f0 72%,
                #ffe4ed 100%
            );
            background-attachment: fixed;
            min-height: 100vh;
        }

        .main {
            margin-left: 255px;
            padding: 32px;
            min-height: 100vh;
        }

        .topbar {
            margin-bottom: 25px;
        }

        .topbar h1 {
            font-size: 25px;
            font-weight: 800;
            color: #356da9;
        }

        .topbar p {
            font-size: 13px;
            color: #6686a9;
            margin-top: 5px;
        }

        .form-container {
            max-width: 900px;
            background: rgba(255, 255, 255, .94);
            padding: 30px;
            border-radius: 20px;
            box-shadow: 0 8px 25px rgba(53, 109, 169, .10);
        }

        .form-header {
            margin-bottom: 25px;
            padding-bottom: 18px;
            border-bottom: 1px solid #e4edf8;
        }

        .form-header h2 {
            font-size: 19px;
            color: #356da9;
            font-weight: 700;
        }

        .form-header p {
            color: #8195aa;
            font-size: 12px;
            margin-top: 5px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-size: 13px;
            font-weight: 600;
            color: #426b94;
        }

        input, select, textarea {
            width: 100%;
            padding: 12px 14px;
            border: 1px solid #d8e5f3;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            color: #456b91;
            background: #fbfdff;
            outline: none;
        }

        input:focus, select:focus, textarea:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57, 121, 207, .10);
        }

        textarea {
            min-height: 110px;
            resize: vertical;
        }

        .upload-box {
            border: 2px dashed #b8d1ed;
            background: #f5f9ff;
            padding: 25px;
            border-radius: 14px;
            text-align: center;
        }

        .upload-box input {
            border: none;
            background: transparent;
            padding: 10px;
        }

        .upload-box p {
            font-size: 12px;
            color: #8195aa;
            margin-top: 8px;
        }

        .preview-container {
            display: none;
            margin-top: 18px;
            text-align: center;
        }

        .preview-container img {
            max-width: 260px;
            max-height: 190px;
            object-fit: cover;
            border-radius: 12px;
            border: 3px solid #dceeff;
        }

        .preview-container p {
            margin-top: 8px;
            font-size: 12px;
            color: #6686a9;
            overflow-wrap: anywhere;
        }

        .form-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 25px;
            padding-top: 20px;
            border-top: 1px solid #e4edf8;
        }

        .btn {
            padding: 11px 22px;
            border: none;
            border-radius: 10px;
            font-family: 'Poppins', sans-serif;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .btn-kembali {
            background: #edf3fa;
            color: #6686a9;
        }

        .btn-simpan {
            background: linear-gradient(135deg, #3979cf, #245da9);
            color: white;
        }

        .btn-simpan:hover {
            opacity: .9;
        }

        .pesan-error {
            display: none;
            color: #c0395a;
            background: #fff0f4;
            padding: 10px 13px;
            border-radius: 9px;
            font-size: 12px;
            margin-top: 12px;
        }

        @media (max-width: 850px) {
            .main {
                margin-left: 0;
                padding: 20px;
            }
        }

        @media (max-width: 600px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }

            .form-container {
                padding: 20px;
            }

            .form-actions {
                flex-direction: column;
            }

            .btn {
                text-align: center;
            }
        }
    </style>
</head>

<body>

<?php require_once "../includes/sidebar_admin.php"; ?>

<main class="main">

    <div class="topbar">
        <h1>Tambah Sepeda</h1>
        <p>Tambahkan data sepeda baru ke inventaris SaVi Ride.</p>
    </div>

    <section class="form-container">

        <div class="form-header">
            <h2>Formulir Data Sepeda</h2>
            <p>Lengkapi informasi sepeda yang akan ditambahkan.</p>
        </div>

        <form
            action="../actions/tambah_sepeda.php"
            method="POST"
            enctype="multipart/form-data"
            id="formTambahSepeda"
        >

            <div class="form-grid">

                <div class="form-group">
                    <label for="kode_sepeda">Kode Sepeda</label>
                    <input
                        type="text"
                        id="kode_sepeda"
                        name="kode_sepeda"
                        placeholder="Contoh: SG003"
                        maxlength="30"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="nama_sepeda">Nama Sepeda</label>
                    <input
                        type="text"
                        id="nama_sepeda"
                        name="nama_sepeda"
                        placeholder="Masukkan nama sepeda"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="merek">Merek Sepeda</label>
                    <input
                        type="text"
                        id="merek"
                        name="merek"
                        placeholder="Contoh: Polygon"
                        maxlength="100"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori Sepeda</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>

                        <?php while ($kategori = mysqli_fetch_assoc($resultKategori)): ?>
                            <option value="<?= (int) $kategori["id_kategori"]; ?>">
                                <?= htmlspecialchars($kategori["nama_kategori"], ENT_QUOTES, "UTF-8"); ?>
                            </option>
                        <?php endwhile; ?>

                    </select>
                </div>

                <div class="form-group">
                    <label for="kondisi">Kondisi Sepeda</label>
                    <select id="kondisi" name="kondisi" required>
                        <option value="baik">Baik</option>
                        <option value="perawatan">Perawatan</option>
                        <option value="rusak">Rusak</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="status">Status Sepeda</label>
                    <select id="status" name="status" required>
                        <option value="tersedia">Tersedia</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>

                <div class="form-group full">
                    <label for="deskripsi">Deskripsi Sepeda</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        placeholder="Masukkan deskripsi sepeda..."
                    ></textarea>
                </div>

                <div class="form-group full">
                    <label for="foto">Foto Sepeda (Opsional)</label>

                    <div class="upload-box">
                        <input
                            type="file"
                            id="foto"
                            name="foto"
                            accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        >

                        <p>Format JPG, JPEG, PNG, atau WEBP. Ukuran maksimal 5 MB.</p>

                        <div class="preview-container" id="previewContainer">
                            <img id="previewFoto" src="" alt="Pratinjau foto sepeda">
                            <p id="namaFile"></p>
                        </div>

                        <div class="pesan-error" id="pesanError"></div>
                    </div>
                </div>

            </div>

            <div class="form-actions">
                <a href="sepeda.php" class="btn btn-kembali">Kembali</a>
                <button type="submit" class="btn btn-simpan">
                    Simpan Sepeda
                </button>
            </div>

        </form>

    </section>

</main>

<script>
const inputFoto = document.getElementById("foto");
const previewContainer = document.getElementById("previewContainer");
const previewFoto = document.getElementById("previewFoto");
const namaFile = document.getElementById("namaFile");
const pesanError = document.getElementById("pesanError");
const formTambahSepeda = document.getElementById("formTambahSepeda");

let urlPreview = null;

inputFoto.addEventListener("change", function () {
    pesanError.style.display = "none";
    pesanError.textContent = "";

    if (urlPreview) {
        URL.revokeObjectURL(urlPreview);
        urlPreview = null;
    }

    const file = this.files[0];

    if (!file) {
        previewContainer.style.display = "none";
        return;
    }

    const formatDiizinkan = [
        "image/jpeg",
        "image/png",
        "image/webp"
    ];

    if (!formatDiizinkan.includes(file.type)) {
        tampilkanError("Format foto harus JPG, JPEG, PNG, atau WEBP.");
        this.value = "";
        previewContainer.style.display = "none";
        return;
    }

    if (file.size > 5 * 1024 * 1024) {
        tampilkanError("Ukuran foto maksimal 5 MB.");
        this.value = "";
        previewContainer.style.display = "none";
        return;
    }

    urlPreview = URL.createObjectURL(file);
    previewFoto.src = urlPreview;
    namaFile.textContent = file.name;
    previewContainer.style.display = "block";
});

function tampilkanError(pesan) {
    pesanError.textContent = pesan;
    pesanError.style.display = "block";
}

formTambahSepeda.addEventListener("submit", function (event) {
    const file = inputFoto.files[0];

    if (file && file.size > 5 * 1024 * 1024) {
        event.preventDefault();
        tampilkanError("Ukuran foto maksimal 5 MB.");
    }
});

window.addEventListener("beforeunload", function () {
    if (urlPreview) {
        URL.revokeObjectURL(urlPreview);
    }
});
</script>

</body>
</html>

<?php
mysqli_free_result($resultKategori);
?>