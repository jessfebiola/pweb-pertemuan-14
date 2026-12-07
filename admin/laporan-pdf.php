<?php
session_start();
require_once("../config.php");

// Laporan hanya dapat diakses oleh Admin.
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header("Location: ../login.php");
    exit;
}

$sql = "SELECT s.nisn, s.nama_lengkap, s.jenis_kelamin, s.asal_sekolah,
               p.tanggal_daftar, p.status, j.nama_jurusan
        FROM pendaftaran p
        JOIN siswa s ON p.id_siswa = s.id_siswa
        JOIN jurusan j ON p.id_jurusan = j.id_jurusan
        ORDER BY p.tanggal_daftar DESC";
$result = mysqli_query($db, $sql);
if (!$result) {
    http_response_code(500);
    exit("Gagal mengambil data laporan: " . htmlspecialchars(mysqli_error($db), ENT_QUOTES, 'UTF-8'));
}

function pdfText($value) {
    $value = (string)$value;
    if (function_exists('iconv')) {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $value);
        if ($converted !== false) $value = $converted;
    }
    $value = preg_replace('/[^\x20-\x7E\x80-\xFF]/', ' ', $value);
    return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $value);
}

// Tempatkan teks pada koordinat absolut agar kolom tidak saling menimpa/bergeser.
function pdfDrawText($x, $y, $text, $fontSize = 8) {
    return "BT\n/F1 {$fontSize} Tf\n1 0 0 1 {$x} {$y} Tm\n(" . pdfText($text) . ") Tj\nET\n";
}

$rows = [];
while ($row = mysqli_fetch_assoc($result)) {
    $rows[] = $row;
}

$pageSize = 25;
$pages = array_chunk($rows, $pageSize);
if (count($pages) === 0) $pages = [[]];

$objects = [];
$pageIds = [];
$fontId = 3;
$pagesId = 2;
$nextId = 4;

// Posisi kolom pada halaman A4 landscape (842 x 595 pt).
$x = [40, 82, 174, 290, 340, 465, 575, 690];
$headers = ['No', 'NISN', 'Nama Siswa', 'JK', 'Asal Sekolah', 'Jurusan', 'Tanggal', 'Status'];

foreach ($pages as $pageIndex => $pageRows) {
    $content = pdfDrawText(40, 555, 'LAPORAN DATA PENDAFTAR PPDB SMK CODING', 15);
    $content .= pdfDrawText(40, 535, 'Dicetak: ' . date('d-m-Y H:i') . ' | Halaman ' . ($pageIndex + 1) . ' dari ' . count($pages), 9);

    foreach ($headers as $i => $header) {
        $content .= pdfDrawText($x[$i], 500, $header, 8);
    }
    $content .= "0.5 w\n40 490 m 802 490 l S\n";

    $y = 473;
    foreach ($pageRows as $index => $r) {
        $values = [
            (string)($pageIndex * $pageSize + $index + 1),
            $r['nisn'] ?: '-',
            $r['nama_lengkap'] ?: '-',
            $r['jenis_kelamin'] ?: '-',
            $r['asal_sekolah'] ?: '-',
            $r['nama_jurusan'] ?: '-',
            $r['tanggal_daftar'] ?: '-',
            $r['status'] ?: '-'
        ];

        foreach ($values as $i => $value) {
            $maxLength = ($i === 2 || $i === 4 || $i === 5) ? 24 : 16;
            $value = substr(pdfText($value), 0, $maxLength);
            // String sudah di-escape oleh pdfText; gunakan Tm langsung.
            $content .= "BT\n/F1 7 Tf\n1 0 0 1 {$x[$i]} {$y} Tm\n({$value}) Tj\nET\n";
        }
        $content .= "0.2 w\n40 " . ($y - 6) . " m 802 " . ($y - 6) . " l S\n";
        $y -= 17;
    }

    $content .= pdfDrawText(40, 25, 'Total pendaftar: ' . count($rows), 8);

    $stream = $content;
    $contentId = $nextId++;
    $pageId = $nextId++;
    $objects[$contentId] = "<< /Length " . strlen($stream) . " >>\nstream\n" . $stream . "endstream";
    $objects[$pageId] = "<< /Type /Page /Parent {$pagesId} 0 R /MediaBox [0 0 842 595] /Resources << /Font << /F1 {$fontId} 0 R >> >> /Contents {$contentId} 0 R >>";
    $pageIds[] = $pageId;
}

$kids = implode(' ', array_map(fn($id) => "$id 0 R", $pageIds));
$objects[1] = "<< /Type /Catalog /Pages {$pagesId} 0 R >>";
$objects[2] = "<< /Type /Pages /Kids [{$kids}] /Count " . count($pageIds) . " >>";
$objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
ksort($objects);

$pdf = "%PDF-1.4\n";
$offsets = [0];
$maxId = max(array_keys($objects));
for ($i = 1; $i <= $maxId; $i++) {
    $offsets[$i] = strlen($pdf);
    $pdf .= $i . " 0 obj\n" . ($objects[$i] ?? 'null') . "\nendobj\n";
}
$xref = strlen($pdf);
$pdf .= "xref\n0 " . ($maxId + 1) . "\n0000000000 65535 f \n";
for ($i = 1; $i <= $maxId; $i++) {
    $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
}
$pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";

header('Content-Type: application/pdf');
header('Content-Disposition: attachment; filename="laporan-ppdb-smk-coding-' . date('Ymd') . '.pdf"');
header('Content-Length: ' . strlen($pdf));
echo $pdf;
exit;
