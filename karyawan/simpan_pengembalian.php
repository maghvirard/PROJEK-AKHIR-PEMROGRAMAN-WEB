
<?php
require_once "../includes/auth.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../karyawan/pengembalian.php");
    exit;
}

$id_booking_item = filter_input(INPUT_POST, "id_booking_item", FILTER_VALIDATE_INT);
$id_karyawan = (int) $_SESSION["id_user"];
$kondisi = $_POST["kondisi_sepeda"] ?? "";
$catatan = trim($_POST["catatan"] ?? "");

$pilihan_kondisi = ["baik", "rusak_ringan", "rusak_berat"];

if (!$id_booking_item || !in_array($kondisi, $pilihan_kondisi, true) || $catatan === "") {
    die("Data pengembalian tidak valid.");
}

mysqli_begin_transaction($conn);

try {
    // Ambil data sepeda dan booking, sekaligus mengunci item
    $stmt = mysqli_prepare($conn, "
        SELECT
            bi.id_booking_item,
            bi.id_booking,
            bi.id_sepeda,
            bi.waktu_selesai_aktual,
            bs.id_kategori,
            b.kode_booking
        FROM booking_items bi
        INNER JOIN bikes bs ON bi.id_sepeda = bs.id_sepeda
        INNER JOIN bookings b ON bi.id_booking = b.id_booking
        INNER JOIN rental_handovers rh
            ON bi.id_booking_item = rh.id_booking_item
        WHERE bi.id_booking_item = ?
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);
    $data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    if (!$data) {
        throw new Exception("Data sepeda tidak ditemukan atau belum diserahkan.");
    }

    // Pastikan belum pernah dikembalikan
    $cek = mysqli_prepare($conn, "
        SELECT id_return
        FROM returns
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    mysqli_stmt_bind_param($cek, "i", $id_booking_item);
    mysqli_stmt_execute($cek);

    if (mysqli_stmt_get_result($cek)->num_rows > 0) {
        throw new Exception("Sepeda ini sudah dikembalikan.");
    }

    // Hitung keterlambatan berdasarkan waktu aktual
    $sekarang = new DateTime();
    $batas = new DateTime($data["waktu_selesai_aktual"]);

    $keterlambatan = 0;

    if ($sekarang > $batas) {
        $selisih = $batas->diff($sekarang);
        $keterlambatan = ((int) $selisih->days * 24) + (int) $selisih->h;

        if ((int) $selisih->i > 0 || (int) $selisih->s > 0) {
            $keterlambatan++;
        }
    }

    // Ambil tarif kategori untuk menghitung denda keterlambatan
    $stmt_tarif = mysqli_prepare($conn, "
        SELECT harga_per_jam
        FROM category_rates
        WHERE id_kategori = ?
          AND status = 'aktif'
        LIMIT 1
    ");

    mysqli_stmt_bind_param($stmt_tarif, "i", $data["id_kategori"]);
    mysqli_stmt_execute($stmt_tarif);

    $tarif = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_tarif));

    if (!$tarif) {
        throw new Exception("Tarif kategori sepeda tidak ditemukan.");
    }

    $jumlah_denda = $keterlambatan * (float) $tarif["harga_per_jam"];

    // Simpan data pengembalian
    $stmt_return = mysqli_prepare($conn, "
        INSERT INTO returns
        (id_booking_item, id_karyawan, waktu_pengembalian,
         kondisi_sepeda, keterlambatan_jam, catatan)
        VALUES (?, ?, NOW(), ?, ?, ?)
    ");

    mysqli_stmt_bind_param(
        $stmt_return,
        "iisis",
        $id_booking_item,
        $id_karyawan,
        $kondisi,
        $keterlambatan,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt_return)) {
        throw new Exception("Gagal menyimpan pengembalian.");
    }

    $id_return = mysqli_insert_id($conn);

    // Simpan denda keterlambatan jika ada
    if ($jumlah_denda > 0) {
        $jenis_denda = "keterlambatan";
        $keterangan = "Terlambat mengembalikan sepeda selama " . $keterlambatan . " jam.";

        $stmt_denda = mysqli_prepare($conn, "
            INSERT INTO fines
            (id_return, jenis_denda, jumlah_denda, keterangan, status_pembayaran)
            VALUES (?, ?, ?, ?, 'belum_dibayar')
        ");

        mysqli_stmt_bind_param(
            $stmt_denda,
            "isds",
            $id_return,
            $jenis_denda,
            $jumlah_denda,
            $keterangan
        );

        if (!mysqli_stmt_execute($stmt_denda)) {
            throw new Exception("Gagal menyimpan denda.");
        }
    }

    // Perbarui status sepeda
    $status_sepeda = ($kondisi === "baik") ? "tersedia" : "perawatan";

    $stmt_bike = mysqli_prepare($conn, "
        UPDATE bikes
        SET status = ?
        WHERE id_sepeda = ?
    ");

    mysqli_stmt_bind_param($stmt_bike, "si", $status_sepeda, $data["id_sepeda"]);

    if (!mysqli_stmt_execute($stmt_bike)) {
        throw new Exception("Gagal memperbarui status sepeda.");
    }

    // Ambil data deposit
    $stmt_deposit = mysqli_prepare($conn, "
        SELECT id_deposit, jumlah_deposit
        FROM deposits
        WHERE id_booking_item = ?
        LIMIT 1
        FOR UPDATE
    ");

    mysqli_stmt_bind_param($stmt_deposit, "i", $id_booking_item);
    mysqli_stmt_execute($stmt_deposit);

    $deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_deposit));

    // Deposit dikembalikan setelah dipotong denda keterlambatan.
    // Kerusakan berat/ringan perlu pemeriksaan dan keputusan karyawan.
    if ($deposit) {
        $jumlah_deposit = (float) $deposit["jumlah_deposit"];
        $jumlah_dikembalikan = max(0, $jumlah_deposit - $jumlah_denda);

        $status_deposit = "dikembalikan";
        $keterangan_deposit = "Pengembalian deposit setelah pemeriksaan sepeda.";

        if ($kondisi !== "baik") {
            $jumlah_dikembalikan = 0;
            $status_deposit = "ditahan";
            $keterangan_deposit = "Deposit ditahan karena sepeda mengalami kerusakan.";
        } elseif ($jumlah_denda >= $jumlah_deposit && $jumlah_denda > 0) {
            $jumlah_dikembalikan = 0;
            $status_deposit = "habis_dipotong";
        } elseif ($jumlah_denda > 0) {
            $status_deposit = "dikembalikan_sebagian";
        }

        $stmt_update_deposit = mysqli_prepare($conn, "
            UPDATE deposits
            SET jumlah_dikembalikan = ?,
                status = ?,
                tanggal_pengembalian = NOW(),
                keterangan = ?
            WHERE id_deposit = ?
        ");

        mysqli_stmt_bind_param(
            $stmt_update_deposit,
            "dssi",
            $jumlah_dikembalikan,
            $status_deposit,
            $keterangan_deposit,
            $deposit["id_deposit"]
        );

        if (!mysqli_stmt_execute($stmt_update_deposit)) {
            throw new Exception("Gagal memperbarui deposit.");
        }
    }

    // Cek apakah semua sepeda dalam booking sudah dikembalikan
    $stmt_semua = mysqli_prepare($conn, "
        SELECT
            COUNT(*) AS total_item,
            (
                SELECT COUNT(*)
                FROM returns r
                INNER JOIN booking_items bi2
                    ON r.id_booking_item = bi2.id_booking_item
                WHERE bi2.id_booking = ?
            ) AS total_kembali
        FROM booking_items
        WHERE id_booking = ?
    ");

    mysqli_stmt_bind_param($stmt_semua, "ii", $data["id_booking"], $data["id_booking"]);
    mysqli_stmt_execute($stmt_semua);

    $hasil_semua = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt_semua));

    if (
        $hasil_semua["total_item"] > 0 &&
        $hasil_semua["total_item"] == $hasil_semua["total_kembali"]
    ) {
        $stmt_booking = mysqli_prepare($conn, "
            UPDATE bookings
            SET status = 'selesai'
            WHERE id_booking = ?
        ");

        mysqli_stmt_bind_param($stmt_booking, "i", $data["id_booking"]);

        if (!mysqli_stmt_execute($stmt_booking)) {
            throw new Exception("Gagal memperbarui status booking.");
        }
    }

    // Catat aktivitas karyawan
    $aktivitas = "Pengembalian sepeda";
    $detail = "Booking " . $data["kode_booking"] .
        ", item " . $id_booking_item .
        ", keterlambatan " . $keterlambatan . " jam.";

    $log = mysqli_prepare($conn, "
        INSERT INTO activity_logs (id_user, aktivitas, detail)
        VALUES (?, ?, ?)
    ");

    mysqli_stmt_bind_param($log, "iss", $id_karyawan, $aktivitas, $detail);

    if (!mysqli_stmt_execute($log)) {
        throw new Exception("Gagal mencatat aktivitas.");
    }

    mysqli_commit($conn);

    header("Location: ../karyawan/pengembalian.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);
    die("Pengembalian gagal: " . htmlspecialchars($e->getMessage()));
}
