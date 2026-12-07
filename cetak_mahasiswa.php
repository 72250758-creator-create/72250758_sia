<?php
// cetak_mahasiswa.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
require_once "vendor/autoload.php";

use Dompdf\Dompdf;
use Dompdf\Options;

require_role(['biro']);

$mode = strtolower(trim((string)($_GET['mode'] ?? '')));
$nimTarget = trim((string)($_GET['nim'] ?? ''));

$cetakSemua = ($mode === 'all');

if (!$cetakSemua && $nimTarget === '') {
    die("Error: Pilih mode cetak semua atau pilih NIM mahasiswa terlebih dahulu!");
}

$rows = [];
$judulLaporan = "Laporan Data Seluruh Mahasiswa";
$infoMahasiswaHtml = "";
$namaFilePdf = "Data_Semua_Mahasiswa_SIUKDW.pdf";

if ($cetakSemua) {
    $sql = "SELECT nim, nama, kota FROM mahasiswa ORDER BY nim ASC";
    $res = $koneksi->query($sql);
    if (!$res) {
        die("Error query data mahasiswa: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    while ($r = $res->fetch_assoc()) {
        $rows[] = $r;
    }
} else {
    $stmt = $koneksi->prepare("SELECT nim, nama, kota FROM mahasiswa WHERE nim = ?");
    if (!$stmt) {
        die("Error prepare query mahasiswa: " . htmlspecialchars($koneksi->error, ENT_QUOTES, 'UTF-8'));
    }
    $stmt->bind_param("s", $nimTarget);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 0) {
        $stmt->close();
        $koneksi->close();
        die("Error: Data mahasiswa dengan NIM tersebut tidak ditemukan!");
    }

    $mhsData = $res->fetch_assoc();
    $stmt->close();

    $rows[] = $mhsData;
    $judulLaporan = "Laporan Data Mahasiswa";

    $nimClean = (string)($mhsData['nim'] ?? $nimTarget);
    $namaClean = (string)($mhsData['nama'] ?? '-');
    $kotaClean = (string)($mhsData['kota'] ?? '-');

    $infoMahasiswaHtml = '
        <div class="info-box">
            <strong>NIM:</strong> ' . htmlspecialchars($nimClean, ENT_QUOTES, 'UTF-8') . '<br>
            <strong>Nama Lengkap:</strong> ' . htmlspecialchars($namaClean, ENT_QUOTES, 'UTF-8') . '<br>
            <strong>Kota:</strong> ' . htmlspecialchars($kotaClean, ENT_QUOTES, 'UTF-8') . '
        </div>';

    $safeNim = preg_replace('/[^A-Za-z0-9_-]/', '', $nimClean);
    $namaFilePdf = "Data_Mahasiswa_" . $safeNim . ".pdf";
}

$koneksi->close();

$namaPencetak = htmlspecialchars((string)($_SESSION['nama'] ?? 'Biro Akademik'), ENT_QUOTES, 'UTF-8');
$rolePencetak = strtoupper(htmlspecialchars((string)($_SESSION['role'] ?? 'BIRO'), ENT_QUOTES, 'UTF-8'));
$tanggalCetak = htmlspecialchars(date('d-m-Y H:i'), ENT_QUOTES, 'UTF-8');

$rowsHtml = '';
if (empty($rows)) {
    $rowsHtml = '
        <tr>
            <td colspan="4" style="text-align:center; color:#666666; padding:10px;">
                Belum ada data mahasiswa.
            </td>
        </tr>';
} else {
    $no = 1;
    foreach ($rows as $row) {
        $rowsHtml .= '
            <tr>
                <td style="text-align:center;">' . $no++ . '</td>
                <td>' . htmlspecialchars((string)($row['nim'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string)($row['nama'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
                <td>' . htmlspecialchars((string)($row['kota'] ?? '-'), ENT_QUOTES, 'UTF-8') . '</td>
            </tr>';
    }
}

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

    ' . $infoMahasiswaHtml . '

    <table class="data-tabel">
        <thead>
            <tr>
                <th style="width: 8%;">No</th>
                <th style="width: 18%;">NIM</th>
                <th style="width: 44%;">Nama Lengkap</th>
                <th style="width: 30%;">Kota</th>
            </tr>
        </thead>
        <tbody>
            ' . $rowsHtml . '
        </tbody>
    </table>

    <div class="footer-ttd">
        <p>Yogyakarta, ' . $tanggalCetak . '</p>
        <br><br><br>
        <p><strong>Biro Administrasi Akademik</strong></p>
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