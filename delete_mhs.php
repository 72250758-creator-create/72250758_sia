<?php
// delete_mhs.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['biro']);

if (!isset($_GET['nim']) || trim((string)$_GET['nim']) === '') {
    header("Location: mahasiswa.php?status=invalid");
    exit();
}

$nim = trim((string)$_GET['nim']);

try {
    // 1. Cek apakah mahasiswa masih memiliki data registrasi
    $stmtCek = $koneksi->prepare("SELECT COUNT(*) AS jml FROM registrasi WHERE nim = ?");
    if (!$stmtCek) {
        throw new RuntimeException("Gagal menyiapkan query pengecekan registrasi: " . $koneksi->error);
    }
    $stmtCek->bind_param("s", $nim);
    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $rowCek = $resCek->fetch_assoc();
    $stmtCek->close();

    if ((int)($rowCek['jml'] ?? 0) > 0) {
        $koneksi->close();
        header("Location: mahasiswa.php?status=has_reg&nim=" . urlencode($nim));
        exit();
    }

    // 2. Hapus data mahasiswa jika belum punya relasi registrasi
    $stmtDel = $koneksi->prepare("DELETE FROM mahasiswa WHERE nim = ?");
    if (!$stmtDel) {
        throw new RuntimeException("Gagal menyiapkan query hapus mahasiswa: " . $koneksi->error);
    }
    $stmtDel->bind_param("s", $nim);
    $stmtDel->execute();
    $terhapus = $stmtDel->affected_rows;
    $stmtDel->close();
    $koneksi->close();

    if ($terhapus > 0) {
        header("Location: mahasiswa.php?status=deleted");
    } else {
        header("Location: mahasiswa.php?status=not_found");
    }
    exit();
} catch (mysqli_sql_exception $e) {
    if ($koneksi) {
        $koneksi->close();
    }
    // Kode 1451 = Cannot delete or update a parent row: a foreign key constraint fails
    if ((int)$e->getCode() === 1451) {
        header("Location: mahasiswa.php?status=has_reg&nim=" . urlencode($nim));
        exit();
    }
    die("Error database saat menghapus mahasiswa: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $e) {
    if ($koneksi) {
        $koneksi->close();
    }
    die("Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}