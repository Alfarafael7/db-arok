<?php
require 'koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
$st->execute([$id]);
$s = $st->fetch();
if (!$s) { flash('Data siswa tidak ditemukan.'); header('Location: data_siswa.php'); exit; }

$foto = $s['foto'] ? 'uploads/' . e($s['foto'])
      : 'https://ui-avatars.com/api/?size=300&background=8b0000&color=fff&name=' . urlencode($s['nama_lengkap']);

head('Detail Siswa');
?>
<div class="card shadow border-0 mb-4">
  <div class="card-body p-4">
    <div class="row g-4 align-items-center">
      <div class="col-md-3 text-center">
        <img src="<?= $foto ?>" alt="Foto" class="img-fluid rounded-circle border border-4 border-danger" style="width:200px;height:200px;object-fit:cover">
      </div>
      <div class="col-md-9">
        <h2 class="fw-bold mb-1"><?= e($s['nama_lengkap']) ?></h2>
        <div class="mb-3 fs-5"><?= badge_sabuk($s['tingkatan_sabuk']) ?></div>
        <div class="row g-3">
          <div class="col-sm-6"><small class="text-muted d-block">No. Registrasi PBTI</small><strong><?= e($s['no_reg_pbti'] ?: '-') ?></strong></div>
          <div class="col-sm-6"><small class="text-muted d-block">Jenis Kelamin</small><strong><?= e($s['jenis_kelamin']) ?></strong></div>
          <div class="col-sm-6"><small class="text-muted d-block">Kelas di Arok</small><strong><?= e($s['kelas_diikuti'] ?: '-') ?></strong></div>
          <div class="col-sm-6"><small class="text-muted d-block">Alamat Domisili</small><strong><?= nl2br(e($s['alamat_domisili'] ?: '-')) ?></strong></div>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-md-6">
    <div class="card shadow-sm h-100"><div class="card-header bg-dark text-white">Data Pribadi</div>
      <ul class="list-group list-group-flush">
        <li class="list-group-item d-flex justify-content-between"><span>Tempat, Tgl Lahir</span><strong><?= e($s['tempat_lahir']) ?>, <?= e($s['tanggal_lahir']) ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>NIK</span><strong><?= e($s['nik'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Email</span><strong><?= e($s['email'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Agama</span><strong><?= e($s['agama'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Golongan Darah</span><strong><?= e($s['golongan_darah']) ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>TB / BB</span><strong><?= e($s['tinggi_badan'] ?: '-') ?> cm / <?= e($s['berat_badan'] ?: '-') ?> kg</strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Masuk Sejak</span><strong><?= e($s['bulan_masuk']) ?> <?= e($s['tahun_masuk']) ?></strong></li>
      </ul>
    </div>
  </div>
  <div class="col-md-6">
    <div class="card shadow-sm h-100"><div class="card-header bg-dark text-white">Data Wali Murid</div>
      <ul class="list-group list-group-flush">
        <li class="list-group-item d-flex justify-content-between"><span>Nama Wali</span><strong><?= e($s['nama_wali'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Hubungan</span><strong><?= e($s['hubungan_wali'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>Pekerjaan</span><strong><?= e($s['pekerjaan_wali'] ?: '-') ?></strong></li>
        <li class="list-group-item d-flex justify-content-between"><span>No. HP</span><strong><?= e($s['no_hp_wali'] ?: '-') ?></strong></li>
      </ul>
    </div>
  </div>
</div>

<div class="mt-4 d-flex gap-2">
  <a href="data_siswa.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Tabel</a>
  <a href="edit.php?id=<?= (int)$s['id'] ?>" class="btn btn-warning"><i class="bi bi-pencil"></i> Edit Data</a>
</div>
<?php foot(); ?>
