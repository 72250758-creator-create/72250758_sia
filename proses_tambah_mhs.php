<?php
// proses_tambah_mhs.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";

if (function_exists('require_role')) {
    require_role(['biro']);
}

if ($_SERVER["REQUEST_METHOD"] !== "POST" || !isset($_POST['btn_daftar'])) {
    header("Location: tambah_mahasiswa.php");
    exit();
}

// 1. Tangkap & sanitasi input teks
$nimRaw = trim((string)($_POST['nim'] ?? ''));
$nama   = function_exists('sanitize_input')
    ? (string)sanitize_input($_POST['nama'] ?? '')
    : trim((string)($_POST['nama'] ?? ''));
$kota   = function_exists('sanitize_input')
    ? (string)sanitize_input($_POST['kota'] ?? '')
    : trim((string)($_POST['kota'] ?? ''));

$validNim = function_exists('validate_nim')
    ? validate_nim($nimRaw)
    : (preg_match('/^\d{8}$/', $nimRaw) === 1);

if (!$validNim || $nama === '' || $kota === '') {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $koneksi->close();
    }
    die("Error: Pastikan NIM (8 digit), Nama, dan Kota terisi dengan benar!");
}

try {
    // 2. Cek apakah NIM sudah terdaftar sebelum INSERT
    $stmtCek = $koneksi->prepare("SELECT nim FROM mahasiswa WHERE nim = ? LIMIT 1");
    if (!$stmtCek) {
        throw new RuntimeException("Gagal menyiapkan query pengecekan NIM: " . $koneksi->error);
    }
    $stmtCek->bind_param("s", $nimRaw);
    $stmtCek->execute();
    $resCek = $stmtCek->get_result();
    $sudahAda = ($resCek && $resCek->num_rows > 0);
    $stmtCek->close();

    if ($sudahAda) {
        $koneksi->close();
        header("Location: tambah_mahasiswa.php?error=duplicate&nim=" . urlencode($nimRaw));
        exit();
    }

    // 3. Simpan ke Database menggunakan Prepared Statement
    $sql = "INSERT INTO mahasiswa (nim, nama, kota) VALUES (?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan query simpan mahasiswa: " . $koneksi->error);
    }

    $stmt->bind_param("sss", $nimRaw, $nama, $kota);
    $stmt->execute();
    $stmt->close();
    $koneksi->close();

    header("Location: mahasiswa.php?status=added");
    exit();
} catch (mysqli_sql_exception $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $koneksi->close();
    }

    // Kode 1062 = Duplicate entry untuk PRIMARY / UNIQUE key
    if ((int)$e->getCode() === 1062) {
        header("Location: tambah_mahasiswa.php?error=duplicate&nim=" . urlencode($nimRaw));
        exit();
    }

    die("Gagal menyimpan data ke database: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
} catch (Throwable $e) {
    if (isset($koneksi) && $koneksi instanceof mysqli) {
        $koneksi->close();
    }

    die("Terjadi kesalahan sistem: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}