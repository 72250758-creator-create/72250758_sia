<?php
// home.php
declare(strict_types=1);

require_once "layout_siukdw.php";
siukdw_require_login();

$role = siukdw_role();
$roleLabel = siukdw_role_label($role);
$nimSesi = trim((string)($_SESSION['nim'] ?? ''));

$statMhs = (int)($koneksi->query("SELECT COUNT(*) AS c FROM mahasiswa")->fetch_assoc()['c'] ?? 0);
$statDosen = (int)($koneksi->query("SELECT COUNT(*) AS c FROM dosen")->fetch_assoc()['c'] ?? 0);
$statMk = (int)($koneksi->query("SELECT COUNT(*) AS c FROM matakuliah")->fetch_assoc()['c'] ?? 0);
$statJadwal = (int)($koneksi->query("SELECT COUNT(*) AS c FROM jadwal")->fetch_assoc()['c'] ?? 0);

if ($role === 'mahasiswa' && $nimSesi !== '') {
    $st = $koneksi->prepare("SELECT COUNT(*) AS c FROM registrasi WHERE nim = ?");
    $st->bind_param("s", $nimSesi);
    $st->execute();
    $statReg = (int)($st->get_result()->fetch_assoc()['c'] ?? 0);
    $st->close();
} else {
    $statReg = (int)($koneksi->query("SELECT COUNT(*) AS c FROM registrasi")->fetch_assoc()['c'] ?? 0);
}

siukdw_render_header("Home");
siukdw_render_sidebar("home");
?>
<div class="col-md-10 py-4 px-4">
    <div class="row g-3 mb-4">
        <?php if ($role === 'biro'): ?>
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Mahasiswa</div>
                        <div class="fs-4 fw-bold text-primary"><?= $statMhs ?></div>
                        <a href="mahasiswa.php" class="small text-decoration-none">Kelola Mahasiswa &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Registrasi</div>
                        <div class="fs-4 fw-bold text-success"><?= $statReg ?></div>
                        <a href="registrasi.php" class="small text-decoration-none">Kelola Registrasi &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Cetak Laporan PDF</div>
                        <div class="fs-6 fw-bold mt-1">Mahasiswa, Presensi &amp; Registrasi</div>
                        <a href="cetak_registrasi.php?mode=all" target="_blank" class="small text-decoration-none">Cetak PDF Registrasi &rarr;</a>
                    </div>
                </div>
            </div>
        <?php elseif ($role === 'dosen'): ?>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Mata Kuliah</div>
                        <div class="fs-4 fw-bold text-primary"><?= $statMk ?></div>
                        <a href="matakuliah.php" class="small text-decoration-none">CRUD &amp; PDF MK &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Dosen</div>
                        <div class="fs-4 fw-bold text-success"><?= $statDosen ?></div>
                        <a href="dosen.php" class="small text-decoration-none">CRUD &amp; PDF Dosen &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Jadwal</div>
                        <div class="fs-4 fw-bold text-info"><?= $statJadwal ?></div>
                        <a href="jadwal.php" class="small text-decoration-none">CRUD &amp; PDF Jadwal &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">KRS / KHS</div>
                        <div class="fs-6 fw-bold mt-1">Nilai &amp; Cetak KHS</div>
                        <a href="krsKhs.php" class="small text-decoration-none">Akses KRS/KHS &rarr;</a>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">Registrasi Saya</div>
                        <div class="fs-4 fw-bold text-primary"><?= $statReg ?></div>
                        <a href="registrasi.php" class="small text-decoration-none">Kelola Registrasi Sendiri &rarr;</a>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card shadow-sm border-0">
                    <div class="card-body">
                        <div class="text-muted small">KRS Saya</div>
                        <div class="fs-6 fw-bold mt-1">Lihat KRS &amp; Cetak PDF</div>
                        <a href="krsKhs.php" class="small text-decoration-none">Lihat KRS &rarr;</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-white fw-bold">
            Ringkasan Hak Akses (<?= htmlspecialchars($roleLabel, ENT_QUOTES, 'UTF-8') ?>)
        </div>
        <div class="card-body">
            <table id="tabelHome" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Modul</th>
                        <th>Hak Akses</th>
                        <th>Cetak PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($role === 'biro'): ?>
                        <tr><td>1</td><td>Mahasiswa</td><td>CRUD Mahasiswa</td><td>Cetak PDF Mahasiswa</td></tr>
                        <tr><td>2</td><td>Registrasi</td><td>CRUD Registrasi</td><td>Cetak PDF Registrasi</td></tr>
                        <tr><td>3</td><td>Presensi</td><td>Rekap Kehadiran</td><td>Cetak PDF Presensi</td></tr>
                    <?php elseif ($role === 'dosen'): ?>
                        <tr><td>1</td><td>Mata Kuliah</td><td>CRUD Matakuliah</td><td>Cetak PDF Matakuliah</td></tr>
                        <tr><td>2</td><td>Dosen</td><td>CRUD Dosen</td><td>Cetak PDF Dosen</td></tr>
                        <tr><td>3</td><td>Jadwal</td><td>CRUD Jadwal</td><td>Cetak PDF Jadwal</td></tr>
                        <tr><td>4</td><td>KRS/KHS</td><td>Akses Nilai</td><td>Cetak PDF Daftar Nilai (KHS)</td></tr>
                    <?php else: ?>
                        <tr><td>1</td><td>Registrasi</td><td>CRUD Registrasi (Sendiri)</td><td>-</td></tr>
                        <tr><td>2</td><td>KRS</td><td>Lihat KRS (Sendiri)</td><td>Cetak PDF KRS</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
$koneksi->close();
siukdw_render_footer("tabelHome", "");
?>