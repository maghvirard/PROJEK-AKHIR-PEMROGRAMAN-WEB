<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("penyewa");
date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../penyewa/form_pemesanan.php");
    exit;
}

$id_user = (int)($_SESSION["id_user"] ?? 0);

$jenis_pengambilan = trim($_POST["jenis_pengambilan"] ?? "");
$tanggal = trim($_POST["tanggal_pengambilan"] ?? "");
$jam = trim($_POST["jam_pengambilan"] ?? "");
$durasi = filter_var(
    $_POST["durasi_jam"] ?? null,
    FILTER_VALIDATE_INT
);
$id_terms = (int)($_POST["id_terms"] ?? 0);
$persetujuan = $_POST["persetujuan_terms"] ?? "";

// Ambil ID sepeda dari session, bukan dari input browser.
$keranjang = $_SESSION["keranjang_sepeda"] ?? [];

if (!is_array($keranjang)) {
    $keranjang = [];
}

$ids_sepeda = array_values(array_unique(array_filter(
    array_map("intval", $keranjang),
    function ($id) {
        return $id > 0;
    }
)));

if (
    $id_user <= 0 ||
    empty($ids_sepeda) ||
    !in_array($jenis_pengambilan, ["sekarang", "nanti"], true) ||
    $durasi === false ||
    $durasi < 1 ||
    $tanggal === "" ||
    $jam === "" ||
    $id_terms <= 0 ||
    $persetujuan !== "1"
) {
    die("Data pemesanan tidak valid atau belum lengkap.");
}

// Validasi format tanggal dan jam.
$mulai = DateTime::createFromFormat(
    "!Y-m-d H:i",
    $tanggal . " " . $jam
);

if (
    !$mulai ||
    $mulai->format("Y-m-d H:i") !== $tanggal . " " . $jam
) {
    die("Format tanggal atau jam tidak valid.");
}

$sekarang = new DateTime();

if ($mulai <= $sekarang) {
    die("Waktu pengambilan harus setelah waktu sekarang.");
}

