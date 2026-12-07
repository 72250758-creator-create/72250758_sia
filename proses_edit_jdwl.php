<?php
// proses_edit_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_edit_jadwal'])) {
    header("Location: jadwal.php");
    exit();
}

$jadwalIdRaw = trim((string)($_POST['jadwalId'] ?? ''));
$hariRaw     = trim((string)($_POST['hari'] ?? ''));
$waktuRaw    = trim((string)($_POST['waktu'] ?? ''));
$kodeMkRaw   = strtoupper(trim((string)($_POST['kodeMk'] ?? '')));
$grupRaw     = strtoupper(trim((string)($_POST['grup'] ?? '')));
$nikRaw      = trim((string)($_POST['nik'] ?? ''));
$ruangRaw    = trim((string)($_POST['ruang'] ?? ''));

if ($jadwalIdRaw === '' || !ctype_digit($jadwalIdRaw)) {
    die("Error: ID jadwal tidak valid!");
}
$jadwalId = (int)$jadwalIdRaw;

$hari  = function_exists('sanitize_input') ? sanitize_input($hariRaw) : $hariRaw;
$waktu = function_exists('sanitize_input') ? sanitize_input($waktuRaw) : $waktuRaw;
$grup  = function_exists('sanitize_input') ? sanitize_input($grupRaw) : $grupRaw;
$ruang = function_exists('sanitize_input') ? sanitize_input($ruangRaw) : $ruangRaw;

if ($hari === '' || $waktu === '' || $kodeMkRaw === '' || $grup === '' || $nikRaw === '' || $ruang === '') {
    die("Error: Semua field jadwal wajib diisi dengan benar!");
}

// Pastikan record jadwal ada sebelum di-update
$stmtCek = $koneksi->prepare("SELECT jadwalId FROM jadwal WHERE jadwalId = ?");
if (!$stmtCek) {
    die("Error prepare cek jadwal: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}
$stmtCek->bind_param("i", $jadwalId);
$stmtCek->execute();
$resCek = $stmtCek->get_result();

if ($resCek->num_rows === 0) {
    $stmtCek->close();
    $koneksi->close();
    die("Error: Data jadwal tidak ditemukan!");
}
$stmtCek->close();

// Update data jadwal menggunakan Prepared Statement
$sql = "UPDATE jadwal
        SET hari = ?, waktu = ?, kodeMk = ?, grup = ?, nik = ?, ruang = ?
        WHERE jadwalId = ?";
$stmtUpdate = $koneksi->prepare($sql);
if (!$stmtUpdate) {
    die("Error prepare update jadwal: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}

// 6 kolom string (ssssss) + 1 integer WHERE jadwalId (i) => "ssssssi"
$stmtUpdate->bind_param("ssssssi", $hari, $waktu, $kodeMkRaw, $grup, $nikRaw, $ruang, $jadwalId);

if ($stmtUpdate->execute()) {
    $stmtUpdate->close();
    $koneksi->close();
    header("Location: jadwal.php?status=updated");
    exit();
} else {
    $errorMsg = $stmtUpdate->error;
    $stmtUpdate->close();
    $koneksi->close();
    die("Gagal memperbarui data jadwal: " . htmlspecialchars($errorMsg, ENT_QUOTES, 'UTF-8'));
}