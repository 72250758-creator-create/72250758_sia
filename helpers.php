<?php
//helpers.php
declare(strict_types=1);

/**
 * Memulai sesi secara aman jika belum berjalan
 */
function init_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            //untuk mengamankan session
            'lifetime' => 0, // Hancur saat browser ditutup
            'path' => '/',
            'httponly' => true, // Mencegah akses cookie via JavaScript (Mitigasi XSS)
            'samesite' => 'Lax' // Proteksi dari serangan CSRF
        ]);
        session_start(); //untuk memulai sesi. wajib ada untuk memulai session
    }
}

/**
 * Mencegah serangan Session Fixation dengan meregenerasi ID Sesi saat login
 * fungsi untuk membuat sesi
 */
function regenerate_user_session(array $userData): void {
    init_session(); //inisialitation session/ memulai session.
    session_regenerate_id(true); //session itu data yang dibuat yang nantinya muncul di server
    //membuat session harus menggunakan global variabel session
    //session digunakan untuk merekam pengguna yang login
    $_SESSION['is_logged_in'] = true;
    $_SESSION['user_id'] = $userData['id_pengguna'];
    $_SESSION['username'] = $userData['username'];
    $_SESSION['nama'] = $userData['nama_lengkap'];
    $_SESSION['role'] = $userData['role'];
    $_SESSION['last_login'] = time();
}

/**
 * Membersihkan input teks dari karakter berbahaya (Pencegahan XSS & Whitespace)
 */
function sanitize_input(string $data): string {
    $data = trim($data);
    $data = stripslashes($data);
    return htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
}

function sanitize_input_dosen(string $data): string
{
    // 1. Hapus spasi di awal/akhir dan tag HTML/PHP yang berbahaya
    $clean = strip_tags(trim($data));

    // 2. Rapikan spasi ganda di tengah menjadi satu spasi
    $clean = preg_replace('/\s+/u', ' ', $clean) ?? $clean;

    // 3. Ubah karakter khusus HTML menjadi entitas aman (menjaga koma, titik, spasi, dan aksen UTF-8)
    return htmlspecialchars($clean, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Memastikan pengguna sudah login
 */
function check_auth(): void {
    init_session();
    if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
        header("Location: login.php?status=unauthorized");
        exit();
    }
}

/**
 * Memastikan pengguna memiliki peran tertentu yang diizinkan (Middleware RBAC)
 */
function check_role(array $allowedRoles): void {
    check_auth();
    if (!in_array($_SESSION['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo "<h1 style='color:red; text-align:center; margin-top:50px;'>403 Akses Ditolak!</h1>";
        echo "<p style='text-align:center;'>Anda tidak memiliki izin untuk mengakses halaman ini.</p>";
        echo "<p style='text-align:center;'><a href='index.php'>Kembali ke Beranda</a></p>";
        exit();
    }
}

/**
 * Validasi format NIM (harus 8 digit angka)
 */
function validate_nim(string $nim): bool {
    return preg_match('/^[0-9]{8}$/', $nim) === 1;
}

function validate_nik(string $nik): bool
{
    $nik = trim($nik);
    return preg_match('/^[A-Za-z0-9]{7}$/u', $nik) === 1;
}
function validate_kode(string $kodeMk): bool
{
    $kodeMk = trim($kodeMk);
    return preg_match('/^[A-Za-z0-9]{6}$/u', $kodeMk) === 1;
}


/**
 * Memformat timestamp database menjadi format tanggal Indonesia
 */
function format_tanggal_indo(?string $datetime): string {
    if (empty($datetime)) return '-';
    return date('d-m-Y H:i', strtotime($datetime));
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_login(): void
{
    if (empty($_SESSION['role'])) {
        header("Location: login.php?error=unauthorized");
        exit();
    }
}

function require_role(array $allowedRoles): void
{
    require_login();
    $role = strtolower(trim((string)($_SESSION['role'] ?? '')));
    $allowedLower = array_map('strtolower', $allowedRoles);

    if (!in_array($role, $allowedLower, true)) {
        http_response_code(403);
        die("Akses ditolak: Anda tidak memiliki hak akses untuk halaman ini.");
    }
}

function current_role(): string
{
    return strtolower(trim((string)($_SESSION['role'] ?? '')));
}