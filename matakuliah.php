<?php
// matakuliah.php
declare(strict_types=1);

require_once "layout_siukdw.php";
if (function_exists('require_role')) {
    require_role(['dosen']);
} elseif (siukdw_role() !== 'dosen') {
    http_response_code(403);
    die("Error: Akses halaman Mata Kuliah khusus Dosen.");
}

$daftarDosen = $koneksi->query("SELECT nik, namaDosen FROM dosen ORDER BY namaDosen ASC");
$resMk = $koneksi->query("SELECT kodeMk, namaMk, sks FROM matakuliah ORDER BY kodeMk ASC");

siukdw_render_header("Data Mata Kuliah");
siukdw_render_sidebar("matakuliah");
?>
<div class="col-md-10 py-4 px-4">
    <div class="card shadow-sm">
        <div class="card-header bg-white">
            <form action="cetak_matakuliah.php" method="GET" target="_blank" class="row g-2 align-items-end mb-3">
                <div class="col-md-5">
                    <label for="nikCetak" class="form-label fw-semibold mb-1">Cetak Mata Kuliah per Dosen</label>
                    <select id="nikCetak" name="nik" class="form-select form-select-sm" required>
                        <option value="">-- Pilih Dosen --</option>
                        <?php if ($daftarDosen): ?>
                            <?php while ($dsn = $daftarDosen->fetch_assoc()): ?>
                                <option value="<?= htmlspecialchars((string)$dsn['nik'], ENT_QUOTES, 'UTF-8') ?>">
                                    <?= htmlspecialchars((string)$dsn['nik'] . ' - ' . (string)$dsn['namaDosen'], ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <button type="submit" class="btn btn-outline-success btn-sm fw-semibold">Cetak MK 1 Dosen</button>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-2">
                <a href="tambah_mk.php" class="btn btn-primary btn-sm fw-semibold">[+] Mata Kuliah</a>
                <a href="cetak_matakuliah.php?mode=all" target="_blank" class="btn btn-success btn-sm fw-semibold">
                    Cetak Semua MK (PDF)
                </a>
            </div>
        </div>
        <div class="card-body">
            <table id="tabelMk" class="display table table-striped align-middle">
                <thead>
                    <tr>
                        <th>Kode MK</th>
                        <th>Nama Mata Kuliah</th>
                        <th>SKS</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($row = $resMk->fetch_assoc()): ?>
                        <?php
                        $kodeVal = (string)($row['kodeMk'] ?? '');
                        $namaMkVal = (string)($row['namaMk'] ?? '');
                        ?>
                        <tr>
                            <td><?= htmlspecialchars($kodeVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($namaMkVal, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= (int)($row['sks'] ?? 0) ?></td>
                            <td>
                                <a href="edit_mk.php?kodeMk=<?= urlencode($kodeVal) ?>"
                                    class="btn btn-sm btn-warning fw-semibold">EDIT</a>
                                <a href="delete_mk.php?kodeMk=<?= urlencode($kodeVal) ?>"
                                    class="btn btn-sm btn-danger fw-semibold link-hapus-mk"
                                    data-label="<?= htmlspecialchars($kodeVal . ' - ' . $namaMkVal, ENT_QUOTES, 'UTF-8') ?>">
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
siukdw_render_footer("tabelMk", "link-hapus-mk");
?>