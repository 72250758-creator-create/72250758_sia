<?php
// proses_tambah_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_role(['dosen']);

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_simpan_jadwal'])) {
    header("Location: tambah_jadwal.php");
    exit();
}

$hari = trim((string) ($_POST['hari'] ?? ''));
$waktu = trim((string) ($_POST['waktu'] ?? ''));
$kodeMk = strtoupper(trim((string) ($_POST['kodeMk'] ?? '')));
$grup = strtoupper(trim((string) ($_POST['grup'] ?? 'A')));
$nik = trim((string) ($_POST['nik'] ?? ''));
$ruang = trim((string) ($_POST['ruang'] ?? ''));

if ($hari === '' || $waktu === '' || $kodeMk === '' || $grup === '' || $nik === '' || $ruang === '') {
    die("Error: Semua field jadwal wajib diisi!");
}

$sql = "INSERT INTO jadwal (hari, waktu, kodeMk, grup, nik, ruang) VALUES (?, ?, ?, ?, ?, ?)";
$stmt = $koneksi->prepare($sql);
if (!$stmt) {
    die("Error prepare query: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
}

$stmt->bind_param("ssssss", $hari, $waktu, $kodeMk, $grup, $nik, $ruang);

if ($stmt->execute()) {
    $stmt->close();
    $koneksi->close();
    header("Location: jadwal.php?status=added");
    exit();
} else {
    $err = $stmt->error;
    $stmt->close();
    $koneksi->close();
    die("Gagal menyimpan jadwal: " . htmlspecialchars($err, ENT_QUOTES, 'UTF-8'));
}