<?php
require_once __DIR__ . "/../includes/auth.php";
require_once __DIR__ . "/../includes/csrf.php";
require_once __DIR__ . "/../config/database.php";

wajibRole("admin");

$pesan = "";
$error = "";

$folderQris = __DIR__ . "/../uploads/qris/";
$folderQrisRelatif = "../uploads/qris/";

if (!is_dir($folderQris)) {
    mkdir($folderQris, 0755, true);
}

function ambilSetting($conn, $nama, $default = "")
{
    $stmt = $conn->prepare(
        "SELECT nilai_setting FROM rental_settings WHERE nama_setting = ? LIMIT 1"
    );
    $stmt->bind_param("s", $nama);
    $stmt->execute();
    $hasil = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $hasil["nilai_setting"] ?? $default;
}

function simpanSetting($conn, $nama, $nilai, $deskripsi)
{
    $stmt = $conn->prepare("
        INSERT INTO rental_settings (nama_setting, nilai_setting, deskripsi)
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE
            nilai_setting = VALUES(nilai_setting),
            deskripsi = VALUES(deskripsi)
    ");

    $stmt->bind_param("sss", $nama, $nilai, $deskripsi);
    $stmt->execute();
    $stmt->close();
}

$daftarBank = [
    "bca" => "BCA",
    "bri" => "BRI",
    "bni" => "BNI",
    "mandiri" => "Mandiri",
    "btn" => "BTN",
    "bsi" => "BSI"
];

// Ambil pengaturan metode pembayaran
$tunaiAktif = ambilSetting(
    $conn,
    "metode_pembayaran_tunai",
    "1"
) === "1";

$transferAktif = ambilSetting(
    $conn,
    "metode_pembayaran_transfer",
    "1"
) === "1";

$qrisAktif = ambilSetting(
    $conn,
    "metode_pembayaran_qris",
    "0"
) === "1";

// Pengaturan QRIS
$namaFileQris = basename(ambilSetting($conn, "gambar_qris"));
$gambarQris = "";

if (
    $namaFileQris !== "" &&
    is_file($folderQris . $namaFileQris)
) {
    $gambarQris = $folderQrisRelatif . rawurlencode($namaFileQris);
}

// Migrasi tampilan dari pengaturan rekening lama jika nama bank cocok
$bankLama = trim(ambilSetting($conn, "nama_bank"));
$rekeningLama = trim(ambilSetting($conn, "nomor_rekening"));
$pemilikLama = trim(ambilSetting($conn, "nama_pemilik_rekening"));

$dataBank = [];

foreach ($daftarBank as $kode => $nama) {
    $prefix = "bank_" . $kode . "_";

    $aktifLama = ambilSetting(
        $conn,
        $prefix . "aktif",
        "__BELUM_DIATUR__"
    );

    $nomor = ambilSetting(
        $conn,
        $prefix . "nomor_rekening",
        "__BELUM_DIATUR__"
    );

    $pemilik = ambilSetting(
        $conn,
        $prefix . "nama_pemilik",
        "__BELUM_DIATUR__"
    );

    $cocokDenganBankLama =
        strtolower($bankLama) === strtolower($nama);

    if ($nomor === "__BELUM_DIATUR__") {
        $nomor = $cocokDenganBankLama ? $rekeningLama : "";
    }

    if ($pemilik === "__BELUM_DIATUR__") {
        $pemilik = $cocokDenganBankLama ? $pemilikLama : "";
    }

    if ($aktifLama === "__BELUM_DIATUR__") {
        $aktifLama = (
            $cocokDenganBankLama &&
            $rekeningLama !== "" &&
            $pemilikLama !== ""
        ) ? "1" : "0";
    }

    $dataBank[$kode] = [
        "aktif" => $aktifLama === "1",
        "nomor_rekening" => $nomor,
        "nama_pemilik" => $pemilik
    ];
}

// Proses penyimpanan
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? null)) {
        $error = "Permintaan tidak valid. Silakan muat ulang halaman.";
    } else {

        $tunaiAktif = isset($_POST["metode_tunai"]);
        $transferAktif = isset($_POST["metode_transfer"]);
        $qrisAktif = isset($_POST["metode_qris"]);

        foreach ($daftarBank as $kode => $nama) {
            $dataBank[$kode] = [
                "aktif" => isset($_POST["bank_" . $kode . "_aktif"]),
                "nomor_rekening" => trim(
                    $_POST["bank_" . $kode . "_nomor_rekening"] ?? ""
                ),
                "nama_pemilik" => trim(
                    $_POST["bank_" . $kode . "_nama_pemilik"] ?? ""
                )
            ];
        }

        if (!$tunaiAktif && !$transferAktif && !$qrisAktif) {
            $error = "Aktifkan minimal satu metode pembayaran.";
        }

        $jumlahBankAktif = 0;
        $bankUtama = null;

        foreach ($daftarBank as $kode => $nama) {
            if ($dataBank[$kode]["aktif"]) {
                $jumlahBankAktif++;

                if (
                    $dataBank[$kode]["nomor_rekening"] === "" ||
                    $dataBank[$kode]["nama_pemilik"] === ""
                ) {
                    $error = "Lengkapi nomor rekening dan nama pemilik untuk bank " . $nama . ".";
                    break;
                }

                if ($bankUtama === null) {
                    $bankUtama = $kode;
                }
            }
        }

        if (
            $error === "" &&
            $transferAktif &&
            $jumlahBankAktif === 0
        ) {
            $error = "Aktifkan dan lengkapi minimal satu rekening bank.";
        }

        $fileBaru = "";

        // Validasi upload QRIS
        if (
            $error === "" &&
            $qrisAktif &&
            $namaFileQris === "" &&
            (
                !isset($_FILES["gambar_qris"]) ||
                $_FILES["gambar_qris"]["error"] === UPLOAD_ERR_NO_FILE
            )
        ) {
            $error = "Upload gambar QRIS terlebih dahulu sebelum mengaktifkan QRIS.";
        }

        // Proses file QRIS
        if (
            $error === "" &&
            isset($_FILES["gambar_qris"]) &&
            $_FILES["gambar_qris"]["error"] !== UPLOAD_ERR_NO_FILE
        ) {
            $file = $_FILES["gambar_qris"];

            if ($file["error"] !== UPLOAD_ERR_OK) {
                $error = "Upload gambar QRIS gagal.";
            } elseif ($file["size"] > 2 * 1024 * 1024) {
                $error = "Ukuran gambar QRIS maksimal 2 MB.";
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($file["tmp_name"]);

                $tipeDiizinkan = [
                    "image/jpeg" => "jpg",
                    "image/png" => "png",
                    "image/webp" => "webp"
                ];

                if (!isset($tipeDiizinkan[$mime])) {
                    $error = "Format gambar harus JPG, PNG, atau WEBP.";
                } elseif (@getimagesize($file["tmp_name"]) === false) {
                    $error = "File yang diunggah bukan gambar yang valid.";
                } else {
                    $fileBaru = "qris_" .
                        bin2hex(random_bytes(12)) .
                        "." . $tipeDiizinkan[$mime];

                    if (!move_uploaded_file(
                        $file["tmp_name"],
                        $folderQris . $fileBaru
                    )) {
                        $error = "Gambar QRIS gagal disimpan.";
                        $fileBaru = "";
                    }
                }
            }
        }

        if ($error === "") {
            try {
                $conn->begin_transaction();

                // Simpan status metode pembayaran
                simpanSetting(
                    $conn,
                    "metode_pembayaran_tunai",
                    $tunaiAktif ? "1" : "0",
                    "Status metode pembayaran tunai"
                );

                simpanSetting(
                    $conn,
                    "metode_pembayaran_transfer",
                    $transferAktif ? "1" : "0",
                    "Status metode pembayaran transfer"
                );

                simpanSetting(
                    $conn,
                    "metode_pembayaran_qris",
                    $qrisAktif ? "1" : "0",
                    "Status metode pembayaran QRIS"
                );

                // Simpan setiap rekening bank
                foreach ($daftarBank as $kode => $nama) {
                    $prefix = "bank_" . $kode . "_";

                    simpanSetting(
                        $conn,
                        $prefix . "aktif",
                        $dataBank[$kode]["aktif"] ? "1" : "0",
                        "Status rekening bank " . $nama
                    );

                    simpanSetting(
                        $conn,
                        $prefix . "nomor_rekening",
                        $dataBank[$kode]["nomor_rekening"],
                        "Nomor rekening bank " . $nama
                    );

                    simpanSetting(
                        $conn,
                        $prefix . "nama_pemilik",
                        $dataBank[$kode]["nama_pemilik"],
                        "Nama pemilik rekening bank " . $nama
                    );
                }

                // Pertahankan pengaturan rekening lama untuk kompatibilitas
                if ($bankUtama !== null) {
                    simpanSetting(
                        $conn,
                        "nama_bank",
                        $daftarBank[$bankUtama],
                        "Nama bank tujuan pembayaran"
                    );

                    simpanSetting(
                        $conn,
                        "nomor_rekening",
                        $dataBank[$bankUtama]["nomor_rekening"],
                        "Nomor rekening tujuan pembayaran"
                    );

                    simpanSetting(
                        $conn,
                        "nama_pemilik_rekening",
                        $dataBank[$bankUtama]["nama_pemilik"],
                        "Nama pemilik rekening"
                    );
                }

                if ($fileBaru !== "") {
                    simpanSetting(
                        $conn,
                        "gambar_qris",
                        $fileBaru,
                        "Nama file gambar QRIS pembayaran"
                    );
                }

                $conn->commit();

                // Hapus gambar QRIS lama setelah penyimpanan berhasil
                if (
                    $fileBaru !== "" &&
                    $namaFileQris !== "" &&
                    is_file($folderQris . $namaFileQris)
                ) {
                    @unlink($folderQris . $namaFileQris);
                }

                if ($fileBaru !== "") {
                    $namaFileQris = $fileBaru;
                    $gambarQris = $folderQrisRelatif . rawurlencode($fileBaru);
                }

                $pesan = "Pengaturan pembayaran berhasil disimpan.";

            } catch (Throwable $e) {
                $conn->rollback();

                if (
                    $fileBaru !== "" &&
                    is_file($folderQris . $fileBaru)
                ) {
                    @unlink($folderQris . $fileBaru);
                }

                $error = "Pengaturan gagal disimpan. Periksa koneksi database.";
            }
        } elseif (
            $fileBaru !== "" &&
            is_file($folderQris . $fileBaru)
        ) {
            @unlink($folderQris . $fileBaru);
        }
    }
}

