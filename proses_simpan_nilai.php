<?php
// proses_simpan_nilai.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: krsKhs.php");
    exit();
}

$nilaiDiizinkan = ['', '-', 'A', 'A-', 'B+', 'B', 'B-', 'C+', 'C', 'D', 'E'];
$nilaiBarisMap  = $_POST['nilai_baris'] ?? [];
$nilaiMapLegacy = $_POST['nilai'] ?? [];

$targetItems = [];

// Mode 1: Klik tombol SIMPAN NILAI pada baris tertentu
if (isset($_POST['simpan_id_krs']) && ctype_digit((string)$_POST['simpan_id_krs'])) {
    $idTarget = (int)$_POST['simpan_id_krs'];
    $idStr    = (string)$idTarget;

    if (is_array($nilaiBarisMap) && array_key_exists($idTarget, $nilaiBarisMap)) {
        $rawNilai = $nilaiBarisMap[$idTarget];
    } elseif (is_array($nilaiBarisMap) && array_key_exists($idStr, $nilaiBarisMap)) {
        $rawNilai = $nilaiBarisMap[$idStr];
    } elseif (is_array($nilaiMapLegacy) && array_key_exists($idTarget, $nilaiMapLegacy)) {
        $rawNilai = $nilaiMapLegacy[$idTarget];
    } else {
        die("Error: Nilai pada ID KRS #{$idTarget} tidak terkirim.");
    }

    $targetItems[$idTarget] = (string)$rawNilai;
} elseif (!empty($_POST['id_krs']) && is_array($_POST['id_krs'])) {
    // Mode 2: Simpan massal
    foreach ($_POST['id_krs'] as $rawId) {
        $idStr = trim((string)$rawId);
        if ($idStr === '' || !ctype_digit($idStr)) {
            continue;
        }
        $idInt = (int)$idStr;
        $rawNilai = $nilaiMapLegacy[$idInt] ?? ($nilaiMapLegacy[$idStr] ?? ($nilaiBarisMap[$idInt] ?? ''));
        $targetItems[$idInt] = (string)$rawNilai;
    }
}

if (empty($targetItems)) {
    die("Error: Data nilai tidak ditemukan untuk disimpan!");
}

$koneksi->begin_transaction();

try {
    $stmt = $koneksi->prepare("UPDATE krskhs SET nilai = ? WHERE idKrs = ?");
    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan query update nilai: " . $koneksi->error);
    }

    foreach ($targetItems as $idKrs => $rawNilai) {
        $nilaiBaru = strtoupper(trim($rawNilai));
        if (!in_array($nilaiBaru, $nilaiDiizinkan, true)) {
            throw new RuntimeException("Nilai '{$nilaiBaru}' tidak valid pada ID KRS #{$idKrs}.");
        }

        $nilaiSimpan = ($nilaiBaru === '' || $nilaiBaru === '-') ? null : $nilaiBaru;
        $stmt->bind_param("si", $nilaiSimpan, $idKrs);
        if (!$stmt->execute()) {
            throw new RuntimeException("Gagal memperbarui nilai ID KRS #{$idKrs}: " . $stmt->error);
        }
    }

    $stmt->close();
    $koneksi->commit();
    $koneksi->close();

    header("Location: krsKhs.php?status=nilai_saved");
    exit();
} catch (Throwable $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        try {
            $koneksi->rollback();
        } catch (Throwable $ignored) {
        }
        $koneksi->close();
    }
    die("Error simpan nilai: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}