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