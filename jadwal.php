<?php
// jadwal.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['dosen']);
} elseif (siukdw_role() !== 'dosen') {
    http_response_code(403);
    die("Error: Akses halaman Jadwal khusus Dosen.");
}

$sqlJadwal = "SELECT j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
                     mk.kodeMk, mk.namaMk, mk.sks,
                     d.nik, d.namaDosen
              FROM jadwal j
              LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
              LEFT JOIN dosen d ON j.nik = d.nik
              ORDER BY j.jadwalId DESC";
$resJadwal = $koneksi->query($sqlJadwal);

siukdw_render_header("Data Jadwal Perkuliahan");
siukdw_render_sidebar("jadwal");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap gap-2">
                <a href="tambah_jadwal.php" class="btn btn-primary btn-sm fw-semibold">[+] Jadwal</a>
                <a href="cetak_jadwal.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                    Cetak Semua Jadwal (PDF)
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tabelJadwal" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Kode MK</th>
                        <th>Mata Kuliah</th>
                        <th>Grup</th>
                        <th>Hari &amp; Waktu</th>
                        <th>Ruang</th>
                        <th>Dosen</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $resJadwal->fetch_assoc()): ?>
                        <?php $idJ = (string)($row['jadwalId'] ?? ''); ?>
                        <tr>
                            <td><?= htmlspecialchars($idJ, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['hari'] ?? '-') . ', ' . (string)($row['waktu'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['ruang'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a href="edit_jadwal.php?jadwalId=<?= urlencode($idJ) ?>"
                                    class="btn btn-sm btn-warning fw-semibold">EDIT</a>
                                <a href="delete_jadwal.php?jadwalId=<?= urlencode($idJ) ?>"
                                    class="btn btn-sm btn-danger fw-semibold link-hapus-jdw"
                                    data-label="Jadwal #<?= htmlspecialchars($idJ . ' - ' . (string)($row['namaMk'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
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
$koneksi->close();
siukdw_render_footer("tabelJadwal", "link-hapus-jdw");
?>