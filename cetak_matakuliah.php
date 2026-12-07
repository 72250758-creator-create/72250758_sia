<?php
// cetak_matakuliah.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

if (function_exists('init_session')) {
    init_session();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$mode = strtolower(trim((string)($_GET['mode'] ?? '')));
$nikTarget = trim((string)($_GET['nik'] ?? ''));

$cetakSemua = ($mode === 'all');

if (!$cetakSemua && $nikTarget === '') {
    die("Error: Pilih dosen terlebih dahulu untuk mencetak mata kuliah!");
}

$rows = [];
$judulLaporan = "Laporan Daftar Semua Mata Kuliah";
$subInfoHtml = "";
$namaFilePdf = "Daftar_Semua_Matakuliah_SIUKDW.pdf";

if ($cetakSemua) {
    $sql = "SELECT kodeMk, namaMk, sks
            FROM matakuliah
            ORDER BY kodeMk ASC";
    $res = $koneksi->query($sql);
    if (!$res) {
        die("Error query semua matakuliah: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }

    while ($r = $res->fetch_assoc()) {
        $rows[] = [
            'kodeMk' => (string)($r['kodeMk'] ?? '-'),
            'namaMk' => (string)($r['namaMk'] ?? '-'),
            'sks'    => (int)($r['sks'] ?? 0),
            'extra'  => '',
        ];
    }
} else {
    // 1. Ambil identitas 1 dosen berdasarkan NIK
    $stmtDosen = $koneksi->prepare("SELECT nik, namaDosen FROM dosen WHERE TRIM(nik) = ?");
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

    $dosenData = $resDosen->fetch_assoc();
    $stmtDosen->close();

    $nikAsli  = (string)($dosenData['nik'] ?? $nikTarget);
    $namaAsli = (string)($dosenData['namaDosen'] ?? '-');

    $judulLaporan = "Laporan Daftar Mata Kuliah per Dosen";
    $subInfoHtml = '
        <div class="dosen-box">
            <strong>NIK Dosen:</strong> ' . htmlspecialchars($nikAsli, ENT_QUOTES, 'UTF-8') . '<br>
            <strong>Nama Dosen:</strong> ' . htmlspecialchars($namaAsli, ENT_QUOTES, 'UTF-8') . '
        </div>';

    $safeNik = preg_replace('/[^A-Za-z0-9_-]/', '', $nikAsli);
    $namaFilePdf = "MK_Dosen_" . $safeNik . ".pdf";

    // 2. Ambil mata kuliah yang diampu dosen tersebut dari tabel jadwal
    $sqlMkDosen = "SELECT mk.kodeMk, mk.namaMk, mk.sks,
                          GROUP_CONCAT(
                              DISTINCT CONCAT(j.grup, ' (', j.hari, ', ', j.waktu, ' - ', j.ruang, ')')
                              ORDER BY j.grup ASC
                              SEPARATOR '; '
                          ) AS infoJadwal
                   FROM jadwal j
                   INNER JOIN matakuliah mk ON j.kodeMk = mk.kodeMk
                   WHERE TRIM(j.nik) = ?
                   GROUP BY mk.kodeMk, mk.namaMk, mk.sks
                   ORDER BY mk.kodeMk ASC";

    $stmtMk = $koneksi->prepare($sqlMkDosen);
    if (!$stmtMk) {
        die("Error prepare query mata kuliah dosen: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmtMk->bind_param("s", $nikTarget);
    $stmtMk->execute();
    $resMkDosen = $stmtMk->get_result();

    while ($r = $resMkDosen->fetch_assoc()) {
        $rows[] = [
            'kodeMk' => (string)($r['kodeMk'] ?? '-'),
            'namaMk' => (string)($r['namaMk'] ?? '-'),
            'sks'    => (int)($r['sks'] ?? 0),
            'extra'  => (string)($r['infoJadwal'] ?? '-'),
        ];
    }
    $stmtMk->close();
}

$koneksi->close();

$namaPencetak = htmlspecialchars((string)($_SESSION['nama'] ?? 'Dosen'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string)($_SESSION['role'] ?? 'DOSEN'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars(date('d-m-Y H:i'), ENT_QUOTES, 'UTF-8');

$totalSks = 0;
$rowsHtml = '';

if (empty($rows)) {
    $colSpanKosong = $cetakSemua ? 4 : 5;
    $rowsHtml = '
        <tr>
            <td colspan="' . $colSpanKosong . '" style="text-align:center; color:#666666; padding:10px;">
                Tidak ada data mata kuliah yang diampu oleh dosen ini.
            </td>
        </tr>';
} else {
    $no = 1;
    foreach ($rows as $item) {
        $totalSks += (int)$item['sks'];
        $kolomTambahan = !$cetakSemua
            ? '<td>' . htmlspecialchars($item['extra'], ENT_QUOTES, 'UTF-8') . '</td>'
            : '';

        $rowsHtml .= '
            <tr>
                <td style="text-align:center;">' . $no++ . '</td>
                <td>' . htmlspecialchars($item['kodeMk'], ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars($item['namaMk'], ENT_QUOTES, 'UTF-8') . '</td>
                <td style="text-align:center;">' . (int)$item['sks'] . '</td>
                ' . $kolomTambahan . '
            </tr>';
    }
}

$headerTambahan = !$cetakSemua
    ? '<th style="width: 34%;">Grup &amp; Jadwal</th>'
    : '';

$footerKolomSisa = !$cetakSemua
    ? '<td colspan="2"></td>'
    : '<td></td>';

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
    <div class="kop-surat">
        <h2>' . htmlspecialchars($judulLaporan, ENT_QUOTES, 'UTF-8') . '</h2>
        <p>Sistem Informasi Akademik Terpadu (SIUKDW) - Fakultas Teknologi Informasi</p>
    </div>

    <div class="meta-info">
        <strong>Dicetak oleh:</strong> ' . $namaPencetak . ' (' . $rolePencetak . ')<br>
        <strong>Tanggal Cetak:</strong> ' . $tanggalCetak . '
    </div>

    ' . $subInfoHtml . '

    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 14%;">Kode MK</th>
                <th style="width: ' . ($cetakSemua ? '66%' : '37%') . ';">Nama Mata Kuliah</th>
                <th style="width: 9%;">SKS</th>
                ' . $headerTambahan . '
            </tr>
        </thead>
        <tbody>
            ' . $rowsHtml . '
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" style="text-align:right;">Total SKS</td>
                <td style="text-align:center;">' . $totalSks . '</td>
                ' . $footerKolomSisa . '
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
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($namaFilePdf, ["Attachment" => false]);
exit();