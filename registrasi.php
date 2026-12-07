<?php
// registrasi.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['biro', 'mahasiswa']);
}

$role = siukdw_role();
$nimSesi = trim((string)($_SESSION['nim'] ?? ''));

if ($role === 'mahasiswa') {
    if ($nimSesi === '') {
        $namaSesi = trim((string)($_SESSION['nama'] ?? $_SESSION['username'] ?? ''));
        if ($namaSesi !== '') {
            $stCari = $koneksi->prepare("SELECT nim FROM mahasiswa WHERE LOWER(TRIM(nama)) = LOWER(TRIM(?)) LIMIT 1");
            if ($stCari) {
                $stCari->bind_param("s", $namaSesi);
                $stCari->execute();
                if ($rCari = $stCari->get_result()->fetch_assoc()) {
                    $nimSesi = trim((string)($rCari['nim'] ?? ''));
                    $_SESSION['nim'] = $nimSesi;
                }
                $stCari->close();
            }
        }
    }
    if ($nimSesi === '') {
        die("Error: NIM pada sesi mahasiswa tidak ditemukan.");
    }
}

$sqlBase = "SELECT r.noReg, r.tanggal, r.nim, m.nama, m.kota,
                   COUNT(k.idKrs) AS jumlahMk,
                   COALESCE(SUM(mk.sks), 0) AS totalSks
            FROM registrasi r
            LEFT JOIN mahasiswa m ON r.nim = m.nim
            LEFT JOIN krskhs k ON k.noReg = r.noReg
            LEFT JOIN jadwal j ON k.jadwalId = j.jadwalId
            LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk";

if ($role === 'mahasiswa') {
    $stmt = $koneksi->prepare($sqlBase . " WHERE r.nim = ? GROUP BY r.noReg, r.tanggal, r.nim, m.nama, m.kota ORDER BY r.noReg DESC");
    $stmt->bind_param("s", $nimSesi);
    $stmt->execute();
    $resReg = $stmt->get_result();
} else {
    $resReg = $koneksi->query($sqlBase . " GROUP BY r.noReg, r.tanggal, r.nim, m.nama, m.kota ORDER BY r.noReg DESC");
}

siukdw_render_header("Data Registrasi");
siukdw_render_sidebar("registrasi");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap gap-2">
                <a href="tambah_registrasi.php" class="btn btn-primary btn-sm fw-semibold">[+] Registrasi</a>
                <?php if ($role === 'biro'): ?>
                    <a href="cetak_registrasi.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                        Cetak Semua Registrasi (PDF)
                    </a>
                <?php endif; ?>
            </div>
        </div>
        <div class="card-body">
            <table id="tabelRegistrasi" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>No. Reg</th>
                        <th>Tanggal</th>
                        <th>NIM</th>
                        <th>Nama Mahasiswa</th>
                        <th>Kota</th>
                        <th>Jumlah MK</th>
                        <th>Total SKS</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $resReg->fetch_assoc()): ?>
                        <?php
                        $noRegVal = (string)($row['noReg'] ?? '');
                        $namaMhsVal = (string)($row['nama'] ?? '');
                        $nimVal = (string)($row['nim'] ?? '');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($noRegVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['tanggal'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($nimVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($namaMhsVal !== '' ? $namaMhsVal : '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['kota'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)($row['jumlahMk'] ?? 0) ?></td>
                            <td><?= (int)($row['totalSks'] ?? 0) ?></td>
                            <td>
                                <?php if ($role === 'biro'): ?>
                                    <a href="cetak_registrasi.php?noReg=<?= urlencode($noRegVal) ?>" target="_blank"
                                        class="btn btn-sm btn-outline-success fw-semibold">CETAK PDF</a>
                                <?php endif; ?>
                                <a href="edit_registrasi.php?noReg=<?= urlencode($noRegVal) ?>"
                                    class="btn btn-sm btn-warning fw-semibold">EDIT</a>
                                <a href="delete_registrasi.php?noReg=<?= urlencode($noRegVal) ?>"
                                    class="btn btn-sm btn-danger fw-semibold link-hapus-reg"
                                    data-label="Registrasi #<?= htmlspecialchars($noRegVal . ' (' . ($namaMhsVal !== '' ? $namaMhsVal : $nimVal) . ')', ENT_QUOTES, 'UTF-8') ?>">
                                    HAPUS
                                </a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php
if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
$koneksi->close();
siukdw_render_footer("tabelRegistrasi", "link-hapus-reg");
?>