// Ambil pengaturan rental.
$result_settings = mysqli_query($conn, "
    SELECT nama_setting, nilai_setting
    FROM rental_settings
    WHERE nama_setting IN (
        'maksimal_durasi_sewa',
        'maksimal_pemesanan_awal',
        'batas_pembayaran'
    )
");

if (!$result_settings) {
    die("Gagal membaca pengaturan rental.");
}

$settings = [];

while ($row = mysqli_fetch_assoc($result_settings)) {
    $settings[$row["nama_setting"]] = (int)$row["nilai_setting"];
}

mysqli_free_result($result_settings);

$maksimal_durasi = $settings["maksimal_durasi_sewa"] ?? 15;
$maksimal_pemesanan = $settings["maksimal_pemesanan_awal"] ?? 7;
$batas_menit = $settings["batas_pembayaran"] ?? 60;

if ($durasi > $maksimal_durasi) {
    die("Durasi sewa maksimal $maksimal_durasi jam.");
}

// Validasi batas tanggal pemesanan.
if ($jenis_pengambilan === "sekarang") {
    if ($tanggal !== $sekarang->format("Y-m-d")) {
        die("Ambil Sekarang hanya berlaku untuk hari ini.");
    }
} else {
    $batas = (clone $sekarang)->modify(
        "+$maksimal_pemesanan days"
    );

    if ($mulai > $batas) {
        die(
            "Pemesanan maksimal $maksimal_pemesanan hari sebelumnya."
        );
    }
}

// Hitung waktu selesai.
$selesai = clone $mulai;
$selesai->modify("+$durasi hours");

if ($selesai->format("Y-m-d") !== $tanggal) {
    die("Pengembalian harus dilakukan pada hari yang sama.");
}

$waktu_mulai = $mulai->format("Y-m-d H:i:s");
$waktu_selesai = $selesai->format("Y-m-d H:i:s");

// Validasi hari libur.
$stmt = mysqli_prepare($conn, "
    SELECT alasan
    FROM closed_dates
    WHERE tanggal = ?
    LIMIT 1
");

if (!$stmt) {
    die("Gagal memeriksa hari libur.");
}

mysqli_stmt_bind_param($stmt, "s", $tanggal);
mysqli_stmt_execute($stmt);

$libur = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if ($libur) {
    die(
        "Rental libur pada tanggal tersebut. " .
        htmlspecialchars($libur["alasan"] ?? "")
    );
}

// Validasi jam operasional.
$daftar_hari = [
    "Monday" => "senin",
    "Tuesday" => "selasa",
    "Wednesday" => "rabu",
    "Thursday" => "kamis",
    "Friday" => "jumat",
    "Saturday" => "sabtu",
    "Sunday" => "minggu"
];

$hari = $daftar_hari[$mulai->format("l")] ?? "";

$stmt = mysqli_prepare($conn, "
    SELECT jam_buka, jam_tutup, status_buka
    FROM operating_hours
    WHERE hari = ?
    LIMIT 1
");

if (!$stmt) {
    die("Gagal memeriksa jam operasional.");
}

mysqli_stmt_bind_param($stmt, "s", $hari);
mysqli_stmt_execute($stmt);

$jadwal = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$jadwal || (int)$jadwal["status_buka"] !== 1) {
    die("Rental tidak beroperasi pada hari tersebut.");
}

$jam_mulai = $mulai->format("H:i:s");
$jam_selesai = $selesai->format("H:i:s");

if (
    $jam_mulai < $jadwal["jam_buka"] ||
    $jam_mulai >= $jadwal["jam_tutup"] ||
    $jam_selesai > $jadwal["jam_tutup"]
) {
    die(
        "Waktu sewa harus berada dalam jam operasional " .
        $jadwal["jam_buka"] . " sampai " .
        $jadwal["jam_tutup"] . "."
    );
}

$batas_pembayaran = (clone $sekarang)
    ->modify("+$batas_menit minutes")
    ->format("Y-m-d H:i:s");

$transaksi_dimulai = false;

try {

    // Mulai transaksi database.
    if (!mysqli_begin_transaction($conn)) {
        throw new Exception("Gagal memulai transaksi pemesanan.");
    }

    $transaksi_dimulai = true;

    // Pastikan syarat dan ketentuan masih aktif.
    $stmt = mysqli_prepare($conn, "
        SELECT id_terms
        FROM terms_versions
        WHERE id_terms = ?
          AND status = 'aktif'
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception("Gagal memeriksa syarat dan ketentuan.");
    }

    mysqli_stmt_bind_param($stmt, "i", $id_terms);
    mysqli_stmt_execute($stmt);

    $terms = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (!$terms) {
        throw new Exception(
            "Syarat dan ketentuan sudah tidak aktif."
        );
    }

    // Siapkan pemeriksaan sepeda dan tarif.
    $stmt_sepeda = mysqli_prepare($conn, "
        SELECT
            b.id_sepeda,
            b.nama_sepeda,
            b.status,
            b.kondisi,
            cr.harga_per_jam,
            cr.jumlah_deposit
        FROM bikes b
        INNER JOIN category_rates cr
            ON b.id_kategori = cr.id_kategori
           AND cr.status = 'aktif'
        WHERE b.id_sepeda = ?
          AND b.status = 'tersedia'
          AND b.kondisi = 'baik'
        FOR UPDATE
    ");

    if (!$stmt_sepeda) {
        throw new Exception("Gagal memeriksa data sepeda.");
    }

    // Siapkan pemeriksaan bentrok jadwal.
    $stmt_bentrok = mysqli_prepare($conn, "
        SELECT COUNT(*) AS jumlah
        FROM booking_items bi
        INNER JOIN bookings b
            ON bi.id_booking = b.id_booking
        WHERE bi.id_sepeda = ?
          AND (
              b.status IN ('dikonfirmasi', 'berlangsung')
              OR (
                  b.status = 'menunggu_pembayaran'
                  AND b.batas_pembayaran IS NOT NULL
                  AND b.batas_pembayaran > NOW()
              )
          )
          AND b.waktu_mulai < ?
          AND b.waktu_selesai > ?
    ");

    if (!$stmt_bentrok) {
        mysqli_stmt_close($stmt_sepeda);
        throw new Exception("Gagal memeriksa jadwal sepeda.");
    }

    // Periksa semua sepeda dan hitung total dari database.
    $daftar_detail = [];
    $total_harga = 0;
    $total_deposit = 0;

    foreach ($ids_sepeda as $id_sepeda) {

        // Kunci dan periksa data sepeda.
        mysqli_stmt_bind_param(
            $stmt_sepeda,
            "i",
            $id_sepeda
        );

        mysqli_stmt_execute($stmt_sepeda);

        $sepeda = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt_sepeda)
        );

        if (!$sepeda) {
            throw new Exception(
                "Salah satu sepeda tidak tersedia atau tarifnya tidak aktif. " .
                "Silakan periksa kembali keranjang."
            );
        }

        // Periksa bentrok waktu untuk sepeda ini.
        mysqli_stmt_bind_param(
            $stmt_bentrok,
            "iss",
            $id_sepeda,
            $waktu_selesai,
            $waktu_mulai
        );

        mysqli_stmt_execute($stmt_bentrok);

        $bentrok = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt_bentrok)
        );

        if ((int)$bentrok["jumlah"] > 0) {
            throw new Exception(
                "Sepeda " . $sepeda["nama_sepeda"] .
                " sudah dipesan pada waktu tersebut."
            );
        }

        // Hitung harga berdasarkan tarif database.
        $harga = (float)$sepeda["harga_per_jam"];
        $deposit = (float)$sepeda["jumlah_deposit"];
        $subtotal = $harga * $durasi;

        $daftar_detail[] = [
            "id_sepeda" => (int)$sepeda["id_sepeda"],
            "durasi_jam" => $durasi,
            "harga_sewa" => $harga,
            "subtotal" => $subtotal,
            "deposit" => $deposit
        ];

        $total_harga += $subtotal;
        $total_deposit += $deposit;
    }

    mysqli_stmt_close($stmt_sepeda);
    mysqli_stmt_close($stmt_bentrok);

    // Ambil identitas penyewa dari akun yang sedang login.
    $stmt_user = mysqli_prepare($conn, "
        SELECT nama, no_hp
        FROM users
        WHERE id_user = ?
          AND role = 'penyewa'
          AND status = 'aktif'
        LIMIT 1
        FOR UPDATE
    ");

    if (!$stmt_user) {
        throw new Exception("Gagal mengambil data profil penyewa.");
    }

    mysqli_stmt_bind_param($stmt_user, "i", $id_user);
    mysqli_stmt_execute($stmt_user);

    $data_penyewa = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt_user)
    );

    mysqli_stmt_close($stmt_user);

    if (!$data_penyewa) {
        throw new Exception("Akun penyewa tidak ditemukan atau tidak aktif.");
    }

    $nama_penyewa = trim($data_penyewa["nama"] ?? "");
    $no_hp_penyewa = trim($data_penyewa["no_hp"] ?? "");

    error_log(
        "[SAVIRIDE DEBUG BOOKING] id_user=" . $id_user .
        " nama_terisi=" . ($nama_penyewa !== "" ? "YA" : "TIDAK") .
        " panjang_nama=" . strlen($nama_penyewa) .
        " hp_terisi=" . ($no_hp_penyewa !== "" ? "YA" : "TIDAK") .
        " panjang_hp=" . strlen($no_hp_penyewa)
    );

    if ($nama_penyewa === "" || $no_hp_penyewa === "") {
        throw new Exception(
            "Nama dan nomor HP wajib dilengkapi pada profil sebelum memesan."
        );
    }


    // Buat satu kode booking untuk seluruh sepeda.
    $kode_booking = "SVR-" . date("YmdHis") . "-" .
        strtoupper(bin2hex(random_bytes(3)));

    // Simpan satu data booking dengan total gabungan.
    $stmt = mysqli_prepare($conn, "
        INSERT INTO bookings (
            kode_booking,
            id_user,
            nama_penyewa,
            no_hp_penyewa,
            batas_pembayaran,
            waktu_mulai,
            waktu_selesai,
            jenis_pengambilan,
            total_harga,
            total_deposit,
            status
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'menunggu_pembayaran')
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan data booking.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "sissssssdd",
        $kode_booking,
        $id_user,
        $nama_penyewa,
        $no_hp_penyewa,
        $batas_pembayaran,
        $waktu_mulai,
        $waktu_selesai,
        $jenis_pengambilan,
        $total_harga,
        $total_deposit
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal menyimpan booking.");
    }

    mysqli_stmt_close($stmt);

    $id_booking = mysqli_insert_id($conn);

    // Simpan satu booking_items untuk setiap sepeda.
    $stmt_item = mysqli_prepare($conn, "
        INSERT INTO booking_items (
            id_booking,
            id_sepeda,
            durasi_jam,
            harga_sewa,
            subtotal,
            deposit
        )
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    if (!$stmt_item) {
        throw new Exception("Gagal menyiapkan detail booking.");
    }

    foreach ($daftar_detail as $detail) {

        $id_sepeda_item = $detail["id_sepeda"];
        $durasi_item = $detail["durasi_jam"];
        $harga_item = $detail["harga_sewa"];
        $subtotal_item = $detail["subtotal"];
        $deposit_item = $detail["deposit"];

        mysqli_stmt_bind_param(
            $stmt_item,
            "iiiddd",
            $id_booking,
            $id_sepeda_item,
            $durasi_item,
            $harga_item,
            $subtotal_item,
            $deposit_item
        );

        if (!mysqli_stmt_execute($stmt_item)) {
            mysqli_stmt_close($stmt_item);
            throw new Exception(
                "Gagal menyimpan salah satu detail sepeda."
            );
        }
    }

    mysqli_stmt_close($stmt_item);

    // Simpan persetujuan syarat dan ketentuan.
    $disetujui = 1;

    $stmt = mysqli_prepare($conn, "
        INSERT INTO booking_consents (
            id_booking,
            id_terms,
            disetujui,
            waktu_persetujuan
        )
        VALUES (?, ?, ?, NOW())
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan persetujuan.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iii",
        $id_booking,
        $id_terms,
        $disetujui
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal menyimpan persetujuan.");
    }

    mysqli_stmt_close($stmt);

    // Catat aktivitas.
    $aktivitas = "Membuat pemesanan beberapa sepeda";
    $detail_aktivitas =
        "Booking: " . $kode_booking .
        " | Jumlah sepeda: " . count($daftar_detail);

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (
            id_user,
            aktivitas,
            detail
        )
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception("Gagal menyiapkan catatan aktivitas.");
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail_aktivitas
    );

    if (!mysqli_stmt_execute($stmt)) {
        mysqli_stmt_close($stmt);
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_stmt_close($stmt);

    // Selesaikan transaksi.
    if (!mysqli_commit($conn)) {
        throw new Exception("Gagal menyelesaikan transaksi booking.");
    }

    $transaksi_dimulai = false;

    // Kosongkan keranjang hanya setelah transaksi berhasil.
    unset($_SESSION["keranjang_sepeda"]);

    header(
        "Location: ../penyewa/pembayaran.php?id_booking=" .
        $id_booking
    );
    exit;

} catch (Throwable $e) {

    if ($transaksi_dimulai) {
        mysqli_rollback($conn);
    }

    die(
        "Pemesanan gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}
?>






