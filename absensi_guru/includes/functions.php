<?php
function haversineDistance($lat1, $lon1, $lat2, $lon2) {
    $R = 6371000; $phi1 = deg2rad($lat1); $phi2 = deg2rad($lat2);
    $deltaPhi = deg2rad($lat2 - $lat1); $deltaLambda = deg2rad($lon2 - $lon1);
    $a = sin($deltaPhi/2) * sin($deltaPhi/2) + cos($phi1) * cos($phi2) * sin($deltaLambda/2) * sin($deltaLambda/2);
    $c = 2 * atan2(sqrt($a), sqrt(1-$a)); return round($R * $c, 2);
}
function getSekolah($pdo) { return $pdo->query("SELECT * FROM tabel_sekolah WHERE id = 1")->fetch(); }
function getPengaturan($pdo) { return $pdo->query("SELECT * FROM tabel_pengaturan WHERE id = 1")->fetch(); }
function getUser($pdo, $id) { $s=$pdo->prepare("SELECT * FROM tabel_users WHERE id=?"); $s->execute([$id]); return $s->fetch(); }
function cekAbsenMasuk($pdo, $id) { $s=$pdo->prepare("SELECT * FROM tabel_absensi WHERE user_id=? AND tanggal=CURDATE()"); $s->execute([$id]); return $s->fetch(); }
function totalGuru($pdo) { return $pdo->query("SELECT COUNT(*) FROM tabel_users WHERE role='guru'")->fetchColumn(); }
function formatTanggal($tgl) {
    $h = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    $b = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    return $h[date('w',strtotime($tgl))] . ', ' . date('d',strtotime($tgl)) . ' ' . $b[(int)date('m',strtotime($tgl))] . ' ' . date('Y',strtotime($tgl));
}
function formatTanggalPendek($tgl) {
    $b = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agt','Sep','Okt','Nov','Des'];
    return date('d',strtotime($tgl)) . ' ' . $b[(int)date('m',strtotime($tgl))] . ' ' . date('Y',strtotime($tgl));
}
?>