$namaAdmin = $_SESSION["nama"] ?? "Administrator";
$tokenCSRF = buatTokenCSRF();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Website - SaVi Ride</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f4f7fc;
            color: #26344a;
        }

        .main-content {
            margin-left: 260px;
            padding: 32px;
            min-height: 100vh;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            margin-bottom: 28px;
        }

        .topbar h1 {
            font-size: 24px;
            font-weight: 700;
            color: #263f63;
        }

        .admin-label {
            background: #fff;
            color: #3979cf;
            padding: 11px 17px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 600;
        }

        .intro {
            background: linear-gradient(120deg, #3979cf, #6da2e9);
            padding: 25px;
            border-radius: 16px;
            color: white;
            margin-bottom: 25px;
        }

        .intro h2 {
            margin-bottom: 9px;
            font-size: 21px;
        }

        .intro p {
            font-size: 13px;
            line-height: 1.8;
        }

        .notice, .success, .error {
            padding: 15px 18px;
            border-radius: 10px;
            font-size: 13px;
            line-height: 1.7;
            margin-bottom: 22px;
        }

        .notice {
            background: #fff0f6;
            border: 1px solid #f8d5e5;
            color: #a34d77;
        }

        .success {
            background: #eaf8ef;
            color: #287a48;
        }

        .error {
            background: #fff0f0;
            color: #a83232;
        }

        .settings-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,.03);
            margin-bottom: 22px;
        }

        .settings-card h2 {
            color: #263f63;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 7px;
        }

        .description {
            color: #8995a8;
            font-size: 12px;
            margin-bottom: 22px;
            line-height: 1.7;
        }

        .method-list {
            display: grid;
            gap: 14px;
        }

        .method-option {
            display: flex;
            align-items: center;
            gap: 11px;
            padding: 14px;
            background: #f7faff;
            border: 1px solid #e3ebf7;
            border-radius: 9px;
            color: #52647e;
            font-size: 13px;
            cursor: pointer;
        }

        .method-option input {
            width: 17px;
            height: 17px;
            accent-color: #3979cf;
        }

        .bank-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .bank-card {
            padding: 19px;
            border: 1px solid #e2eaf5;
            border-radius: 13px;
            background: #fbfdff;
        }

        .bank-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 16px;
        }

        .bank-heading h3 {
            color: #356da9;
            font-size: 16px;
        }

        .bank-heading label {
            display: flex;
            align-items: center;
            gap: 7px;
            font-size: 12px;
            color: #52647e;
            font-weight: 600;
        }

        .bank-heading input {
            width: 16px;
            height: 16px;
            accent-color: #3979cf;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 7px;
            margin-bottom: 13px;
        }

        .form-group:last-child {
            margin-bottom: 0;
        }

        .form-group label {
            font-size: 12px;
            font-weight: 600;
            color: #52647e;
        }

        .form-group input {
            width: 100%;
            padding: 11px 12px;
            border: 1px solid #e0e7f0;
            border-radius: 8px;
            outline: none;
            font-size: 13px;
            color: #52647e;
            background: #fff;
        }

        .form-group input:focus {
            border-color: #3979cf;
            box-shadow: 0 0 0 3px rgba(57,121,207,.08);
        }

        .qris-preview {
            display: block;
            max-width: 260px;
            max-height: 300px;
            object-fit: contain;
            border: 1px solid #e0e7f0;
            border-radius: 10px;
            padding: 10px;
            margin-top: 12px;
            background: white;
        }

        .btn-save {
            border: none;
            background: #3979cf;
            color: white;
            padding: 13px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: .2s;
        }

        .btn-save:hover {
            background: #245da9;
        }

        .back {
            display: inline-block;
            margin-top: 20px;
            color: #3979cf;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
        }

        @media (max-width: 900px) {
            .main-content {
                margin-left: 0;
                padding: 22px;
            }
        }

        @media (max-width: 650px) {
            .main-content {
                padding: 18px 14px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .bank-grid {
                grid-template-columns: 1fr;
            }

            .settings-card {
                padding: 19px;
            }
        }
    </style>
</head>

<body>

<?php require_once __DIR__ . "/../includes/sidebar_admin.php"; ?>

<main class="main-content">

    <header class="topbar">
        <h1>Pengaturan Website</h1>
        <div class="admin-label">
            <?= htmlspecialchars($namaAdmin) ?> · Administrator
        </div>
    </header>

    <section class="intro">
        <h2>Pengaturan SaVi Ride</h2>
        <p>
            Kelola metode pembayaran, rekening bank tujuan, dan gambar QRIS
            yang akan ditampilkan kepada penyewa.
        </p>
    </section>

    <?php if ($pesan !== ""): ?>
        <div class="success"><?= htmlspecialchars($pesan) ?></div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="notice">
        Aktifkan hanya rekening yang benar-benar digunakan oleh SaVi Ride.
        Penyewa hanya akan melihat rekening yang diaktifkan dan sudah dilengkapi
        nomor rekening serta nama pemiliknya.
    </div>

    <form method="POST" enctype="multipart/form-data">

        <input
            type="hidden"
            name="csrf_token"
            value="<?= htmlspecialchars($tokenCSRF) ?>"
        >

        <section class="settings-card">
            <h2>Metode Pembayaran</h2>
            <p class="description">
                Pilih metode pembayaran yang dapat digunakan penyewa.
                Minimal satu metode harus diaktifkan.
            </p>

            <div class="method-list">
                <label class="method-option">
                    <input
                        type="checkbox"
                        name="metode_tunai"
                        <?= $tunaiAktif ? "checked" : "" ?>
                    >
                    Pembayaran Tunai
                </label>

                <label class="method-option">
                    <input
                        type="checkbox"
                        name="metode_transfer"
                        <?= $transferAktif ? "checked" : "" ?>
                    >
                    Transfer Bank
                </label>

                <label class="method-option">
                    <input
                        type="checkbox"
                        name="metode_qris"
                        <?= $qrisAktif ? "checked" : "" ?>
                    >
                    QRIS
                </label>
            </div>
        </section>

        <section class="settings-card">
            <h2>Rekening Tujuan Transfer</h2>
            <p class="description">
                Aktifkan bank yang digunakan SaVi Ride. Setiap bank dapat
                memiliki nomor rekening dan nama pemilik yang berbeda.
            </p>

            <div class="bank-grid">

                <?php foreach ($daftarBank as $kode => $nama): ?>
                    <div class="bank-card">

                        <div class="bank-heading">
                            <h3><?= htmlspecialchars($nama) ?></h3>

                            <label>
                                <input
                                    type="checkbox"
                                    name="bank_<?= htmlspecialchars($kode) ?>_aktif"
                                    <?= $dataBank[$kode]["aktif"] ? "checked" : "" ?>
                                >
                                Aktif
                            </label>
                        </div>

                        <div class="form-group">
                            <label for="nomor_<?= htmlspecialchars($kode) ?>">
                                Nomor Rekening
                            </label>

                            <input
                                type="text"
                                id="nomor_<?= htmlspecialchars($kode) ?>"
                                name="bank_<?= htmlspecialchars($kode) ?>_nomor_rekening"
                                value="<?= htmlspecialchars($dataBank[$kode]["nomor_rekening"]) ?>"
                                placeholder="Masukkan nomor rekening"
                                maxlength="50"
                            >
                        </div>

                        <div class="form-group">
                            <label for="pemilik_<?= htmlspecialchars($kode) ?>">
                                Nama Pemilik Rekening
                            </label>

                            <input
                                type="text"
                                id="pemilik_<?= htmlspecialchars($kode) ?>"
                                name="bank_<?= htmlspecialchars($kode) ?>_nama_pemilik"
                                value="<?= htmlspecialchars($dataBank[$kode]["nama_pemilik"]) ?>"
                                placeholder="Masukkan nama pemilik"
                                maxlength="100"
                            >
                        </div>

                    </div>
                <?php endforeach; ?>

            </div>
        </section>

        <section class="settings-card">
            <h2>Pengaturan QRIS</h2>
            <p class="description">
                Unggah gambar QRIS resmi milik SaVi Ride. Gambar ini akan
                ditampilkan kepada penyewa ketika memilih metode QRIS.
            </p>

            <div class="form-group">
                <label for="gambar_qris">Upload Gambar QRIS</label>

                <input
                    type="file"
                    id="gambar_qris"
                    name="gambar_qris"
                    accept="image/jpeg,image/png,image/webp"
                >

                <small style="color:#8995a8;">
                    Format JPG, PNG, atau WEBP. Maksimal 2 MB.
                </small>

                <?php if ($gambarQris !== ""): ?>
                    <div>
                        <p style="margin-top:15px;font-size:13px;font-weight:600;">
                            QRIS yang saat ini tersimpan:
                        </p>

                        <img
                            class="qris-preview"
                            src="<?= htmlspecialchars($gambarQris) ?>"
                            alt="QRIS SaVi Ride"
                        >
                    </div>
                <?php else: ?>
                    <p style="margin-top:12px;color:#a34d77;font-size:13px;">
                        Belum ada gambar QRIS yang diunggah.
                    </p>
                <?php endif; ?>
            </div>
        </section>

        <button type="submit" class="btn-save">
            Simpan Pengaturan Pembayaran
        </button>

    </form>

    <a href="index.php" class="back">Kembali ke Dashboard</a>

</main>

</body>
</html>
