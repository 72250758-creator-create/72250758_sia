<?php
// dosen.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['dosen']);
} elseif (siukdw_role() !== 'dosen') {
    http_response_code(403);
    die("Error: Akses halaman Dosen khusus Dosen.");
}

$resDosen = $koneksi->query("SELECT nik, namaDosen FROM dosen ORDER BY nik ASC");

siukdw_render_header("Data Dosen");
siukdw_render_sidebar("dosen");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <div class="d-flex flex-wrap gap-2">
                <a href="tambah_dosen.php" class="btn btn-primary btn-sm fw-semibold">[+] Dosen</a>
                <a href="cetak_dosen.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                    Cetak Semua Dosen (PDF)
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tabelDosen" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>NIK</th>
                        <th>Nama Dosen</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $resDosen->fetch_assoc()): ?>
                        <?php
                        $nikVal = (string)($row['nik'] ?? '');
                        $namaDsnVal = (string)($row['namaDosen'] ?? '');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($nikVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($namaDsnVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a href="cetak_dosen.php?nik=<?= urlencode($nikVal) ?>" target="_blank"
                                    class="btn btn-sm btn-outline-success fw-semibold">PDF</a>
                                <a href="edit_dosen.php?nik=<?= urlencode($nikVal) ?>"
                                    class="btn btn-sm btn-warning fw-semibold">EDIT</a>
                                <a href="delete_dosen.php?nik=<?= urlencode($nikVal) ?>"
                                    class="btn btn-sm btn-danger fw-semibold link-hapus-dsn"
                                    data-label="<?= htmlspecialchars($nikVal . ' - ' . $namaDsnVal, ENT_QUOTES, 'UTF-8') ?>">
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
siukdw_render_footer("tabelDosen", "link-hapus-dsn");
?>