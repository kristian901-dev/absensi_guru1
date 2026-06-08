<?php
// ============================================
// SUPER AUTO-INSTALLER ABSENSI GURU v3.1 (FIXED)
// ============================================

 $folders = ['assets/css', 'assets/js', 'assets/images', 'config', 'includes', 'admin', 'guru', 'uploads/foto'];
foreach ($folders as $folder) {
    if (!is_dir($folder)) { mkdir($folder, 0777, true); }
}

 $files = [];

// ==========================================
// 1. CONFIG/KONEKSI.PHP
// ==========================================
 $files['config/koneksi.php'] = <<<'PHP'
<?php
 $DB_HOST = 'localhost';
 $DB_NAME = 'absensi_guru';
 $DB_USER = 'root';
 $DB_PASS = '';

try {
    $pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    die("<div style='padding:40px;text-align:center;font-family:sans-serif'><h2>Koneksi Gagal</h2><p>Buat database <b>$DB_NAME</b> dulu di phpMyAdmin!</p><p style='color:red'>" . $e->getMessage() . "</p></div>");
}
?>
PHP;

// ==========================================
// 2. INCLUDES/FUNCTIONS.PHP
// ==========================================
 $files['includes/functions.php'] = <<<'PHP'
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
PHP;

// ==========================================
// 3. INSTALL.PHP (FIXED - Menambahkan require functions.php)
// ==========================================
 $files['install.php'] = <<<'PHP'
<?php 
require_once 'config/koneksi.php'; 
require_once 'includes/functions.php'; // FIX: Fungsi totalGuru ada di sini

