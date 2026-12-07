<?php
// cetak_jadwal.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

require_role(['dosen']);

$mode = strtolower(trim((string)($_GET['mode'] ?? '')));
$nikFilter = trim((string)($_GET['nik'] ?? ''));

$cetakSemua = ($mode === 'all' || $nikFilter === '');

$judulLaporan = "Laporan Jadwal Perkuliahan";
$infoFilterHtml = "";
$namaFilePdf = "Jadwal_Perkuliahan_SIUKDW.pdf";

if (!$cetakSemua) {
    $stmtDsn = $koneksi->prepare("SELECT nik, namaDosen FROM dosen WHERE nik = ?");
    if (!$stmtDsn) {
        die("Error prepare query dosen: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmtDsn->bind_param("s", $nikFilter);
    $stmtDsn->execute();
    $resDsn = $stmtDsn->get_result();

    if ($resDsn->num_rows === 0) {
        $stmtDsn->close();
        $koneksi->close();
        die("Error: Data dosen tidak ditemukan!");
    }

    $dosenData = $resDsn->fetch_assoc();
    $stmtDsn->close();

    $nikClean = (string)($dosenData['nik'] ?? $nikFilter);
    $namaClean = (string)($dosenData['namaDosen'] ?? '-');
    $judulLaporan = "Laporan Jadwal Perkuliahan Dosen";
    $infoFilterHtml = '
        <div class="info-box">
            <strong>NIK Dosen:</strong> ' . htmlspecialchars($nikClean, ENT_QUOTES, 'UTF-8') . '<br>
            <strong>Nama Dosen:</strong> ' . htmlspecialchars($namaClean, ENT_QUOTES, 'UTF-8') . '
        </div>';

    $safeNik = preg_replace('/[^A-Za-z0-9_-]/', '', $nikClean);
    $namaFilePdf = "Jadwal_Dosen_" . $safeNik . ".pdf";

    $sql = "SELECT j.jadwalId, j.hari, j.waktu, j.kodeMk, m.namaMk, m.sks,
                   j.grup, j.nik, d.namaDosen, j.ruang
            FROM jadwal j
            LEFT JOIN matakuliah m ON j.kodeMk = m.kodeMk
            LEFT JOIN dosen d ON j.nik = d.nik
            WHERE j.nik = ?
            ORDER BY j.jadwalId ASC";
    $stmt = $koneksi->prepare($sql);
    if (!$stmt) {
        die("Error prepare query jadwal: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmt->bind_param("s", $nikFilter);
    $stmt->execute();
    $res = $stmt->get_result();
} else {
    $sql = "SELECT j.jadwalId, j.hari, j.waktu, j.kodeMk, m.namaMk, m.sks,
                   j.grup, j.nik, d.namaDosen, j.ruang
            FROM jadwal j
            LEFT JOIN matakuliah m ON j.kodeMk = m.kodeMk
            LEFT JOIN dosen d ON j.nik = d.nik
            ORDER BY j.jadwalId ASC";
    $res = $koneksi->query($sql);
    if (!$res) {
        die("Error query jadwal: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
}

$rowsHtml = '';
$totalSks = 0;
$no = 1;

while ($row = $res->fetch_assoc()) {
    $sksVal = (int)($row['sks'] ?? 0);
    $totalSks += $sksVal;

    $rowsHtml .= '
        <tr>
            <td style="text-align:center;">' . $no++ . '</td>
            <td style="text-align:center;">' . htmlspecialchars((string)($row['jadwalId'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string)($row['hari'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string)($row['waktu'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string)($row['kodeMk'] ?? '') . ' - ' . (string)($row['namaMk'] ?? ''), ENT_QUOTES, 'UTF-8') . '</td>
            <td style="text-align:center;">' . $sksVal . '</td>
            <td style="text-align:center;">' . htmlspecialchars((string)($row['grup'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string)($row['namaDosen'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            <td>' . htmlspecialchars((string)($row['ruang'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
        </tr>';
}

if ($rowsHtml === '') {
    $rowsHtml = '
        <tr>
            <td colspan="9" style="text-align:center; color:#666666; padding:10px;">
                Tidak ada data jadwal untuk dicetak.
            </td>
        </tr>';
}

if (isset($stmt) && $stmt instanceof mysqli_stmt) {
    $stmt->close();
}
$koneksi->close();

$namaPencetak = htmlspecialchars((string)($_SESSION['nama'] ?? 'Dosen'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string)($_SESSION['role'] ?? 'DOSEN'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars(date('d-m-Y H:i'), ENT_QUOTES, 'UTF-8');

$html = '
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Helvetica, Arial, sans-serif;
            font-size: 10px;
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

        .info-box {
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
            padding: 6px 6px;
            border: 1px solid #004085;
            font-size: 9px;
        }

        table.data-tabel td {
            padding: 5px 6px;
            border: 1px solid #cccccc;
            vertical-align: top;
            font-size: 9px;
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
    <div class="kop-surat">
        <h2>' . htmlspecialchars($judulLaporan, ENT_QUOTES, 'UTF-8') . '</h2>
        <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
    </div>

    <div class="meta-info">
        <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
        <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
    </div>

    ' . $infoFilterHtml . '

    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 5%;">No</th>
                <th style="width: 6%;">ID</th>
                <th style="width: 9%;">Hari</th>
                <th style="width: 12%;">Waktu</th>
                <th style="width: 24%;">Mata Kuliah</th>
                <th style="width: 6%;">SKS</th>
                <th style="width: 6%;">Grup</th>
                <th style="width: 19%;">Dosen</th>
                <th style="width: 13%;">Ruang</th>
            </tr>
        </thead>
        <tbody>
            ' . $rowsHtml . '
        </tbody>
        <tfoot>
            <tr>
                <td colspan="5" style="text-align:right;">Total SKS</td>
                <td style="text-align:center;">' . $totalSks . '</td>
                <td colspan="3"></td>
            </tr>
        </tfoot>
    </table>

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
$dompdf->setPaper('A4', 'landscape');
$dompdf->render();

$dompdf->stream($namaFilePdf, ["Attachment" => false]);
exit();