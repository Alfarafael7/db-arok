<?php
session_start();

try {
    $pdo = new PDO('mysql:host=localhost;dbname=db_arok_taekwondo;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
} catch (PDOException $ex) {
    die('Koneksi database gagal: ' . htmlspecialchars($ex->getMessage()));
}

$FIELDS = ['tahun_masuk','bulan_masuk','email','nama_lengkap','nik','jenis_kelamin','tempat_lahir',
           'tanggal_lahir','agama','golongan_darah','berat_badan','tinggi_badan','alamat_domisili',
           'tingkatan_sabuk','no_reg_pbti','nama_wali','hubungan_wali','pekerjaan_wali','no_hp_wali','kelas_diikuti'];
$BULAN  = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$SABUK = [];
foreach (range(10, 1) as $n) $SABUK[] = "Geup-$n";   // Geup-10 sampai Geup-1
foreach (range(1, 9)  as $n) $SABUK[] = "Dan-$n";    // Dan-1 sampai Dan-9
$AGAMA  = ['Islam','Kristen','Katolik','Hindu','Buddha','Konghucu','Lainnya'];
$JK     = ['Laki-laki','Perempuan'];
$GOLDAR = ['A','B','AB','O','A+','A-','B+','B-','AB+','AB-','O+','O-','-'];
$HUBWALI= ['Ayah','Ibu','Adik','Kakak','Lainnya'];
$KELAS = ['Pra-Cadet', 'Super Cadet', 'Cadet - Junior - Senior'];

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function badge_sabuk($s) {
    if (!$s) return '<span class="badge bg-secondary">-</span>';

    // tingkat => [nama sabuk, warna utama, warna strip, jumlah strip, warna teks]
    $geup = [
        10 => ['Putih',               '#ffffff', null,      0, '#212529'],
        9  => ['Kuning',              '#ffc107', null,      0, '#212529'],
        8  => ['Kuning strip Hijau',  '#ffc107', '#198754', 1, '#212529'],
        7  => ['Hijau',               '#198754', null,      0, '#ffffff'],
        6  => ['Hijau strip Biru',    '#198754', '#0d6efd', 1, '#ffffff'],
        5  => ['Biru',                '#0d6efd', null,      0, '#ffffff'],
        4  => ['Biru strip Merah',    '#0d6efd', '#dc3545', 1, '#ffffff'],
        3  => ['Merah',               '#dc3545', null,      0, '#ffffff'],
        2  => ['Merah strip Hitam 1', '#dc3545', '#212529', 1, '#ffffff'],
        1  => ['Merah strip Hitam 2', '#dc3545', '#212529', 2, '#ffffff'],
    ];

    if (preg_match('/^Geup-(\d+)$/i', $s, $m) && isset($geup[(int)$m[1]])) {
        [$nama, $utama, $strip, $jumlah, $teks] = $geup[(int)$m[1]];
        if ($jumlah === 1) {
            $bg = "linear-gradient(180deg, $utama 0 68%, $strip 68% 100%)";
        } elseif ($jumlah === 2) {
            $bg = "linear-gradient(180deg, $utama 0 48%, $strip 48% 66%, $utama 66% 78%, $strip 78% 100%)";
        } else {
            $bg = $utama;
        }
        $style = "background:$bg;color:$teks;border:1px solid #adb5bd";
        $title = "Sabuk $nama";
    } elseif (preg_match('/^Dan-\d+$/i', $s)) {
        $style = 'background:#212529;color:#ffc107';
        $title = "Sabuk Hitam $s";
    } else {
        $style = 'background:#6c757d;color:#fff';
        $title = $s;
    }
    return '<span class="badge" style="' . $style . '" title="' . e($title) . '">' . e($s) . '</span>';
}

function ambil_input() {
    global $FIELDS;
    $d = [];
    foreach ($FIELDS as $f) { $d[$f] = trim($_POST[$f] ?? ''); }
    return $d;
}

function validasi($d) {
    global $JK, $GOLDAR, $HUBWALI;
    $err = [];
    if ($d['nama_lengkap'] === '') $err[] = 'Nama lengkap wajib diisi.';
    if (!in_array($d['jenis_kelamin'], $JK, true)) $err[] = 'Jenis kelamin wajib dipilih.';
    if ($d['nik'] !== '' && !preg_match('/^\d{16}$/', $d['nik'])) $err[] = 'NIK harus 16 digit angka.';
    if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $err[] = 'Format email tidak valid.';
    if ($d['tahun_masuk'] !== '' && !preg_match('/^(19|20)\d{2}$/', $d['tahun_masuk'])) $err[] = 'Tahun masuk tidak valid.';
    if ($d['tanggal_lahir'] !== '' && !strtotime($d['tanggal_lahir'])) $err[] = 'Tanggal lahir tidak valid.';
    if ($d['berat_badan'] !== '' && !is_numeric($d['berat_badan'])) $err[] = 'Berat badan harus angka.';
    if ($d['tinggi_badan'] !== '' && !is_numeric($d['tinggi_badan'])) $err[] = 'Tinggi badan harus angka.';
    if ($d['golongan_darah'] !== '' && !in_array($d['golongan_darah'], $GOLDAR, true)) $err[] = 'Golongan darah tidak valid.';
    if ($d['hubungan_wali'] !== '' && !in_array($d['hubungan_wali'], $HUBWALI, true)) $err[] = 'Hubungan wali tidak valid.';
    return $err;
}

// Ubah string kosong menjadi NULL / nilai default sebelum masuk database
function siapkan_db($d) {
    foreach ($d as $k => $v) { if ($v === '') $d[$k] = null; }
    if ($d['golongan_darah'] === null) $d['golongan_darah'] = '-';
    return $d;
}

// Return: nama file (sukses), null (tidak ada upload), false (gagal; pesan di $error)
function simpan_foto($file, &$error) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Upload foto gagal.'; return false; }
    if ($file['size'] > 2 * 1024 * 1024) { $error = 'Ukuran foto maksimal 2 MB.'; return false; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $izin = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($izin[$mime])) { $error = 'Format foto harus JPG, PNG, atau WEBP.'; return false; }
    $nama = uniqid('siswa_', true) . '.' . $izin[$mime];
    if (!move_uploaded_file($file['tmp_name'], __DIR__ . '/uploads/' . $nama)) {
        $error = 'Gagal menyimpan foto ke folder uploads.'; return false;
    }
    return $nama;
}