try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS tabel_users (id INT AUTO_INCREMENT PRIMARY KEY, nama VARCHAR(100) NOT NULL, nip VARCHAR(20) NOT NULL UNIQUE, jabatan VARCHAR(100) DEFAULT 'Guru', username VARCHAR(50) NOT NULL UNIQUE, password VARCHAR(255) NOT NULL, role ENUM('admin','guru') NOT NULL DEFAULT 'guru', foto VARCHAR(255) DEFAULT 'default.png', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tabel_absensi (id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, tanggal DATE NOT NULL, jam_masuk TIME DEFAULT NULL, jam_pulang TIME DEFAULT NULL, latitude DECIMAL(10,7) DEFAULT NULL, longitude DECIMAL(10,7) DEFAULT NULL, jarak DECIMAL(10,2) DEFAULT NULL, status ENUM('Hadir','Terlambat','Tidak Hadir') DEFAULT 'Hadir', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (user_id) REFERENCES tabel_users(id) ON DELETE CASCADE, UNIQUE KEY unique_absen (user_id, tanggal)) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tabel_sekolah (id INT AUTO_INCREMENT PRIMARY KEY, nama_sekolah VARCHAR(200) DEFAULT 'SD Negeri 1 Contoh', logo VARCHAR(255) DEFAULT 'logo-sekolah.png', latitude DECIMAL(10,7) DEFAULT -6.200000, longitude DECIMAL(10,7) DEFAULT 106.816666, radius INT DEFAULT 100) ENGINE=InnoDB");
    $pdo->exec("CREATE TABLE IF NOT EXISTS tabel_pengaturan (id INT AUTO_INCREMENT PRIMARY KEY, jam_masuk TIME DEFAULT '07:00:00', jam_pulang TIME DEFAULT '14:00:00', batas_terlambat TIME DEFAULT '07:30:00') ENGINE=InnoDB");

    if ($pdo->query("SELECT COUNT(*) FROM tabel_sekolah")->fetchColumn() == 0) {
        $pdo->query("INSERT INTO tabel_sekolah (nama_sekolah, latitude, longitude, radius) VALUES ('SD Negeri 1 Contoh', -6.200000, 106.816666, 100)");
        $pdo->query("INSERT INTO tabel_pengaturan (jam_masuk, jam_pulang, batas_terlambat) VALUES ('07:00:00', '14:00:00', '07:30:00')");
    }

    if ($pdo->query("SELECT COUNT(*) FROM tabel_users WHERE role='admin'")->fetchColumn() == 0) {
        $pdo->prepare("INSERT INTO tabel_users (nama, nip, username, password, role) VALUES (?, ?, ?, ?, ?)")
            ->execute(['Administrator', '000000000', 'admin', password_hash('admin123', PASSWORD_DEFAULT), 'admin']);
    }

    if (totalGuru($pdo) < 19) {
        $gurus = [
            ['Ahmad Fauzi','198001011','ahmad.fauzi'],['Siti Aminah','198002022','siti.aminah'],['Budi Pratama','198003033','budi.pratama'],['Dewi Lestari','198004044','dewi.lestari'],['Eko Suryanto','198005055','eko.suryanto'],['Fitri Handayani','198006066','fitri.handayani'],['Gunawan Wibowo','198007077','gunawan.wibowo'],['Hesti Purwanti','198008088','hesti.purwanti'],['Irfan Hakim','198009099','irfan.hakim'],['Joko Susilo','198010101','joko.susilo'],['Kartika Sari','198011112','kartika.sari'],['Lukman Hakim','198012123','lukman.hakim'],['Mega Wulandari','198013134','mega.wulandari'],['Nugroho Adi','198014145','nugroho.adi'],['Oktavia Rini','198015156','oktavia.rini'],['Putra Mahardika','198016167','putra.mahardika'],['Rina Agustina','198017178','rina.agustina'],['Suparno','198018189','suparno'],['Titik Rahayu','198019190','titik.rahayu']
        ];
        $hash = password_hash('guru123', PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT IGNORE INTO tabel_users (nama, nip, jabatan, username, password, role) VALUES (?, ?, 'Guru', ?, ?, 'guru')");
        foreach ($gurus as $g) { $stmt->execute([$g[0], $g[1], $g[2], $hash]); }
    }
    $msg = "Instalasi Sukses! Database & 19 Guru siap pakai.";
} catch (Exception $e) { $msg = "Error: " . $e->getMessage(); }
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Instalasi Sukses</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><style>body{background:linear-gradient(135deg,#0f172a,#2563eb);min-height:100vh;display:flex;align-items:center;justify-content:center;color:#fff;font-family:sans-serif}.card-s{background:rgba(255,255,255,.1);backdrop-filter:blur(10px);padding:40px;border-radius:20px;max-width:500px;width:90%;text-align:center}</style></head><body><div class="card-s"><i class="fas fa-check-circle text-success fa-4x mb-3"></i><h2 class="fw-bold mb-3"><?=$msg?></h2><div class="bg-dark p-3 rounded-3 text-start small mb-4"><p class="fw-bold text-warning mb-1">Admin Login:</p><p>Username: <code>admin</code> | Pass: <code>admin123</code></p><p class="fw-bold text-warning mb-1">Guru Login (Contoh):</p><p>Username: <code>ahmad.fauzi</code> | Pass: <code>guru123</code></p></div><a href="login.php" class="btn btn-light btn-lg fw-bold w-100">Masuk Aplikasi</a></div></body></html>
PHP;

// ==========================================
// 4. LOGIN & LOGOUT
// ==========================================
 $files['logout.php'] = <<<'PHP'
<?php session_start(); session_destroy(); header('Location: login.php'); exit;
PHP;

 $files['index.php'] = <<<'PHP'
<?php header('Location: login.php'); exit;
PHP;

 $files['login.php'] = <<<'PHP'
<?php session_start(); require_once 'config/koneksi.php';
if(isset($_SESSION['user_id'])){header('Location:'.($_SESSION['role']==='admin'?'admin/dashboard.php':'guru/dashboard.php'));exit;}
 $error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    $u=trim($_POST['username']??''); $p=$_POST['password']??'';
    $stmt=$pdo->prepare("SELECT * FROM tabel_users WHERE username=? OR nip=?"); $stmt->execute([$u,$u]); $user=$stmt->fetch();
    if($user && password_verify($p,$user['password'])){$_SESSION['user_id']=$user['id'];$_SESSION['role']=$user['role'];header('Location:'.($user['role']==='admin'?'admin/dashboard.php':'guru/dashboard.php'));exit;}
    else{$error='Username/NIP atau Password salah!';}
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Login</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><link rel="stylesheet" href="assets/css/style.css"></head><body class="login-page"><div class="login-container"><div class="login-card"><div class="login-header"><div class="login-icon"><i class="fas fa-school"></i></div><h2>Absensi Guru</h2><p class="text-muted">Sistem Absensi Online</p></div><?php if($error):?><div class="alert alert-danger"><i class="fas fa-exclamation-circle me-2"></i><?=$error?></div><?php endif;?><form method="POST"><div class="mb-3"><label class="form-label fw-semibold"><i class="fas fa-user me-1 text-primary"></i> Username / NIP</label><input type="text" name="username" class="form-control form-control-lg" required autofocus></div><div class="mb-4"><label class="form-label fw-semibold"><i class="fas fa-lock me-1 text-primary"></i> Password</label><input type="password" name="password" class="form-control form-control-lg" required></div><button type="submit" class="btn btn-primary btn-lg w-100 fw-bold"><i class="fas fa-sign-in-alt me-2"></i>MASUK</button></form></div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
PHP;

// ==========================================
// 5. INCLUDES LAYOUTS
// ==========================================
 $files['includes/header_admin.php'] = <<<'PHP'
<?php require_once __DIR__.'/../config/koneksi.php'; require_once __DIR__.'/functions.php'; if(session_status()===PHP_SESSION_NONE)session_start(); if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='admin'){header('Location:../login.php');exit;} $sekolah=getSekolah($pdo); $admin=getUser($pdo,$_SESSION['user_id']); $pg=basename($_SERVER['PHP_SELF'],'.php'); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0"><title><?=$pageTitle??'Admin'?> - Absensi Guru</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><script src="https://cdn.jsdelivr.net/npm/chart.js"></script><link rel="stylesheet" href="../assets/css/style.css"></head><body class="admin-body"><div class="admin-sidebar" id="adminSidebar"><div class="sidebar-header"><div class="sidebar-logo"><i class="fas fa-school"></i></div><div><h6 class="mb-0 fw-bold text-white">Absensi Guru</h6><small class="text-white-50">Admin Panel</small></div></div><nav class="sidebar-nav"><a href="dashboard.php" class="sidebar-link <?=$pg==='dashboard'?'active':''?>"><i class="fas fa-tachometer-alt"></i> Dashboard</a><a href="guru.php" class="sidebar-link <?=$pg==='guru'?'active':''?>"><i class="fas fa-chalkboard-teacher"></i> Kelola Guru</a><a href="laporan.php" class="sidebar-link <?=$pg==='laporan'?'active':''?>"><i class="fas fa-file-alt"></i> Laporan</a><a href="pengaturan.php" class="sidebar-link <?=$pg==='pengaturan'?'active':''?>"><i class="fas fa-cog"></i> Pengaturan</a><div class="sidebar-divider"></div><a href="../logout.php" class="sidebar-link text-danger" onclick="return confirm('Yakin keluar?')"><i class="fas fa-sign-out-alt"></i> Logout</a></nav></div><div class="sidebar-overlay" id="sidebarOverlay" onclick="toggleSidebar()"></div><div class="admin-main"><div class="admin-topbar"><button class="btn btn-link text-dark d-md-none me-2" onclick="toggleSidebar()"><i class="fas fa-bars fs-5"></i></button><div><h5 class="mb-0 fw-bold"><?=$pageTitle??'Dashboard'?></h5><small class="text-muted"><?=htmlspecialchars($sekolah['nama_sekolah']??'')?></small></div></div><div class="admin-content">
PHP;

 $files['includes/footer_admin.php'] = <<<'PHP'
</div></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script><script>function toggleSidebar(){document.getElementById("adminSidebar").classList.toggle("show");document.getElementById("sidebarOverlay").classList.toggle("show");}</script></body></html>
PHP;

 $files['includes/header_guru.php'] = <<<'PHP'
<?php require_once __DIR__.'/../config/koneksi.php'; require_once __DIR__.'/functions.php'; if(session_status()===PHP_SESSION_NONE)session_start(); if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='guru'){header('Location:../login.php');exit;} $sekolah=getSekolah($pdo); $guru=getUser($pdo,$_SESSION['user_id']); $absenHariIni=cekAbsenMasuk($pdo,$_SESSION['user_id']); $pg=basename($_SERVER['PHP_SELF'],'.php'); ?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0,maximum-scale=1.0,user-scalable=no"><title><?=$pageTitle??'Dashboard'?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><link rel="stylesheet" href="../assets/css/style.css"></head><body class="guru-body"><div class="guru-topbar"><div class="d-flex align-items-center gap-2"><div class="guru-topbar-logo"><i class="fas fa-school"></i></div><div><h6 class="mb-0 fw-bold text-white"><?=htmlspecialchars($sekolah['nama_sekolah']??'')?></h6><small class="text-white-50">Sistem Absensi</small></div></div></div><div class="guru-content">
PHP;

 $files['includes/footer_guru.php'] = <<<'PHP'
<div class="guru-menu-bar"><a href="dashboard.php" class="guru-menu-item <?=$pg==='dashboard'?'active':''?>"><i class="fas fa-home"></i><span>Beranda</span></a><a href="riwayat.php" class="guru-menu-item <?=$pg==='riwayat'?'active':''?>"><i class="fas fa-history"></i><span>Riwayat</span></a><a href="profil.php" class="guru-menu-item <?=$pg==='profil'?'active':''?>"><i class="fas fa-user"></i><span>Profil</span></a><a href="../logout.php" class="guru-menu-item" onclick="return confirm('Yakin keluar?')"><i class="fas fa-sign-out-alt"></i><span>Logout</span></a></div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>
PHP;

// ==========================================
// 6. ADMIN PAGES
// ==========================================
 $files['admin/dashboard.php'] = <<<'PHP'
<?php $pageTitle='Dashboard Admin'; require_once '../includes/header_admin.php'; $totalGuru=totalGuru($pdo); $stmt=$pdo->query("SELECT status, COUNT(*) as total FROM tabel_absensi WHERE tanggal=CURDATE() GROUP BY status"); $stats=[]; while($r=$stmt->fetch())$stats[$r['status']]=$r['total']; $hadir=$stats['Hadir']??0; $terlambat=$stats['Terlambat']??0; $tidakHadir=$totalGuru-$hadir-$terlambat; ?>
<div class="row g-3 mb-4"><div class="col-6 col-lg-3"><div class="stat-card stat-hadir"><div class="stat-icon"><i class="fas fa-user-check"></i></div><div class="stat-value"><?=$hadir?></div><div class="stat-label">Hadir</div></div></div><div class="col-6 col-lg-3"><div class="stat-card stat-terlambat"><div class="stat-icon"><i class="fas fa-clock"></i></div><div class="stat-value"><?=$terlambat?></div><div class="stat-label">Terlambat</div></div></div><div class="col-6 col-lg-3"><div class="stat-card stat-tidak"><div class="stat-icon"><i class="fas fa-user-times"></i></div><div class="stat-value"><?=max(0,$tidakHadir)?></div><div class="stat-label">Alpha</div></div></div><div class="col-6 col-lg-3"><div class="stat-card stat-total"><div class="stat-icon"><i class="fas fa-users"></i></div><div class="stat-value"><?=$totalGuru?></div><div class="stat-label">Total Guru</div></div></div></div>
<div class="row g-3 mb-4"><div class="col-lg-5"><div class="card shadow-sm border-0 h-100"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-chart-pie me-2 text-primary"></i>Distribusi Hari Ini</h6><canvas id="doughnutChart" height="250"></canvas></div></div></div><div class="col-lg-7"><div class="card shadow-sm border-0 h-100"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-chart-bar me-2 text-primary"></i>7 Hari Terakhir</h6><canvas id="barChart" height="250"></canvas></div></div></div></div>
<?php $list=$pdo->query("SELECT a.*,u.nama FROM tabel_absensi a JOIN tabel_users u ON a.user_id=u.id WHERE a.tanggal=CURDATE() ORDER BY a.jam_masuk ASC")->fetchAll(); ?>
<div class="card shadow-sm border-0"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-list me-2 text-primary"></i>Absensi Hari Ini</h6><?php if(empty($list)):?><div class="text-center text-muted py-4">Belum ada data</div><?php else:?><div class="table-responsive"><table class="table table-hover align-middle"><thead class="table-light"><tr><th>Nama</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead><tbody><?php foreach($list as $r):?><tr><td class="fw-semibold"><?=htmlspecialchars($r['nama'])?></td><td><?=$r['jam_masuk']?date('H:i',strtotime($r['jam_masuk'])):'-'?></td><td><?=$r['jam_pulang']?date('H:i',strtotime($r['jam_pulang'])):'-'?></td><td><span class="badge bg-<?=$r['status']==='Hadir'?'success':'warning text-dark'?>"><?=$r['status']?></span></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></div></div>
<script>new Chart(document.getElementById('doughnutChart'),{type:'doughnut',data:{labels:['Hadir','Terlambat','Alpha'],datasets:[{data:[<?=$hadir?>,<?=$terlambat?>,<?=max(0,$tidakHadir)?>],backgroundColor:['#22c55e','#f59e0b','#ef4444'],borderWidth:0}]},options:{plugins:{legend:{position:'bottom'}}}});
let bL=[],bH=[],bT=[],bA=[];<?php for($i=6;$i>=0;$i--){$tgl=date('Y-m-d',strtotime("-$i days"));$bS=[];$st=$pdo->prepare("SELECT status,COUNT(*)as t FROM tabel_absensi WHERE tanggal=? GROUP BY status");$st->execute([$tgl]);while($rw=$st->fetch())$bS[$rw['status']]=$rw['t']; echo "bL.push('".formatTanggalPendek($tgl)."');bH.push(".($bS['Hadir']??0).");bT.push(".($bS['Terlambat']??0).");bA.push(".($totalGuru-($bS['Hadir']??0)-($bS['Terlambat']??0)).");";}?>
new Chart(document.getElementById('barChart'),{type:'bar',data:{labels:bL,datasets:[{label:'Hadir',data:bH,backgroundColor:'#22c55e',borderRadius:4},{label:'Terlambat',data:bT,backgroundColor:'#f59e0b',borderRadius:4},{label:'Alpha',data:bA,backgroundColor:'#ef4444',borderRadius:4}]},options:{responsive:true,scales:{y:{beginAtZero:true,ticks:{stepSize:1}}},plugins:{legend:{position:'bottom'}}}});</script>
<?php require_once '../includes/footer_admin.php'; ?>
PHP;

 $files['admin/guru.php'] = <<<'PHP'
<?php $pageTitle='Kelola Guru'; require_once '../includes/header_admin.php'; $msg=''; if($_SERVER['REQUEST_METHOD']==='POST'){ $act=$_POST['act']??''; if($act==='tambah'&&totalGuru($pdo)<19){ $f='default.png'; if(isset($_FILES['foto'])&&$_FILES['foto']['error']===0){$f='guru_'.time().'.'.pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION);move_uploaded_file($_FILES['foto']['tmp_name'],'../uploads/foto/'.$f);} $h=password_hash($_POST['password'],PASSWORD_DEFAULT); $pdo->prepare("INSERT INTO tabel_users (nama,nip,jabatan,username,password,foto,role) VALUES(?,?,?,?,?,'guru')")->execute([trim($_POST['nama']),trim($_POST['nip']),trim($_POST['jabatan']??'Guru'),trim($_POST['username']),$h,$f]); $msg='Guru ditambahkan!';} if($act==='edit'){ $f=$_POST['foto_lama']; if(isset($_FILES['foto'])&&$_FILES['foto']['error']===0){$f='guru_'.time().'.'.pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION);move_uploaded_file($_FILES['foto']['tmp_name'],'../uploads/foto/'.$f);} if(!empty($_POST['password'])){$h=password_hash($_POST['password'],PASSWORD_DEFAULT);$pdo->prepare("UPDATE tabel_users SET nama=?,nip=?,jabatan=?,username=?,password=?,foto=? WHERE id=?")->execute([trim($_POST['nama']),trim($_POST['nip']),trim($_POST['jabatan']??'Guru'),trim($_POST['username']),$h,$f,$_POST['id']]);}else{$pdo->prepare("UPDATE tabel_users SET nama=?,nip=?,jabatan=?,username=?,foto=? WHERE id=?")->execute([trim($_POST['nama']),trim($_POST['nip']),trim($_POST['jabatan']??'Guru'),trim($_POST['username']),$f,$_POST['id']]);} $msg='Data diperbarui!';} if($act==='hapus'){$pdo->prepare("DELETE FROM tabel_users WHERE id=? AND role='guru'")->execute([$_POST['id']]);$msg='Dihapus!';}} $gurus=$pdo->query("SELECT * FROM tabel_users WHERE role='guru' ORDER BY nama")->fetchAll(); ?>
<?php if($msg):?><div class="alert alert-success alert-dismissible fade show"><i class="fas fa-check me-2"></i><?=$msg?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div><?php endif;?>
<div class="d-flex justify-content-between mb-3"><span class="badge bg-primary fs-6"><?=count($gurus)?>/19 Guru</span><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalTambah"><i class="fas fa-plus me-1"></i>Tambah</button></div>
<div class="card shadow-sm border-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Foto</th><th>Nama / NIP</th><th>Username</th><th>Aksi</th></tr></thead><tbody><?php foreach($gurus as $g): $fp=(file_exists('../uploads/foto/'.$g['foto'])&&$g['foto']!=='default.png')?'../uploads/foto/'.$g['foto']:'https://ui-avatars.com/api/?name='.urlencode($g['nama']).'&background=2563eb&color=fff&size=40';?><tr><td><img src="<?=$fp?>" class="rounded-circle" width="40" height="40"></td><td><div class="fw-semibold"><?=htmlspecialchars($g['nama'])?></div><small class="text-muted">NIP: <?=htmlspecialchars($g['nip'])?></small></td><td><?=htmlspecialchars($g['username'])?></td><td><button class="btn btn-sm btn-outline-primary me-1" data-bs-toggle="modal" data-bs-target="#edit<?=$g['id']?>"><i class="fas fa-edit"></i></button><form method="POST" style="display:inline"><input type="hidden" name="act" value="hapus"><input type="hidden" name="id" value="<?=$g['id']?>"><button class="btn btn-sm btn-outline-danger" onclick="return confirm('Hapus?')"><i class="fas fa-trash"></i></button></form></td></tr>
<div class="modal fade" id="edit<?=$g['id']?>" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" enctype="multipart/form-data"><input type="hidden" name="act" value="edit"><input type="hidden" name="id" value="<?=$g['id']?>"><input type="hidden" name="foto_lama" value="<?=$g['foto']?>"><div class="modal-header bg-primary text-white"><h5 class="modal-title">Edit Guru</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" value="<?=htmlspecialchars($g['nama'])?>" required></div><div class="mb-3"><label class="form-label">NIP</label><input type="text" name="nip" class="form-control" value="<?=htmlspecialchars($g['nip'])?>" required></div><div class="mb-3"><label class="form-label">Jabatan</label><input type="text" name="jabatan" class="form-control" value="<?=htmlspecialchars($g['jabatan'])?>"></div><div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" value="<?=htmlspecialchars($g['username'])?>" required></div><div class="mb-3"><label class="form-label">Password (Kosongkan jika tidak diubah)</label><input type="password" name="password" class="form-control"></div><div class="mb-3"><label class="form-label">Foto</label><input type="file" name="foto" class="form-control" accept="image/*"></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div></div>
<?php endforeach;?></tbody></table></div></div>
<div class="modal fade" id="modalTambah" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><form method="POST" enctype="multipart/form-data"><input type="hidden" name="act" value="tambah"><div class="modal-header bg-primary text-white"><h5 class="modal-title">Tambah Guru</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="mb-3"><label class="form-label">Nama</label><input type="text" name="nama" class="form-control" required></div><div class="mb-3"><label class="form-label">NIP</label><input type="text" name="nip" class="form-control" required></div><div class="mb-3"><label class="form-label">Jabatan</label><input type="text" name="jabatan" class="form-control" value="Guru"></div><div class="mb-3"><label class="form-label">Username</label><input type="text" name="username" class="form-control" required></div><div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div><div class="mb-3"><label class="form-label">Foto</label><input type="file" name="foto" class="form-control" accept="image/*"></div></div><div class="modal-footer"><button type="submit" class="btn btn-primary">Simpan</button></div></form></div></div></div>
<?php require_once '../includes/footer_admin.php'; ?>
PHP;

 $files['admin/pengaturan.php'] = <<<'PHP'
<?php $pageTitle='Pengaturan'; require_once '../includes/header_admin.php'; $sk=getSekolah($pdo); $pg=getPengaturan($pdo); if($_SERVER['REQUEST_METHOD']==='POST'){ $a=$_POST['act']??''; if($a==='sk'){ $pdo->prepare("UPDATE tabel_sekolah SET nama_sekolah=?,latitude=?,longitude=?,radius=? WHERE id=1")->execute([trim($_POST['nama_sekolah']),(float)$_POST['latitude'],(float)$_POST['longitude'],(int)$_POST['radius']]); } if($a==='jk'){ $pdo->prepare("UPDATE tabel_pengaturan SET jam_masuk=?,jam_pulang=?,batas_terlambat=? WHERE id=1")->execute([$_POST['jam_masuk'],$_POST['jam_pulang'],$_POST['batas_terlambat']]); } $sk=getSekolah($pdo); $pg=getPengaturan($pdo); echo '<div class="alert alert-success">Pengaturan disimpan!</div>'; } ?>
<div class="row g-3"><div class="col-lg-6"><div class="card shadow-sm border-0 h-100"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-school me-2 text-primary"></i>Data Sekolah & GPS</h6><form method="POST"><input type="hidden" name="act" value="sk"><div class="mb-3"><label class="form-label">Nama Sekolah</label><input type="text" name="nama_sekolah" class="form-control" value="<?=htmlspecialchars($sk['nama_sekolah'])?>" required></div><div class="row g-2 mb-3"><div class="col-6"><label class="form-label">Latitude</label><input type="number" step="0.0000001" name="latitude" class="form-control" value="<?=$sk['latitude']?>" required></div><div class="col-6"><label class="form-label">Longitude</label><input type="number" step="0.0000001" name="longitude" class="form-control" value="<?=$sk['longitude']?>" required></div></div><div class="mb-3"><label class="form-label">Radius Absensi (meter)</label><input type="number" name="radius" class="form-control" value="<?=$sk['radius']?>" required></div><button type="submit" class="btn btn-primary w-100">Simpan</button></form></div></div></div>
<div class="col-lg-6"><div class="card shadow-sm border-0 h-100"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-clock me-2 text-primary"></i>Jam Kerja</h6><form method="POST"><input type="hidden" name="act" value="jk"><div class="mb-3"><label class="form-label">Jam Masuk</label><input type="time" name="jam_masuk" class="form-control" value="<?=substr($pg['jam_masuk'],0,5)?>" required></div><div class="mb-3"><label class="form-label">Batas Terlambat</label><input type="time" name="batas_terlambat" class="form-control" value="<?=substr($pg['batas_terlambat'],0,5)?>" required></div><div class="mb-3"><label class="form-label">Jam Pulang</label><input type="time" name="jam_pulang" class="form-control" value="<?=substr($pg['jam_pulang'],0,5)?>" required></div><button type="submit" class="btn btn-primary w-100">Simpan</button></form></div></div></div></div>
<?php require_once '../includes/footer_admin.php'; ?>
PHP;

 $files['admin/laporan.php'] = <<<'PHP'
<?php $pageTitle='Rekap Absensi'; require_once '../includes/header_admin.php'; $f=$_GET['filter']??'harian'; $tg=$_GET['tanggal']??date('Y-m-d'); $bl=$_GET['bulan']??date('Y-m'); $sk=getSekolah($pdo);
if(isset($_GET['export'])){ $ex=$_GET['export']; if($f==='bulanan'){$stmt=$pdo->prepare("SELECT a.*,u.nama,u.nip FROM tabel_absensi a JOIN tabel_users u ON a.user_id=u.id WHERE DATE_FORMAT(a.tanggal,'%Y-%m')=? ORDER BY a.tanggal");$stmt->execute([$bl]);}else{$stmt=$pdo->prepare("SELECT a.*,u.nama,u.nip FROM tabel_absensi a JOIN tabel_users u ON a.user_id=u.id WHERE a.tanggal=?");$stmt->execute([$tg]);} $d=$stmt->fetchAll(); if($ex==='excel'){header("Content-Type:application/vnd.ms-excel");header("Content-Disposition:attachment;filename=laporan.xls");echo"<table border='1'><tr><th>No</th><th>Nama</th><th>NIP</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Jarak</th><th>Status</th></tr>";$i=1;foreach($d as$r){echo"<tr><td>".$i++."</td><td>{$r['nama']}</td><td>{$r['nip']}</td><td>{$r['tanggal']}</td><td>{$r['jam_masuk']}</td><td>{$r['jam_pulang']}</td><td>{$r['jarak']}m</td><td>{$r['status']}</td></tr>";}echo"</table>";exit;} if($ex==='pdf'){echo"<!DOCTYPE html><html><head><title>Cetak</title><style>body{font-family:Arial}table{width:100%;border-collapse:collapse}th,td{border:1px solid #000;padding:5px}</style></head><body onload='window.print()'><h3>Laporan Absensi - {$sk['nama_sekolah']}</h3><p>Periode: ".($f==='bulanan'?$bl:formatTanggal($tg))."</p><table><tr><th>No</th><th>Nama</th><th>NIP</th><th>Tgl</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr>";$i=1;foreach($d as$r){echo"<tr><td>".$i++."</td><td>{$r['nama']}</td><td>{$r['nip']}</td><td>{$r['tanggal']}</td><td>{$r['jam_masuk']}</td><td>{$r['jam_pulang']}</td><td>{$r['status']}</td></tr>";}echo"</table></body></html>";exit;} }
if($f==='bulanan'){$stmt=$pdo->prepare("SELECT a.*,u.nama,u.nip FROM tabel_absensi a JOIN tabel_users u ON a.user_id=u.id WHERE DATE_FORMAT(a.tanggal,'%Y-%m')=? ORDER BY a.tanggal DESC");$stmt->execute([$bl]);}else{$stmt=$pdo->prepare("SELECT a.*,u.nama,u.nip FROM tabel_absensi a JOIN tabel_users u ON a.user_id=u.id WHERE a.tanggal=? ORDER BY a.jam_masuk");$stmt->execute([$tg]);} $data=$stmt->fetchAll(); ?>
<div class="card shadow-sm border-0 mb-3"><div class="card-body"><form method="GET" class="row g-2 align-items-end"><div class="col-auto"><select name="filter" class="form-select form-select-sm"><option value="harian" <?=$f==='harian'?'selected':''?>>Harian</option><option value="bulanan" <?=$f==='bulanan'?'selected':''?>>Bulanan</option></select></div><div class="col-auto"><input type="date" name="tanggal" class="form-control form-control-sm" value="<?=$tg?>"></div><div class="col-auto"><button type="submit" class="btn btn-primary btn-sm"><i class="fas fa-search"></i></button></div></form></div></div>
<div class="d-flex gap-2 mb-3"><a href="?filter=<?=$f?>&tanggal=<?=$tg?>&bulan=<?=$bl?>&export=excel" class="btn btn-success btn-sm"><i class="fas fa-file-excel me-1"></i>Excel</a><a href="?filter=<?=$f?>&tanggal=<?=$tg?>&bulan=<?=$bl?>&export=pdf" class="btn btn-danger btn-sm" target="_blank"><i class="fas fa-file-pdf me-1"></i>PDF</a></div>
<div class="card shadow-sm border-0"><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead class="table-light"><tr><th>Nama</th><th>Tanggal</th><th>Masuk</th><th>Pulang</th><th>Status</th></tr></thead><tbody><?php foreach($data as $r):?><tr><td class="fw-semibold"><?=htmlspecialchars($r['nama'])?></td><td><?=formatTanggalPendek($r['tanggal'])?></td><td><?=$r['jam_masuk']?date('H:i',strtotime($r['jam_masuk'])):'-'?></td><td><?=$r['jam_pulang']?date('H:i',strtotime($r['jam_pulang'])):'-'?></td><td><span class="badge bg-<?=$r['status']==='Hadir'?'success':'warning text-dark'?>"><?=$r['status']?></span></td></tr><?php endforeach;?></tbody></table></div></div>
<?php require_once '../includes/footer_admin.php'; ?>
PHP;

// ==========================================
// 7. GURU PAGES
// ==========================================
 $files['guru/dashboard.php'] = <<<'PHP'
<?php $pageTitle='Dashboard'; require_once '../includes/header_guru.php'; $sudahMasuk=!empty($absenHariIni['jam_masuk']); $sudahPulang=!empty($absenHariIni['jam_pulang']); ?>
<div class="guru-profile-card"><div class="d-flex align-items-center gap-3"><?php $fp=(file_exists('../uploads/foto/'.$guru['foto'])&&$guru['foto']!=='default.png')?'../uploads/foto/'.$guru['foto']:'https://ui-avatars.com/api/?name='.urlencode($guru['nama']).'&background=2563eb&color=fff&size=64';?><img src="<?=$fp?>" class="guru-avatar" alt=""><div><h5 class="mb-0 fw-bold"><?=htmlspecialchars($guru['nama'])?></h5><p class="mb-0 text-muted small">NIP: <?=htmlspecialchars($guru['nip'])?></p><p class="mb-0 text-muted small"><?=htmlspecialchars($guru['jabatan'])?></p></div></div></div>
<div class="guru-clock-card"><div class="guru-time" id="realtimeClock">--:--:--</div><div class="guru-date" id="realtimeDate"><?=formatTanggal(date('Y-m-d'))?></div></div>
<div class="guru-status-card mt-3"><div class="guru-status-icon <?=$sudahMasuk?'status-masuk':'status-belum'?>"><i class="fas fa-<?=$sudahMasuk?'check-circle':'circle'?>"></i></div><div><?=$sudahMasuk?'Sudah Absen Masuk'.($sudahPulang?' & Pulang':''):'Belum Absen Hari Ini'?></div></div>
<div class="row g-3 mb-3 mt-1"><div class="col-6"><button class="btn btn-absen btn-absen-masuk w-100 <?=$sudahMasuk?'disabled':''?>" id="btnMasuk" <?=$sudahMasuk?'disabled':''?> onclick="lakukanAbsen('masuk')"><i class="fas fa-sign-in-alt d-block fs-3 mb-1"></i><span>Absen Masuk</span></button></div><div class="col-6"><button class="btn btn-absen btn-absen-pulang w-100 <?=(!$sudahMasuk||$sudahPulang)?'disabled':''?>" id="btnPulang" <?=(!$sudahMasuk||$sudahPulang)?'disabled':''?> onclick="lakukanAbsen('pulang')"><i class="fas fa-sign-out-alt d-block fs-3 mb-1"></i><span>Absen Pulang</span></button></div></div>
<div class="guru-gps-card" id="gpsStatus"><i class="fas fa-spinner fa-spin me-2"></i>Mengambil lokasi GPS...</div><div class="alert alert-danger d-none" id="gpsError"></div>
<div class="guru-loading d-none" id="loadingOverlay"><div class="spinner-border text-primary"></div><p class="mt-2 mb-0 fw-bold">Memproses...</p></div>
<?php require_once '../includes/footer_guru.php'; ?>
<script>
const SLAT=<?=getSekolah($pdo)['latitude']?>,SLNG=<?=getSekolah($pdo)['longitude']?>,SRAD=<?=getSekolah($pdo)['radius']?>;let uLat=null,uLng=null,gpsOk=false;
function updateClock(){const n=new Date();document.getElementById('realtimeClock').textContent=String(n.getHours()).padStart(2,'0')+':'+String(n.getMinutes()).padStart(2,'0')+':'+String(n.getSeconds()).padStart(2,'0');}setInterval(updateClock,1000);updateClock();
function haversine(l1,o1,l2,o2){const R=6371000,p1=l1*Math.PI/180,p2=l2*Math.PI/180,d1=(l2-l1)*Math.PI/180,d2=(o2-o1)*Math.PI/180,a=Math.sin(d1/2)*Math.sin(d1/2)+Math.cos(p1)*Math.cos(p2)*Math.sin(d2/2)*Math.sin(d2/2);return Math.round(R*2*Math.atan2(Math.sqrt(a),Math.sqrt(1-a))*100)/100;}
navigator.geolocation.getCurrentPosition(function(p){uLat=p.coords.latitude;uLng=p.coords.longitude;gpsOk=true;const j=haversine(uLat,uLng,SLAT,SLNG);if(j<=SRAD){document.getElementById('gpsStatus').innerHTML='<i class="fas fa-map-marker-alt text-success me-2"></i>Di area sekolah ('+j.toFixed(1)+' m)';document.getElementById('gpsStatus').className='guru-gps-card gps-ok';}else{document.getElementById('gpsStatus').innerHTML='<i class="fas fa-map-marker-alt text-danger me-2"></i>Di luar area! ('+j.toFixed(1)+' m)';document.getElementById('gpsStatus').className='guru-gps-card gps-out';document.getElementById('gpsError').innerHTML='<i class="fas fa-ban me-1"></i>Anda berada di luar area sekolah. Absensi tidak dapat dilakukan.';document.getElementById('gpsError').classList.remove('d-none');document.getElementById('btnMasuk').disabled=true;document.getElementById('btnPulang').disabled=true;}},function(e){document.getElementById('gpsStatus').innerHTML='<i class="fas fa-exclamation-triangle text-warning me-2"></i>Gagal ambil GPS. Aktifkan izin lokasi.';document.getElementById('btnMasuk').disabled=true;document.getElementById('btnPulang').disabled=true;},{enableHighAccuracy:true,timeout:15000,maximumAge:0});
function lakukanAbsen(tipe){if(!gpsOk){alert('GPS belum ready!');return;}const j=haversine(uLat,uLng,SLAT,SLNG);if(j>SRAD){alert('Di luar area sekolah!');return;}if(!confirm('Konfirmasi absen '+tipe+'?'))return;document.getElementById('loadingOverlay').classList.remove('d-none');const fd=new FormData();fd.append('tipe',tipe);fd.append('latitude',uLat);fd.append('longitude',uLng);fd.append('jarak',j);fetch('proses_absen.php',{method:'POST',body:fd}).then(r=>r.json()).then(d=>{document.getElementById('loadingOverlay').classList.add('d-none');alert(d.message);if(d.success)location.reload();}).catch(()=>{document.getElementById('loadingOverlay').classList.add('d-none');alert('Koneksi error');});}
</script>
PHP;

 $files['guru/proses_absen.php'] = <<<'PHP'
<?php session_start(); require_once __DIR__.'/../config/koneksi.php'; require_once __DIR__.'/../includes/functions.php'; header('Content-Type: application/json');
if(!isset($_SESSION['user_id'])||$_SESSION['role']!=='guru'){echo json_encode(['success'=>false,'message'=>'Sesi tidak valid']);exit;}
 $uid=$_SESSION['user_id']; $tipe=$_POST['tipe']??''; $lat=(float)($_POST['latitude']??0); $lng=(float)($_POST['longitude']??0);
 $sk=getSekolah($pdo); $jarakServer=haversineDistance($lat,$lng,$sk['latitude'],$sk['longitude']);
if($jarakServer>$sk['radius']){echo json_encode(['success'=>false,'message'=>'Di luar area sekolah!']);exit;}
 $pg=getPengaturan($pdo); $jamSekarang=date('H:i:s');
if($tipe==='masuk'){$ex=cekAbsenMasuk($pdo,$uid);if($ex&&$ex['jam_masuk']){echo json_encode(['success'=>false,'message'=>'Sudah absen masuk hari ini']);exit;}$status=($jamSekarang>$pg['batas_terlambat'])?'Terlambat':'Hadir';if($ex){$pdo->prepare("UPDATE tabel_absensi SET jam_masuk=?,latitude=?,longitude=?,jarak=?,status=? WHERE id=?")->execute([$jamSekarang,$lat,$lng,$jarakServer,$status,$ex['id']]);}else{$pdo->prepare("INSERT INTO tabel_absensi (user_id,tanggal,jam_masuk,latitude,longitude,jarak,status) VALUES(?,CURDATE(),?,?,?,?,?)")->execute([$uid,$jamSekarang,$lat,$lng,$jarakServer,$status]);}echo json_encode(['success'=>true,'message'=>'Absen masuk berhasil! Status: '.$status]);}
elseif($tipe==='pulang'){$ex=cekAbsenMasuk($pdo,$uid);if(!$ex||!$ex['jam_masuk']){echo json_encode(['success'=>false,'message'=>'Belum absen masuk']);exit;}if($ex['jam_pulang']){echo json_encode(['success'=>false,'message'=>'Sudah absen pulang']);exit;}$pdo->prepare("UPDATE tabel_absensi SET jam_pulang=?,latitude=?,longitude=?,jarak=? WHERE id=?")->execute([$jamSekarang,$lat,$lng,$jarakServer,$ex['id']]);echo json_encode(['success'=>true,'message'=>'Absen pulang berhasil!']);}
?>
PHP;

 $files['guru/riwayat.php'] = <<<'PHP'
<?php $pageTitle='Riwayat'; require_once '../includes/header_guru.php'; $stmt=$pdo->prepare("SELECT * FROM tabel_absensi WHERE user_id=? ORDER BY tanggal DESC LIMIT 30"); $stmt->execute([$_SESSION['user_id']]); $data=$stmt->fetchAll(); ?>
<h6 class="fw-bold mb-3"><i class="fas fa-history me-2 text-primary"></i>Riwayat 30 Hari Terakhir</h6>
<?php if(empty($data)):?><div class="text-center text-muted py-4">Belum ada data</div><?php else:?><div class="list-group"><?php foreach($data as $r):?><div class="list-group-item"><div class="d-flex justify-content-between align-items-center"><div><div class="fw-semibold"><?=formatTanggal($r['tanggal'])?></div><small class="text-muted">Masuk: <b><?=$r['jam_masuk']?date('H:i',strtotime($r['jam_masuk'])):'-'?></b> | Pulang: <b><?=$r['jam_pulang']?date('H:i',strtotime($r['jam_pulang'])):'-'?></b></small></div><span class="badge bg-<?=$r['status']==='Hadir'?'success':'warning text-dark'?>"><?=$r['status']?></span></div></div><?php endforeach;?></div><?php endif;?>
<?php require_once '../includes/footer_guru.php'; ?>
PHP;

 $files['guru/profil.php'] = <<<'PHP'
<?php $pageTitle='Profil'; require_once '../includes/header_guru.php'; $msg=''; if($_SERVER['REQUEST_METHOD']==='POST'){ if(!empty($_POST['password_baru'])&&$_POST['password_baru']===$_POST['konfirmasi']){$pdo->prepare("UPDATE tabel_users SET password=? WHERE id=?")->execute([password_hash($_POST['password_baru'],PASSWORD_DEFAULT),$_SESSION['user_id']]);$msg='Password diubah!';} if(isset($_FILES['foto'])&&$_FILES['foto']['error']===0){$f='guru_'.$_SESSION['user_id'].'_'.time().'.'.pathinfo($_FILES['foto']['name'],PATHINFO_EXTENSION);if(move_uploaded_file($_FILES['foto']['tmp_name'],'../uploads/foto/'.$f)){$pdo->prepare("UPDATE tabel_users SET foto=? WHERE id=?")->execute([$f,$_SESSION['user_id']]);$guru=getUser($pdo,$_SESSION['user_id']);$msg='Foto diperbarui!';}} } ?>
<?php if($msg):?><div class="alert alert-success"><?=$msg?></div><?php endif;?>
<div class="guru-profile-card text-center"><?php $fp=(file_exists('../uploads/foto/'.$guru['foto'])&&$guru['foto']!=='default.png')?'../uploads/foto/'.$guru['foto']:'https://ui-avatars.com/api/?name='.urlencode($guru['nama']).'&background=2563eb&color=fff&size=80';?><img src="<?=$fp?>" class="guru-avatar-lg mb-3" alt=""><h5 class="fw-bold"><?=htmlspecialchars($guru['nama'])?></h5><p class="text-muted">NIP: <?=htmlspecialchars($guru['nip'])?> | <?=htmlspecialchars($guru['jabatan'])?></p></div>
<div class="card shadow-sm border-0 mt-3"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-key me-2 text-primary"></i>Ubah Password</h6><form method="POST"><div class="mb-3"><input type="password" name="password_baru" class="form-control" placeholder="Password baru (min 6)" minlength="6"></div><div class="mb-3"><input type="password" name="konfirmasi" class="form-control" placeholder="Ulangi password"></div><button type="submit" class="btn btn-primary w-100 btn-sm">Ubah Password</button></form></div></div>
<div class="card shadow-sm border-0 mt-3"><div class="card-body"><h6 class="fw-bold mb-3"><i class="fas fa-camera me-2 text-primary"></i>Ubah Foto</h6><form method="POST" enctype="multipart/form-data"><div class="mb-3"><input type="file" name="foto" class="form-control" accept="image/*" required></div><button type="submit" class="btn btn-outline-primary w-100 btn-sm">Upload Foto</button></form></div></div>
<?php require_once '../includes/footer_guru.php'; ?>
PHP;

// ==========================================
// 8. ASSETS (CSS)
// ==========================================
 $files['assets/css/style.css'] = <<<'CSS'
:root{--primary:#2563eb;--primary-dark:#1e3a5f;--success:#22c55e;--warning:#f59e0b;--danger:#ef4444;--bg:#f1f5f9;--card:#ffffff;--text:#1e293b;--text-muted:#64748b;--border:#e2e8f0;--sidebar-width:250px}*{margin:0;padding:0;box-sizing:border-box}body{font-family:'Segoe UI',sans-serif;background:var(--bg);color:var(--text)}
.login-page{background:linear-gradient(135deg,#0f172a,#1e3a5f,#2563eb);min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px}.login-container{width:100%;max-width:440px}.login-card{background:var(--card);border-radius:20px;padding:40px 32px;box-shadow:0 25px 60px rgba(0,0,0,.3)}.login-header{text-align:center;margin-bottom:32px}.login-icon{width:72px;height:72px;background:var(--primary);border-radius:20px;display:flex;align-items:center;justify-content:center;margin:0 auto 16px;font-size:32px;color:#fff}.login-header h2{font-weight:800;font-size:1.5rem}.login-card .form-control-lg{border-radius:12px;border:2px solid var(--border);padding:12px 16px}.login-card .btn-primary{background:var(--primary);border:none;border-radius:12px;padding:14px;font-weight:700}
.admin-body{min-height:100vh}.admin-sidebar{position:fixed;top:0;left:0;width:var(--sidebar-width);height:100vh;background:linear-gradient(180deg,#0f172a,#1e3a5f);z-index:1050;overflow-y:auto;padding-bottom:20px}.sidebar-header{display:flex;align-items:center;gap:12px;padding:20px;border-bottom:1px solid rgba(255,255,255,.1)}.sidebar-logo{width:42px;height:42px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;color:#fff}.sidebar-nav{padding:16px 12px}.sidebar-link{display:flex;align-items:center;gap:12px;padding:12px 16px;color:rgba(255,255,255,.7);text-decoration:none;border-radius:10px;margin-bottom:4px;font-size:14px;font-weight:500}.sidebar-link:hover{background:rgba(255,255,255,.1);color:#fff}.sidebar-link.active{background:var(--primary);color:#fff;box-shadow:0 4px 12px rgba(37,99,235,.4)}.sidebar-divider{height:1px;background:rgba(255,255,255,.1);margin:12px 0}.sidebar-overlay{display:none;position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(0,0,0,.5);z-index:1040}.sidebar-overlay.show{display:block}.admin-main{margin-left:var(--sidebar-width);min-height:100vh}.admin-topbar{position:sticky;top:0;z-index:1020;background:var(--card);padding:16px 24px;border-bottom:1px solid var(--border);display:flex;justify-content:space-between;align-items:center}.admin-content{padding:24px}
.stat-card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06);border-left:4px solid transparent;margin-bottom:10px}.stat-hadir{border-left-color:var(--success)}.stat-terlambat{border-left-color:var(--warning)}.stat-tidak{border-left-color:var(--danger)}.stat-total{border-left-color:var(--primary)}.stat-icon{font-size:24px;margin-bottom:8px}.stat-hadir .stat-icon{color:var(--success)}.stat-terlambat .stat-icon{color:var(--warning)}.stat-tidak .stat-icon{color:var(--danger)}.stat-total .stat-icon{color:var(--primary)}.stat-value{font-size:28px;font-weight:800;line-height:1;margin-bottom:4px}.stat-label{font-size:13px;color:var(--text-muted);font-weight:500;text-transform:uppercase}
.guru-body{background:var(--bg);padding-bottom:80px}.guru-topbar{position:sticky;top:0;z-index:1020;background:linear-gradient(135deg,var(--primary-dark),var(--primary));padding:16px 20px;color:#fff;box-shadow:0 4px 12px rgba(37,99,235,.3)}.guru-topbar-logo{width:40px;height:40px;background:rgba(255,255,255,.2);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px}.guru-content{padding:20px;max-width:500px;margin:0 auto}.guru-profile-card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 2px 8px rgba(0,0,0,.06)}.guru-avatar{width:56px;height:56px;border-radius:50%;object-fit:cover;border:3px solid var(--primary-light)}.guru-avatar-lg{width:90px;height:90px;border-radius:50%;object-fit:cover;border:4px solid var(--primary-light);margin:0 auto;display:block}.guru-clock-card{background:linear-gradient(135deg,var(--primary-dark),var(--primary));color:#fff;text-align:center;border-radius:16px;padding:24px;margin-top:16px;box-shadow:0 8px 20px rgba(37,99,235,.3)}.guru-time{font-size:48px;font-weight:800;letter-spacing:2px;font-variant-numeric:tabular-nums}.guru-date{font-size:14px;opacity:.9;margin-top:4px}.guru-status-card{background:var(--card);border-radius:12px;padding:16px;margin-top:16px;display:flex;align-items:center;gap:12px;font-weight:600;box-shadow:0 2px 8px rgba(0,0,0,.06)}.guru-status-icon{font-size:24px}.status-belum{color:var(--text-muted)}.status-masuk{color:var(--success)}
.btn-absen{border-radius:16px;padding:20px 10px;font-weight:700;text-align:center;border:2px solid transparent;box-shadow:0 4px 12px rgba(0,0,0,.08)}.btn-absen-masuk{background:#eff6ff;color:var(--primary);border-color:#bfdbfe}.btn-absen-pulang{background:#fff7ed;color:#ea580c;border-color:#fed7aa}.btn-absen.disabled{opacity:.5;cursor:not-allowed;box-shadow:none}
.guru-gps-card{background:var(--card);border-radius:12px;padding:14px 16px;font-size:13px;font-weight:500;box-shadow:0 2px 8px rgba(0,0,0,.06);margin-bottom:16px;border-left:4px solid var(--border)}.guru-gps-card.gps-ok{border-left-color:var(--success);background:#f0fdf4;color:#166534}.guru-gps-card.gps-out{border-left-color:var(--danger);background:#fef2f2;color:#991b1b}.guru-loading{position:fixed;top:0;left:0;right:0;bottom:0;background:rgba(255,255,255,.9);z-index:9999;display:none;flex-direction:column;align-items:center;justify-content:center}.guru-loading.d-none{display:none}
.guru-menu-bar{position:fixed;bottom:0;left:0;right:0;background:var(--card);border-top:1px solid var(--border);display:flex;justify-content:space-around;padding:8px 0;box-shadow:0 -4px 12px rgba(0,0,0,.05);z-index:1020}.guru-menu-item{display:flex;flex-direction:column;align-items:center;color:var(--text-muted);text-decoration:none;font-size:11px;font-weight:600;padding:4px 12px}.guru-menu-item i{font-size:20px;margin-bottom:2px}.guru-menu-item.active{color:var(--primary)}
@media(max-width:767.98px){.admin-sidebar{transform:translateX(-100%)}.admin-sidebar.show{transform:translateX(0)}.admin-main{margin-left:0}.admin-content{padding:16px}.guru-time{font-size:36px}}
.card{border-radius:12px;border:none}.badge{font-weight:600;padding:6px 12px;border-radius:6px}.table th{font-size:12px;text-transform:uppercase;letter-spacing:.5px}
CSS;

 $files['assets/js/app.js'] = <<<'JS'
JS;

// ============================================
// EKSEKUSI PEMBUATAN FILE OTOMATIS
// ============================================
 $created = 0;
foreach ($files as $path => $content) {
    if (file_put_contents($path, $content) !== false) { $created++; }
}
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Setup Sukses</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"><style>body{background:linear-gradient(135deg,#0f172a,#1e3a5f,#2563eb);min-height:100vh;display:flex;align-items:center;justify-content:center;color:#fff;font-family:sans-serif}.card-s{background:rgba(255,255,255,.1);backdrop-filter:blur(10px);padding:40px;border-radius:20px;max-width:500px;width:90%;text-align:center}</style></head><body><div class="card-s"><i class="fas fa-check-circle text-success fa-4x mb-3"></i><h1 class="fw-bold mb-2">Aplikasi Dibuat!</h1><p class="text-light mb-4"><?=$created?> file berhasil digenerate otomatis.<br>Klik tombol di bawah untuk mengisi Database & 19 Data Guru.</p><a href="install.php" class="btn btn-light btn-lg fw-bold px-5 shadow"><i class="fas fa-rocket me-2"></i>Install Database Sekarang</a></div></body></html>