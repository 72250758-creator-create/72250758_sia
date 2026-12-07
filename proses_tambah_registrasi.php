<?php
// proses_tambah_registrasi.php
declare(strict_types=1);

require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_simpan_reg'])) {
    header("Location: tambah_registrasi.php");
    exit();
}

$nim     = trim((string)($_POST['nim'] ?? ''));
$tanggal = trim((string)($_POST['tanggal'] ?? ''));
$jadwalIdsRaw = $_POST['jadwal_ids'] ?? [];

if ($nim === '' || $tanggal === '') {
    die("Error: NIM dan Tanggal wajib diisi!");
}

$jadwalIds = [];
if (is_array($jadwalIdsRaw)) {
    foreach ($jadwalIdsRaw as $val) {
        if (ctype_digit((string)$val)) {
            $jadwalIds[] = (int)$val;
        }
    }
    $jadwalIds = array_values(array_unique($jadwalIds));
}

$koneksi->begin_transaction();

try {
    // 1. Insert ke tabel registrasi
    $stmtReg = $koneksi->prepare("INSERT INTO registrasi (tanggal, nim) VALUES (?, ?)");
    if (!$stmtReg) {
        throw new RuntimeException("Gagal prepare registrasi: " . $koneksi->error);
    }
    $stmtReg->bind_param("ss", $tanggal, $nim);
    if (!$stmtReg->execute()) {
        throw new RuntimeException("Gagal menyimpan registrasi: " . $stmtReg->error);
    }

    $noRegBaru = (int)$koneksi->insert_id;
    $stmtReg->close();

    // 2. Insert jadwal terpilih ke tabel krskhs (default nilai 'A' sesuai skema)
    if (!empty($jadwalIds)) {
        $stmtKrs = $koneksi->prepare("INSERT INTO krskhs (noReg, jadwalId, nilai) VALUES (?, ?, 'A')");
        if (!$stmtKrs) {
            throw new RuntimeException("Gagal prepare krskhs: " . $koneksi->error);
        }
        foreach ($jadwalIds as $jid) {
            $stmtKrs->bind_param("ii", $noRegBaru, $jid);
            if (!$stmtKrs->execute()) {
                throw new RuntimeException("Gagal menyimpan detail KRS: " . $stmtKrs->error);
            }
        }
        $stmtKrs->close();
    }

    $koneksi->commit();
    $koneksi->close();
    header("Location: registrasi.php?status=added");
    exit();
} catch (Throwable $e) {
    $koneksi->rollback();
    $koneksi->close();
    die("Error transaksi: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}