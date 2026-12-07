<?php
// registrasi_auth.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";

function get_session_nim(mysqli $koneksi): string
{
    $nim = trim((string)(
        $_SESSION['nim']
        ?? $_SESSION['user_nim']
        ?? ''
    ));

    if ($nim !== '') {
        $_SESSION['nim'] = $nim;
        return $nim;
    }

    // Fallback: cocokkan nama lengkap / nama akun ke kolom mahasiswa.nama
    $namaSesi = trim((string)(
        $_SESSION['nama']
        ?? $_SESSION['nama_lengkap']
        ?? $_SESSION['username']
        ?? ''
    ));

    if ($namaSesi === '') {
        return '';
    }

    // 1. Cek kecocokan nama lengkap persis (case-insensitive & trim spasi)
    $stmtExact = $koneksi->prepare(
        "SELECT nim, nama FROM mahasiswa WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 2"
    );
    if ($stmtExact) {
        $stmtExact->bind_param("s", $namaSesi);
        $stmtExact->execute();
        $resExact = $stmtExact->get_result();
        $matches = $resExact ? $resExact->fetch_all(MYSQLI_ASSOC) : [];
        $stmtExact->close();

        if (count($matches) === 1) {
            $nimKetemu = trim((string)($matches[0]['nim'] ?? ''));
            if ($nimKetemu !== '') {
                $_SESSION['nim'] = $nimKetemu;
                return $nimKetemu;
            }
        } elseif (count($matches) > 1) {
            die("Error: Ditemukan lebih dari satu mahasiswa dengan nama lengkap '" . htmlspecialchars($namaSesi, ENT_QUOTES, 'UTF-8') . "'. Hubungi admin untuk memastikan NIM sesi.");
        }
    }

    return '';
}

function resolve_actor_registrasi(): array
{
    global $koneksi;
    require_role(['biro', 'mahasiswa']);

    $role = (string)current_role();
    $nimSession = '';

    if ($role === 'mahasiswa') {
        $nimSession = get_session_nim($koneksi);
        if ($nimSession === '') {
            die("Error: Data mahasiswa untuk akun '" . htmlspecialchars((string)($_SESSION['nama'] ?? $_SESSION['username'] ?? '-'), ENT_QUOTES, 'UTF-8') . "' belum cocok dengan nama lengkap di tabel mahasiswa.");
        }
    }

    return [$role, $nimSession];
}

function ambil_registrasi_terotorisasi(mysqli $koneksi, string $noReg, string $role, string $nimSession): ?array
{
    $stmt = $koneksi->prepare("SELECT noReg, tanggal, nim FROM registrasi WHERE noReg = ?");
    if (!$stmt) {
        throw new RuntimeException("Gagal menyiapkan query registrasi: " . $koneksi->error);
    }
    $stmt->bind_param("s", $noReg);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();

    if (!$row) {
        return null;
    }

    if ($role === 'mahasiswa' && (string)($row['nim'] ?? '') !== $nimSession) {
        http_response_code(403);
        die("Error: Anda tidak berhak mengakses atau mengubah data registrasi milik mahasiswa lain.");
    }

    return $row;
}