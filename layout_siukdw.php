<?php
// layout_siukdw.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";

if (function_exists('init_session')) {
    init_session();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function siukdw_require_login(): void
{
    if (function_exists('require_login')) {
        require_login();
        return;
    }
    if (empty($_SESSION['role'])) {
        header("Location: login.php");
        exit();
    }
}

function siukdw_role(): string
{
    if (function_exists('current_role')) {
        return strtolower(trim((string)current_role()));
    }
    return strtolower(trim((string)($_SESSION['role'] ?? '')));
}

function siukdw_role_label(string $role): string
{
    $map = [
        'biro'      => 'Biro Akademik',
        'dosen'     => 'Dosen',
        'mahasiswa' => 'Mahasiswa',
    ];
    return $map[$role] ?? strtoupper($role);
}

function siukdw_render_header(string $pageTitle): void
{
    $role = siukdw_role();
    $roleLabel = siukdw_role_label($role);
    $namaUser = (string)($_SESSION['nama'] ?? $_SESSION['username'] ?? 'Pengguna');
    ?>
<!doctype html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/2.1.8/css/dataTables.dataTables.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body class="bg-light">
    <div class="container-fluid">
        <!-- HEADER KEPALA -->
        <div class="row">
            <div class="col-md-12 bg-primary text-white py-3 px-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="mb-0 fw-bold">Sistem Informasi Akademik (SIUKDW)</h5>
                    <small class="text-white-50">
                        Pengguna: <strong><?= htmlspecialchars($namaUser, ENT_QUOTES, 'UTF-8') ?></strong>
                        (<?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>)
                    </small>
                </div>
                <a href="logout.php" class="btn btn-outline-light btn-sm fw-semibold">Logout</a>
            </div>
        </div>

        <!-- BODY -->
        <div class="row">
    <?php
}

function siukdw_render_sidebar(string $activeMenu): void
{
    $role = siukdw_role();

    $btnClass = static function (string $menuKey) use ($activeMenu): string {
        return $activeMenu === $menuKey
            ? 'btn btn-primary px-4 py-2 text-start'
            : 'btn btn-outline-primary px-4 py-2 text-start';
    };
    ?>
            <!-- KOLOM NAVIGASI MENU -->
            <div class="col-md-2 min-vh-100 border bg-light">
                <div class="d-flex align-items-start mt-4">
                    <div class="nav flex-column nav-pills w-100 gap-1" id="v-pills-tab" role="tablist"
                        aria-orientation="vertical">
                        <button type="button" onclick="window.location.href='home.php'"
                            class="<?= $btnClass('home') ?>" style="border: none; box-shadow: none;">
                            Home
                        </button>

                        <?php if ($role === 'biro'): ?>
                            <button type="button" onclick="window.location.href='mahasiswa.php'"
                                class="<?= $btnClass('mahasiswa') ?>" style="border: none; box-shadow: none;">
                                Mahasiswa
                            </button>
                            <button type="button" onclick="window.location.href='registrasi.php'"
                                class="<?= $btnClass('registrasi') ?>" style="border: none; box-shadow: none;">
                                Registrasi
                            </button>
                        <?php endif; ?>

                        <?php if ($role === 'dosen'): ?>
                            <button type="button" onclick="window.location.href='matakuliah.php'"
                                class="<?= $btnClass('matakuliah') ?>" style="border: none; box-shadow: none;">
                                Mata Kuliah
                            </button>
                            <button type="button" onclick="window.location.href='dosen.php'"
                                class="<?= $btnClass('dosen') ?>" style="border: none; box-shadow: none;">
                                Dosen
                            </button>
                            <button type="button" onclick="window.location.href='jadwal.php'"
                                class="<?= $btnClass('jadwal') ?>" style="border: none; box-shadow: none;">
                                Jadwal
                            </button>
                            <button type="button" onclick="window.location.href='krsKhs.php'"
                                class="<?= $btnClass('krskhs') ?>" style="border: none; box-shadow: none;">
                                KRS/KHS
                            </button>
                        <?php endif; ?>

                        <?php if ($role === 'mahasiswa'): ?>
                            <button type="button" onclick="window.location.href='registrasi.php'"
                                class="<?= $btnClass('registrasi') ?>" style="border: none; box-shadow: none;">
                                Registrasi
                            </button>
                            <button type="button" onclick="window.location.href='krsKhs.php'"
                                class="<?= $btnClass('krskhs') ?>" style="border: none; box-shadow: none;">
                                Lihat KRS
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
    <?php
}

function siukdw_render_footer(string $tableId = '', string $deleteClass = ''): void
{
    ?>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.1.8/js/dataTables.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            <?php if ($tableId !== ''): ?>
            const tbl = document.getElementById('<?= htmlspecialchars($tableId, ENT_QUOTES, 'UTF-8') ?>');
            if (tbl && typeof DataTable !== 'undefined') {
                new DataTable(tbl);
            }
            <?php endif; ?>

            <?php if ($deleteClass !== ''): ?>
            document.addEventListener('click', function (e) {
                const targetEl = e.target instanceof Element ? e.target : e.target.parentElement;
                const link = targetEl ? targetEl.closest('.<?= htmlspecialchars($deleteClass, ENT_QUOTES, 'UTF-8') ?>') : null;
                if (!link) return;
                e.preventDefault();

                const label = link.dataset.label || 'data ini';
                const urlHapus = link.getAttribute('href');
                if (!urlHapus) return;

                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        title: 'Yakin ingin menghapus?',
                        text: `Data "${label}" akan dihapus.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#dc3545',
                        cancelButtonColor: '#6c757d',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = urlHapus;
                        }
                    });
                } else if (confirm(`Yakin ingin menghapus "${label}"?`)) {
                    window.location.href = urlHapus;
                }
            });
            <?php endif; ?>

            const params = new URLSearchParams(window.location.search);
            const status = params.get('status') || params.get('msg');
            const kodeMk = params.get('kodeMk') || '';

            const pesanSukses = {
                added: 'Data berhasil ditambahkan.',
                updated: 'Data berhasil diperbarui.',
                deleted: 'Data berhasil dihapus.'
            };

            if (status && pesanSukses[status] && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'success',
                    title: 'Berhasil!',
                    text: pesanSukses[status],
                    timer: 2000,
                    showConfirmButton: false
                });
                window.history.replaceState({}, document.title, window.location.pathname);
            } else if (status === 'in_use' && typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'warning',
                    title: 'Tidak Dapat Dihapus',
                    text: `Data ${kodeMk ? '(' + kodeMk + ') ' : ''}masih digunakan pada tabel relasi lain.`,
                    confirmButtonColor: '#004085'
                });
                window.history.replaceState({}, document.title, window.location.pathname);
            }
        });
    </script>
</body>

</html>
    <?php
}