function hapus_foto($nama) {
    if ($nama) {
        $p = __DIR__ . '/uploads/' . basename($nama);
        if (is_file($p)) unlink($p);
    }
}

// Foto piagam disimpan di uploads/piagam/. Mengembalikan nama file, atau false (pesan di $error).
function simpan_piagam($file, &$error) {
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) { $error = 'Foto piagam wajib dilampirkan.'; return false; }
    if ($file['error'] !== UPLOAD_ERR_OK) { $error = 'Upload foto piagam gagal.'; return false; }
    if ($file['size'] > 3 * 1024 * 1024) { $error = 'Ukuran foto piagam maksimal 3 MB.'; return false; }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $izin = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($izin[$mime])) { $error = 'Format foto piagam harus JPG, PNG, atau WEBP.'; return false; }
    $dir = __DIR__ . '/uploads/piagam/';
    if (!is_dir($dir)) mkdir($dir, 0777, true);
    $nama = uniqid('piagam_', true) . '.' . $izin[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . $nama)) { $error = 'Gagal menyimpan foto piagam.'; return false; }
    return $nama;
}

function hapus_piagam($nama) {
    if ($nama) {
        $p = __DIR__ . '/uploads/piagam/' . basename($nama);
        if (is_file($p)) unlink($p);
    }
}


function flash($pesan = null) {
    if ($pesan !== null) { $_SESSION['flash'] = $pesan; return; }
    $p = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $p;
}

function head($judul) {
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>' . e($judul) . ' - Arok Taekwondo</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>body{background:#f5f6fa}.navbar{background:#8b0000}.foto-kecil{width:44px;height:44px;object-fit:cover;border-radius:50%}</style>
</head><body>
<nav class="navbar navbar-dark mb-4"><div class="container">
<a class="navbar-brand fw-bold" href="index.php"><i class="bi bi-shield-fill-check"></i> Arok Taekwondo</a>
<a class="btn btn-outline-light btn-sm" href="data_siswa.php">Database Siswa</a></div></nav>
<div class="container pb-5">';
    if ($f = flash()) echo '<div class="alert alert-success alert-dismissible fade show">' . e($f) . '<button class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function foot() {
    echo '</div><script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script></body></html>';
}
