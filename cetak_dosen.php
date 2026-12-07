<?php
// cetak_dosen.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

$mode = strtolower(trim((string) ($_GET['mode'] ?? '')));
$nikTarget = trim((string) ($_GET['nik'] ?? ''));

$cetakSemua = ($mode === 'all');

if (!$cetakSemua && $nikTarget === '') {
    die("Error: Pilih mode cetak semua atau pilih NIK dosen terlebih dahulu!");
}

$namaPencetak = htmlspecialchars((string) ($_SESSION['nama'] ?? 'Administrator'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string) ($_SESSION['role'] ?? 'ADMIN'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars(date('d-m-Y H:i'), ENT_QUOTES, 'UTF-8');

$htmlKonten = '';
$namaFilePdf = 'Info_Semua_Dosen_SIUKDW.pdf';

if ($cetakSemua) {
    $sqlAll = "SELECT d.nik, d.namaDosen,
                      COUNT(j.jadwalId) AS jumlahJadwal,
                      COALESCE(SUM(mk.sks), 0) AS totalSks
               FROM dosen d
               LEFT JOIN jadwal j ON j.nik = d.nik
               LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
               GROUP BY d.nik, d.namaDosen
               ORDER BY d.nik ASC";
    $resAll = $koneksi->query($sqlAll);
    if (!$resAll) {
        die("Error query semua dosen: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }

    $rowsHtml = '';
    $no = 1;
    while ($row = $resAll->fetch_assoc()) {
        $rowsHtml .= '
            <tr>
                <td style="text-align:center;">' . $no++ . '</td>
                <td>' . htmlspecialchars((string) ($row['nik'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string) ($row['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td style="text-align:center;">' . (int) ($row['jumlahJadwal'] ?? 0) . '</td>
                <td style="text-align:center;">' . (int) ($row['totalSks'] ?? 0) . '</td>
            </tr>';
    }

    if ($rowsHtml === '') {
        $rowsHtml = '
            <tr>
                <td colspan="5" style="text-align:center; color:#666666; padding:10px;">
                    Belum ada data dosen.
                </td>
            </tr>';
    }

    $htmlKonten = '
        <div class="kop-surat">
            <h2>Laporan Informasi Seluruh Dosen</h2>
            <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
        </div>

        <div class="meta-info">
            <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
            <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
        </div>

        <table class="data-tabel">
            <thead>
                <tr>
                    <th style="width: 7%;">No</th>
                    <th style="width: 16%;">NIK</th>
                    <th style="width: 47%;">Nama Dosen</th>
                    <th style="width: 15%;">Jumlah Jadwal</th>
                    <th style="width: 15%;">Total SKS</th>
                </tr>
            </thead>
            <tbody>
                ' . $rowsHtml . '
            </tbody>
        </table>';
} else {
    $stmtDosen = $koneksi->prepare("SELECT nik, namaDosen FROM dosen WHERE nik = ?");
    if (!$stmtDosen) {
        die("Error prepare query dosen: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmtDosen->bind_param("s", $nikTarget);
    $stmtDosen->execute();
    $resDosen = $stmtDosen->get_result();

    if ($resDosen->num_rows === 0) {
        $stmtDosen->close();
        $koneksi->close();
        die("Error: Data dosen dengan NIK tersebut tidak ditemukan!");
    }

    $dosen = $resDosen->fetch_assoc();
    $stmtDosen->close();

    $nikClean = (string) ($dosen['nik'] ?? $nikTarget);
    $namaClean = (string) ($dosen['namaDosen'] ?? '-');
    $safeNik = preg_replace('/[^A-Za-z0-9_-]/', '', $nikClean);
    $namaFilePdf = "Info_Dosen_" . $safeNik . ".pdf";

    $sqlJadwalDosen = "SELECT j.jadwalId, j.hari, j.waktu, j.grup, j.ruang,
                              mk.kodeMk, mk.namaMk, mk.sks
                       FROM jadwal j
                       LEFT JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
                       WHERE j.nik = ?
                       ORDER BY j.jadwalId ASC";
    $stmtJadwal = $koneksi->prepare($sqlJadwalDosen);
    if (!$stmtJadwal) {
        die("Error prepare query jadwal dosen: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmtJadwal->bind_param("s", $nikTarget);
    $stmtJadwal->execute();
    $resJadwal = $stmtJadwal->get_result();

    $jadwalRowsHtml = '';
    $totalSks = 0;
    $no = 1;

    while ($jdw = $resJadwal->fetch_assoc()) {
        $sksAngka = (int) ($jdw['sks'] ?? 0);
        $totalSks += $sksAngka;
        $jadwalRowsHtml .= '
            <tr>
                <td style="text-align:center;">' . $no++ . '</td>
                <td>' . htmlspecialchars((string) ($jdw['kodeMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string) ($jdw['namaMk'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td style="text-align:center;">' . $sksAngka . '</td>
                <td style="text-align:center;">' . htmlspecialchars((string) ($jdw['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string) ($jdw['hari'] ?? '-') . ', ' . (string) ($jdw['waktu'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string) ($jdw['ruang'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            </tr>';
    }
    $stmtJadwal->close();

    if ($jadwalRowsHtml === '') {
        $jadwalRowsHtml = '
            <tr>
                <td colspan="7" style="text-align:center; color:#666666; padding:10px;">
                    Dosen ini belum memiliki jadwal mengajar terdaftar.
                </td>
            </tr>';
    }

    $htmlKonten = '
        <div class="kop-surat">
            <h2>Laporan Informasi &amp; Jadwal Mengajar Dosen</h2>
            <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
        </div>

        <div class="meta-info">
            <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
            <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
        </div>

        <div class="dosen-box">
            <strong>NIK:</strong> ' . htmlspecialchars($nikClean, ENT_QUOTES, 'UTF-8') . '<br>
            <strong>Nama Dosen:</strong> ' . htmlspecialchars($namaClean, ENT_QUOTES, 'UTF-8') . '
        </div>

        <table class="data-tabel">
            <thead>
                <tr>
                    <th style="width: 6%;">No</th>
                    <th style="width: 12%;">Kode MK</th>
                    <th style="width: 28%;">Mata Kuliah</th>
                    <th style="width: 8%;">SKS</th>
                    <th style="width: 8%;">Grup</th>
                    <th style="width: 22%;">Hari / Waktu</th>
                    <th style="width: 16%;">Ruang</th>
                </tr>
            </thead>
            <tbody>
                ' . $jadwalRowsHtml . '
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align:right;">Total SKS Mengajar</td>
                    <td style="text-align:center;">' . $totalSks . '</td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>';
}

$koneksi->close();

$html = '
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10.5px;
            color: #222222;
        }

        .kop-surat {
            text-align: center;
            border-bottom: 2px solid #004085;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }

        .kop-surat h2 {
            margin: 0;
            color: #004085;
            font-size: 15px;
            text-transform: uppercase;
        }

        .kop-surat p {
            margin: 4px 0 0 0;
            font-size: 10px;
            color: #555555;
        }

        .meta-info {
            margin-bottom: 10px;
            font-size: 9.5px;
            line-height: 1.4;
        }

        .dosen-box {
            background-color: #f8f9fa;
            border-left: 3px solid #004085;
            padding: 7px 10px;
            margin-bottom: 12px;
            font-size: 10px;
            line-height: 1.45;
        }

        table.data-tabel {
            width: 100%;
            border-collapse: collapse;
        }

        table.data-tabel th {
            background-color: #004085;
            color: #ffffff;
            font-weight: bold;
            text-align: left;
            padding: 6px 7px;
            border: 1px solid #004085;
            font-size: 9.5px;
        }

        table.data-tabel td {
            padding: 6px 7px;
            border: 1px solid #cccccc;
            vertical-align: top;
            font-size: 9.5px;
        }

        table.data-tabel tr:nth-child(even) {
            background-color: #f8f9fa;
        }

        table.data-tabel tfoot td {
            background-color: #e9ecef;
            font-weight: bold;
        }

        .footer-ttd {
            margin-top: 24px;
            text-align: right;
            font-size: 10px;
        }
    </style>
</head>

<body>
    ' . $htmlKonten . '
    <div class="footer-ttd">
        <p>Yogyakarta, ' . $tanggalCetak . '</p>
        <br><br><br>
        <p><strong>Bagian Administrasi Akademik</strong></p>
    </div>
</body>

</html>';

$options = new Options();
$options->set('defaultFont', 'Helvetica');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($namaFilePdf, ["Attachment" => false]);
exit();