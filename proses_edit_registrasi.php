<?php
// proses_edit_registrasi.php
declare(strict_types=1);

require_once "koneksi.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_edit_reg'])) {
    header("Location: registrasi.php");
    exit();
}

$noRegRaw = trim((string)($_POST['noReg'] ?? ''));
$nim      = trim((string)($_POST['nim'] ?? ''));
$tanggal  = trim((string)($_POST['tanggal'] ?? ''));
$jadwalIdsRaw = $_POST['jadwal_ids'] ?? [];

if ($noRegRaw === '' || !ctype_digit($noRegRaw) || $nim === '' || $tanggal === '') {
    die("Error: Data registrasi tidak lengkap atau tidak valid!");
}

$noReg = (int)$noRegRaw;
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
    // 1. Update data registrasi
    $stmtUpd = $koneksi->prepare("UPDATE registrasi SET tanggal = ?, nim = ? WHERE noReg = ?");
    if (!$stmtUpd) {
        throw new RuntimeException("Gagal prepare update registrasi: " . $koneksi->error);
    }
    $stmtUpd->bind_param("ssi", $tanggal, $nim, $noReg);
    if (!$stmtUpd->execute()) {
        throw new RuntimeException("Gagal memperbarui registrasi: " . $stmtUpd->error);
    }
    $stmtUpd->close();

    // 2. Simpan nilai lama agar tidak hilang untuk jadwal yang tetap dipilih
    $nilaiLama = [];
    $stmtAmbil = $koneksi->prepare("SELECT jadwalId, nilai FROM krskhs WHERE noReg = ?");
    $stmtAmbil->bind_param("i", $noReg);
    $stmtAmbil->execute();
    $resAmbil = $stmtAmbil->get_result();
    while ($rowK = $resAmbil->fetch_assoc()) {
        $nilaiLama[(int)$rowK['jadwalId']] = (string)($rowK['nilai'] ?? 'A');
    }
    $stmtAmbil->close();

    // 3. Sinkronisasi detail krskhs untuk noReg ini
    $stmtDelKrs = $koneksi->prepare("DELETE FROM krskhs WHERE noReg = ?");
    $stmtDelKrs->bind_param("i", $noReg);
    if (!$stmtDelKrs->execute()) {
        throw new RuntimeException("Gagal menyegarkan item KRS: " . $stmtDelKrs->error);
    }
    $stmtDelKrs->close();

    if (!empty($jadwalIds)) {
        $stmtInsKrs = $koneksi->prepare("INSERT INTO krskhs (noReg, jadwalId, nilai) VALUES (?, ?, ?)");
        if (!$stmtInsKrs) {
            throw new RuntimeException("Gagal prepare insert KRS: " . $koneksi->error);
        }
        foreach ($jadwalIds as $jid) {
            $nilaiSimpan = $nilaiLama[$jid] ?? 'A';
            $stmtInsKrs->bind_param("iis", $noReg, $jid, $nilaiSimpan);
            if (!$stmtInsKrs->execute()) {
                throw new RuntimeException("Gagal menyimpan item KRS: " . $stmtInsKrs->error);
            }
        }
        $stmtInsKrs->close();
    }

    $koneksi->commit();
    $koneksi->close();
    header("Location: registrasi.php?status=updated");
    exit();
} catch (Throwable $e) {
    $koneksi->rollback();
    $koneksi->close();
    die("Error update registrasi: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}