<?php
require_once "../includes/auth.php";
require_once "../includes/csrf.php";
require_once "../config/database.php";

wajibRole("karyawan");

date_default_timezone_set("Asia/Jakarta");

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../karyawan/pengembalian.php");
    exit;
}

// Validasi CSRF
if (!verifikasiTokenCSRF($_POST["csrf_token"] ?? null)) {
    die("Token keamanan tidak valid. Silakan muat ulang halaman.");
}

$id_booking_item = (int) ($_POST["id_booking_item"] ?? 0);
$kondisi = $_POST["kondisi_sepeda"] ?? "";
$catatan = trim($_POST["catatan"] ?? "");
$id_user = (int) ($_SESSION["id_user"] ?? 0);

if (
    $id_booking_item <= 0 ||
    !in_array($kondisi, ["baik", "rusak", "perlu_perawatan"], true) ||
    $catatan === ""
) {
    die("Data pengembalian tidak valid.");
}

if (strlen($catatan) > 5000) {
    die("Catatan pengembalian terlalu panjang.");
}

// Ambil data karyawan aktif
$stmt = mysqli_prepare($conn, "
    SELECT id_employee
    FROM employees
    WHERE id_user = ?
      AND status_kerja = 'aktif'
    LIMIT 1
");

if (!$stmt) {
    die("Gagal menyiapkan data karyawan.");
}

mysqli_stmt_bind_param($stmt, "i", $id_user);
mysqli_stmt_execute($stmt);

$data_karyawan = mysqli_fetch_assoc(
    mysqli_stmt_get_result($stmt)
);

mysqli_stmt_close($stmt);

if (!$data_karyawan) {
    die("Data karyawan tidak ditemukan atau tidak aktif.");
}

$id_karyawan = (int) $data_karyawan["id_employee"];

mysqli_begin_transaction($conn);

try {
    // 1. Ambil dan kunci data booking, sepeda, dan serah terima
    $stmt = mysqli_prepare($conn, "
        SELECT
            bi.id_booking_item,
            bi.id_booking,
            bi.id_sepeda,
            bi.harga_sewa,
            bi.deposit,
            bi.waktu_selesai_aktual,
            b.status AS status_booking,
            bs.status AS status_sepeda
        FROM booking_items bi
        INNER JOIN bookings b
            ON bi.id_booking = b.id_booking
        INNER JOIN bikes bs
            ON bi.id_sepeda = bs.id_sepeda
        INNER JOIN rental_handovers rh
            ON bi.id_booking_item = rh.id_booking_item
        WHERE bi.id_booking_item = ?
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $item = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$item) {
        throw new Exception("Data serah terima tidak ditemukan.");
    }

    if ($item["status_booking"] !== "berlangsung") {
        throw new Exception("Booking tidak sedang berlangsung.");
    }

    if ($item["status_sepeda"] !== "disewa") {
        throw new Exception("Sepeda tidak berstatus sedang disewa.");
    }

    if (empty($item["waktu_selesai_aktual"])) {
        throw new Exception("Waktu selesai sewa belum tersedia.");
    }

    // 2. Cek apakah sepeda sudah pernah dikembalikan
    $stmt = mysqli_prepare($conn, "
        SELECT id_return
        FROM returns
        WHERE id_booking_item = ?
        LIMIT 1
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $sudah_kembali = mysqli_num_rows(
        mysqli_stmt_get_result($stmt)
    ) > 0;

    mysqli_stmt_close($stmt);

    if ($sudah_kembali) {
        throw new Exception("Sepeda sudah dikembalikan sebelumnya.");
    }

    // 3. Hitung keterlambatan dan denda
    $batas = strtotime($item["waktu_selesai_aktual"]);
    $sekarang = time();

    $terlambat = 0;

    if ($sekarang > $batas) {
        $terlambat = (int) ceil(
            ($sekarang - $batas) / 3600
        );
    }

    $harga_per_jam = (float) $item["harga_sewa"];
    $jumlah_denda = $terlambat * $harga_per_jam;

    // 4. Kunci dan periksa data deposit
    $stmt = mysqli_prepare($conn, "
        SELECT
            id_deposit,
            jumlah_deposit,
            jumlah_dikembalikan,
            status,
            tanggal_pengembalian
        FROM deposits
        WHERE id_booking_item = ?
        LIMIT 1
        FOR UPDATE
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $id_booking_item);
    mysqli_stmt_execute($stmt);

    $deposit = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (
        (float) $item["deposit"] > 0 &&
        !$deposit
    ) {
        throw new Exception("Data deposit untuk sepeda ini tidak ditemukan.");
    }

    if (
        $deposit &&
        (
            $deposit["status"] !== "ditahan" ||
            !empty($deposit["tanggal_pengembalian"])
        )
    ) {
        throw new Exception(
            "Deposit sudah diproses atau sedang ditahan. Periksa data deposit terlebih dahulu."
        );
    }

    // 5. Simpan data pengembalian
    $stmt = mysqli_prepare($conn, "
        INSERT INTO returns (
            id_booking_item,
            id_karyawan,
            waktu_pengembalian,
            kondisi_sepeda,
            keterlambatan_jam,
            catatan
        )
        VALUES (?, ?, NOW(), ?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iisis",
        $id_booking_item,
        $id_karyawan,
        $kondisi,
        $terlambat,
        $catatan
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    $id_return = mysqli_insert_id($conn);
    mysqli_stmt_close($stmt);

    // 6. Simpan denda keterlambatan jika ada
    if ($jumlah_denda > 0) {
        $jenis_denda = "keterlambatan";
        $status_denda = "belum_dibayar";

        $keterangan = "Keterlambatan " .
            $terlambat . " jam. Total denda Rp " .
            number_format($jumlah_denda, 0, ",", ".");

        $stmt = mysqli_prepare($conn, "
            INSERT INTO fines (
                id_return,
                jenis_denda,
                jumlah_denda,
                keterangan,
                status_pembayaran
            )
            VALUES (?, ?, ?, ?, ?)
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "isdss",
            $id_return,
            $jenis_denda,
            $jumlah_denda,
            $keterangan,
            $status_denda
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // 7. Perbarui kondisi dan status sepeda
    if ($kondisi === "baik") {
        $kondisi_database = "baik";
        $status_sepeda = "tersedia";
    } elseif ($kondisi === "rusak") {
        $kondisi_database = "rusak";
        $status_sepeda = "nonaktif";
    } else {
        $kondisi_database = "perawatan";
        $status_sepeda = "nonaktif";
    }

    $stmt = mysqli_prepare($conn, "
        UPDATE bikes
        SET
            kondisi = ?,
            status = ?
        WHERE id_sepeda = ?
          AND status = 'disewa'
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ssi",
        $kondisi_database,
        $status_sepeda,
        $item["id_sepeda"]
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    if (mysqli_stmt_affected_rows($stmt) !== 1) {
        throw new Exception("Status sepeda gagal diperbarui.");
    }

    mysqli_stmt_close($stmt);

    // 8. Proses deposit
    if ($deposit) {
        $jumlah_deposit = (float) $deposit["jumlah_deposit"];

        if ($kondisi !== "baik") {
            // Deposit ditahan jika sepeda rusak/perlu perawatan
            $dikembalikan = 0;
            $status_deposit = "ditahan";

            $ket_deposit =
                "Deposit ditahan karena kondisi sepeda: " .
                $kondisi .
                ". Menunggu pemeriksaan dan keputusan admin.";

        } else {
            // Deposit dipakai untuk membayar denda keterlambatan
            $potongan = min($jumlah_deposit, $jumlah_denda);

            $dikembalikan = $jumlah_deposit - $potongan;

            $status_deposit = ($potongan > 0)
                ? "dipotong"
                : "dikembalikan";

            if ($potongan > 0) {
                $ket_deposit =
                    "Deposit dipotong Rp " .
                    number_format($potongan, 0, ",", ".") .
                    " untuk membayar denda keterlambatan.";

                if ($jumlah_denda <= $jumlah_deposit) {
                    // Denda lunas dari deposit
                    $stmt = mysqli_prepare($conn, "
                        UPDATE fines
                        SET
                            status_pembayaran = 'dipotong_deposit',
                            tanggal_pembayaran = NOW(),
                            keterangan = CONCAT(
                                COALESCE(keterangan, ''),
                                ' Denda dilunasi melalui potongan deposit.'
                            )
                        WHERE id_return = ?
                          AND jenis_denda = 'keterlambatan'
                    ");

                    if (!$stmt) {
                        throw new Exception(mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param($stmt, "i", $id_return);

                } else {
                    // Deposit hanya membayar sebagian denda
                    $sisa_denda = $jumlah_denda - $jumlah_deposit;

                    $potongan_teks = number_format(
                        $jumlah_deposit,
                        0,
                        ",",
                        "."
                    );

                    $stmt = mysqli_prepare($conn, "
                        UPDATE fines
                        SET
                            jumlah_denda = ?,
                            keterangan = CONCAT(
                                COALESCE(keterangan, ''),
                                ' Sebesar Rp ',
                                ?,
                                ' telah dipotong dari deposit. Sisa denda masih harus dibayar.'
                            )
                        WHERE id_return = ?
                          AND jenis_denda = 'keterlambatan'
                    ");

                    if (!$stmt) {
                        throw new Exception(mysqli_error($conn));
                    }

                    mysqli_stmt_bind_param(
                        $stmt,
                        "dsi",
                        $sisa_denda,
                        $potongan_teks,
                        $id_return
                    );
                }

                if (!mysqli_stmt_execute($stmt)) {
                    throw new Exception(mysqli_stmt_error($stmt));
                }

                mysqli_stmt_close($stmt);

            } else {
                $ket_deposit = "Deposit dikembalikan penuh.";
            }
        }

        $stmt = mysqli_prepare($conn, "
            UPDATE deposits
            SET
                jumlah_dikembalikan = ?,
                status = ?,
                tanggal_pengembalian = NOW(),
                keterangan = ?
            WHERE id_deposit = ?
              AND status = 'ditahan'
              AND tanggal_pengembalian IS NULL
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "dssi",
            $dikembalikan,
            $status_deposit,
            $ket_deposit,
            $deposit["id_deposit"]
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        if (mysqli_stmt_affected_rows($stmt) !== 1) {
            throw new Exception("Data deposit gagal diperbarui.");
        }

        mysqli_stmt_close($stmt);
    }

    // 9. Periksa apakah seluruh sepeda dalam booking sudah kembali
    $stmt = mysqli_prepare($conn, "
        SELECT
            COUNT(*) AS total,
            COUNT(r.id_return) AS selesai
        FROM booking_items bi
        LEFT JOIN returns r
            ON bi.id_booking_item = r.id_booking_item
        WHERE bi.id_booking = ?
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param($stmt, "i", $item["id_booking"]);
    mysqli_stmt_execute($stmt);

    $data_total = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);

    if (
        (int) $data_total["total"] > 0 &&
        (int) $data_total["total"] === (int) $data_total["selesai"]
    ) {
        $stmt = mysqli_prepare($conn, "
            UPDATE bookings
            SET status = 'selesai'
            WHERE id_booking = ?
              AND status = 'berlangsung'
        ");

        if (!$stmt) {
            throw new Exception(mysqli_error($conn));
        }

        mysqli_stmt_bind_param(
            $stmt,
            "i",
            $item["id_booking"]
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception(mysqli_stmt_error($stmt));
        }

        mysqli_stmt_close($stmt);
    }

    // 10. Catat aktivitas karyawan
    $aktivitas = "Pengembalian sepeda";

    $detail = "Pengembalian booking item ID " .
        $id_booking_item .
        " berhasil diproses. Kondisi: " .
        $kondisi .
        ". Keterlambatan: " .
        $terlambat .
        " jam.";

    $stmt = mysqli_prepare($conn, "
        INSERT INTO activity_logs (
            id_user,
            aktivitas,
            detail
        )
        VALUES (?, ?, ?)
    ");

    if (!$stmt) {
        throw new Exception(mysqli_error($conn));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "iss",
        $id_user,
        $aktivitas,
        $detail
    );

    if (!mysqli_stmt_execute($stmt)) {
        throw new Exception(mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    // 11. Simpan seluruh perubahan
    mysqli_commit($conn);

    header("Location: ../karyawan/pengembalian.php?status=berhasil");
    exit;

} catch (Throwable $e) {
    mysqli_rollback($conn);

    die(
        "Pengembalian gagal: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, "UTF-8")
    );
}
