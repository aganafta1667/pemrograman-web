<?php
require_once '../includes/auth.php';
require_once '../includes/pdf.php';
require_role(AKSES['laporan']);

$statusList = ['Menunggu', 'Diverifikasi', 'Diterima', 'Ditolak'];

$status = $_GET['status'] ?? '';
$jur    = (int)($_GET['jurusan'] ?? 0);
$q      = trim($_GET['q'] ?? '');

$sql = 'SELECT p.nomor_pendaftaran, s.nisn, s.nama_lengkap, s.jenis_kelamin, s.asal_sekolah,
               j.kode_jurusan, p.status, p.tanggal_daftar
        FROM pendaftaran p
        JOIN siswa s ON s.id_siswa = p.id_siswa
        JOIN jurusan j ON j.id_jurusan = p.id_jurusan
        WHERE p.tahun_ajaran = ?';
$params = [TAHUN_AJARAN];

if (in_array($status, $statusList, true)) { $sql .= ' AND p.status = ?'; $params[] = $status; }
else { $status = ''; }
if ($jur > 0) { $sql .= ' AND j.id_jurusan = ?'; $params[] = $jur; }
if ($q !== '') {
    $sql .= ' AND (s.nama_lengkap LIKE ? OR p.nomor_pendaftaran LIKE ? OR s.nisn LIKE ?)';
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}
$sql .= ' ORDER BY p.tanggal_daftar DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$data = $st->fetchAll();

$kodeJur = '';
if ($jur > 0) {
    $k = $pdo->prepare('SELECT kode_jurusan FROM jurusan WHERE id_jurusan = ?');
    $k->execute([$jur]);
    $kodeJur = (string)$k->fetchColumn();
}

$kolom = [
    ['No',            10, 'C'],
    ['No. Daftar',    36, 'L'],
    ['NISN',          28, 'L'],
    ['Nama Lengkap',  62, 'L'],
    ['JK',            10, 'C'],
    ['Asal Sekolah',  55, 'L'],
    ['Jurusan',       20, 'C'],
    ['Status',        26, 'C'],
    ['Tgl Daftar',    30, 'C'],
];

$pdf = new PdfPpdb('L', 'mm', 'A4');
$pdf->judul = 'LAPORAN PENDAFTAR PPDB';
$pdf->sub = 'Tahun Ajaran ' . TAHUN_AJARAN;
$pdf->dicetakOleh = $_SESSION['user']['nama'] ?? '';
$pdf->SetMargins(10, 10, 10);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AliasNbPages(); 

$pdf->AddPage();  

$hitung = ['Menunggu' => 0, 'Diverifikasi' => 0, 'Diterima' => 0, 'Ditolak' => 0];
foreach ($data as $r) if (isset($hitung[$r['status']])) $hitung[$r['status']]++;

$filter = [];
$filter[] = 'Status: ' . ($status !== '' ? $status : 'Semua');
$filter[] = 'Jurusan: ' . ($kodeJur !== '' ? $kodeJur : 'Semua');
if ($q !== '') $filter[] = 'Kata kunci: ' . $q;

$pdf->SetFont('Arial', '', 9);
$pdf->Cell(0, 5, pdf_txt('Filter  : ' . implode('   |   ', $filter)), 0, 1);
$pdf->Cell(0, 5, pdf_txt('Jumlah  : ' . count($data) . ' pendaftar   (Menunggu ' . $hitung['Menunggu']
    . ', Diverifikasi ' . $hitung['Diverifikasi'] . ', Diterima ' . $hitung['Diterima']
    . ', Ditolak ' . $hitung['Ditolak'] . ')'), 0, 1);
$pdf->Ln(3);

$pdf->tabelHeader = function () use ($pdf, $kolom) {
    $pdf->SetFont('Arial', 'B', 9);
    $pdf->SetFillColor(222, 233, 236);
    foreach ($kolom as [$judul, $lebar]) $pdf->Cell($lebar, 7, $judul, 1, 0, 'C', true);
    $pdf->Ln();
    $pdf->SetFont('Arial', '', 9);
};
call_user_func($pdf->tabelHeader);

if (!$data) {
    $pdf->Cell(array_sum(array_column($kolom, 1)), 8, 'Tidak ada data.', 1, 1, 'C');
}
foreach ($data as $i => $r) {
    $sel = [
        $i + 1,
        $r['nomor_pendaftaran'],
        $r['nisn'],
        $r['nama_lengkap'],
        $r['jenis_kelamin'],
        $r['asal_sekolah'],
        $r['kode_jurusan'],
        $r['status'],
        date('d-m-Y', strtotime($r['tanggal_daftar'])),
    ];
    $pdf->SetFillColor(247, 249, 249);
    foreach ($kolom as $n => [$judul, $lebar, $rata]) {
        $pdf->Cell($lebar, 6, pdf_fit($pdf, $sel[$n], $lebar), 1, 0, $rata, $i % 2 === 1);
    }
    $pdf->Ln();
}

pdf_kirim($pdf, 'laporan_ppdb_' . date('Ymd') . '.pdf', isset($_GET['download']));
