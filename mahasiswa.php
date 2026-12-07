<?php
// mahasiswa.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['biro']);
} elseif (siukdw_role() !== 'biro') {
    http_response_code(403);
    die("Error: Akses halaman Mahasiswa khusus Biro Akademik.");
}

$res = $koneksi->query("SELECT nim, nama, kota FROM mahasiswa ORDER BY nim ASC");

siukdw_render_header("Data Mahasiswa");
siukdw_render_sidebar("mahasiswa");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap gap-2">
                <a href="tambah_mahasiswa.php" class="btn btn-primary btn-sm fw-semibold">[+] Mahasiswa</a>
                <a href="cetak_mahasiswa.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                    Cetak Semua Mahasiswa (PDF)
                </a>
                <a href="cetak_presensi.php" target="_blank" class="btn btn-outline-success btn-sm fw-semibold">
                    Cetak PDF Presensi
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tabelMahasiswa" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Kota</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $res->fetch_assoc()): ?>
                        <?php
                        $nimVal = (string)($row['nim'] ?? '');
                        $namaVal = (string)($row['nama'] ?? '');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($nimVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($namaVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)($row['kota'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a href="cetak_mahasiswa.php?nim=<?= urlencode($nimVal) ?>" target="_blank"
                                    class="btn btn-sm btn-outline-success fw-semibold">PDF</a>
                                <a href="edit_mhs.php?nim=<?= urlencode($nimVal) ?>"
                                    class="btn btn-sm btn-warning fw-semibold">EDIT</a>
                                <a href="delete_mahasiswa.php?nim=<?= urlencode($nimVal) ?>"
                                    class="btn btn-sm btn-danger fw-semibold link-hapus-mhs"
                                    data-label="<?= htmlspecialchars($nimVal . ' - ' . $namaVal, ENT_QUOTES, 'UTF-8') ?>">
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
siukdw_render_footer("tabelMahasiswa", "link-hapus-mhs");
?>