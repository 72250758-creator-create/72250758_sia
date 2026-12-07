<?php
// delete_mk.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";

if (function_exists('require_role')) {
    require_role(['dosen']);
}

if (!isset($_GET['kodeMk']) || trim((string) $_GET['kodeMk']) === '') {
    header("Location: matakuliah.php?status=invalid");
    exit();
}

$kodeMk = trim((string) $_GET['kodeMk']);

try {
    // Cek relasi di tabel jadwal dan krskhs sebelum DELETE
    $sqlCek = "SELECT
                    (SELECT COUNT(*) FROM jadwal WHERE TRIM(kodeMk) = ?) AS jmlJadwal,
                    (SELECT COUNT(*)
                     FROM krskhs k
                     INNER JOIN jadwal j ON k.jadwalId = j.jadwalId
                     WHERE TRIM(j.kodeMk) = ?) AS jmlKrs";

    $stmtCek = $koneksi->prepare($sqlCek);
    if (!$stmtCek) {
        throw new RuntimeException("Gagal menyiapkan query cek relasi: " . $koneksi->error);
    }

    $stmtCek->bind_param("ss", $kodeMk, $kodeMk);
    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $rowCek = $resCek ? $resCek->fetch_assoc() : ['jmlJadwal' => 0, 'jmlKrs' => 0];
    $stmtCek->close();

    $jmlJadwal = (int) ($rowCek['jmlJadwal'] ?? 0);
    $jmlKrs = (int) ($rowCek['jmlKrs'] ?? 0);

    if ($jmlJadwal > 0 || $jmlKrs > 0) {
        $koneksi->close();
        header("Location: matakuliah.php?status=in_use&kodeMk=" . urlencode($kodeMk));
        exit();
    }

    // Eksekusi hapus hanya jika tidak ada relasi aktif
    $stmtDel = $koneksi->prepare("DELETE FROM matakuliah WHERE TRIM(kodeMk) = ?");
    if (!$stmtDel) {
        throw new RuntimeException("Gagal menyiapkan query hapus matakuliah: " . $koneksi->error);
    }

    $stmtDel->bind_param("s", $kodeMk);
    $stmtDel->execute();
    $terhapus = $stmtDel->affected_rows;
    $stmtDel->close();
    $koneksi->close();

    if ($terhapus > 0) {
        header("Location: matakuliah.php?status=deleted");
    } else {
        header("Location: matakuliah.php?status=not_found");
    }
    exit();
} catch (mysqli_sql_exception $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $koneksi->close();
    }
    if ((int) $e->getCode() === 1451) {
        header("Location: matakuliah.php?status=in_use&kodeMk=" . urlencode($kodeMk));
        exit();
    }
    die("Error database: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $koneksi->close();
    }
    die("Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}