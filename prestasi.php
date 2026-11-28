<?php
require 'koneksi.php';

$sid = (int)($_GET['siswa_id'] ?? $_POST['siswa_id'] ?? 0);
$st = $pdo->prepare("SELECT id, nama_lengkap FROM siswa WHERE id = ?");
$st->execute([$sid]);
$siswa = $st->fetch();
if (!$siswa) { flash('Data siswa tidak ditemukan.'); header('Location: data_siswa.php'); exit; }

$CABANG = ['Kyorugi', 'Poomsae'];
$JENIS  = ['Prestasi' => 'Prestasi', 'Pemula' => 'Pemula (semi prestasi)'];
$JUARA  = ['Juara 1', 'Juara 2', 'Juara 3'];

$errors = [];
$d = ['nama_kejuaraan' => '', 'tahun' => date('Y'), 'cabang' => '', 'jenis_kelas' => '', 'kategori' => '', 'juara' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($d as $k => $v) $d[$k] = trim($_POST[$k] ?? '');

    if ($d['nama_kejuaraan'] === '') $errors[] = 'Nama kejuaraan wajib diisi.';
    if (!preg_match('/^(19|20)\d{2}$/', $d['tahun'])) $errors[] = 'Tahun kejuaraan tidak valid.';
    if (!in_array($d['cabang'], $CABANG, true)) $errors[] = 'Pilih kelas: Kyorugi atau Poomsae.';
    if (!isset($JENIS[$d['jenis_kelas']])) $errors[] = 'Pilih jenis kelas: Prestasi atau Pemula.';
    if ($d['kategori'] === '') $errors[] = $d['cabang'] === 'Kyorugi' ? 'Kelas under (U-) wajib diisi.' : 'Geup yang didaftarkan wajib diisi.';
    if (mb_strlen($d['kategori']) > 50) $errors[] = 'Kategori maksimal 50 karakter.';
    if (!in_array($d['juara'], $JUARA, true)) $errors[] = 'Pilih juara.';

    $foto = false;
    if (!$errors) {
        $fe = '';
        $foto = simpan_piagam($_FILES['foto_piagam'] ?? null, $fe);
        if ($foto === false) $errors[] = $fe;
    }
    if (!$errors) {
        try {
            $pdo->prepare("INSERT INTO prestasi_siswa (siswa_id, nama_kejuaraan, tahun, cabang, jenis_kelas, kategori, juara, foto_piagam)
                           VALUES (?,?,?,?,?,?,?,?)")
                ->execute([$sid, $d['nama_kejuaraan'], $d['tahun'], $d['cabang'], $d['jenis_kelas'], $d['kategori'], $d['juara'], $foto]);
            flash('Prestasi berhasil ditambahkan.');
            header('Location: detail.php?id=' . $sid);
            exit;
        } catch (PDOException $ex) {
            hapus_piagam($foto);   // jangan tinggalkan file yatim
            $errors[] = 'Gagal menyimpan: ' . $ex->getMessage();
        }
    }
}

head('Tambah Prestasi');
?>
<h3 class="mb-1">Tambah Prestasi</h3>
<p class="text-muted">Siswa: <strong><?= e($siswa['nama_lengkap']) ?></strong></p>

<?php if ($errors): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
<?php endif; ?>

<form method="post" enctype="multipart/form-data" class="card shadow-sm card-body">
  <input type="hidden" name="siswa_id" value="<?= (int)$sid ?>">
  <div class="row g-3">
    <div class="col-md-8">
      <label class="form-label">Nama Kejuaraan *</label>
      <input name="nama_kejuaraan" class="form-control" required value="<?= e($d['nama_kejuaraan']) ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Tahun Kejuaraan *</label>
      <input type="number" name="tahun" class="form-control" min="1990" max="2100" required value="<?= e($d['tahun']) ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Kelas yang Diikuti *</label>
      <select name="cabang" id="cabang" class="form-select" required>
        <option value="">-- Pilih --</option>
        <?php foreach ($CABANG as $o) echo '<option' . ($d['cabang'] === $o ? ' selected' : '') . '>' . e($o) . '</option>'; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label">Jenis Kelas *</label>
      <select name="jenis_kelas" class="form-select" required>
        <option value="">-- Pilih --</option>
        <?php foreach ($JENIS as $v => $l) echo '<option value="' . e($v) . '"' . ($d['jenis_kelas'] === $v ? ' selected' : '') . '>' . e($l) . '</option>'; ?>
      </select>
    </div>
    <div class="col-md-4">
      <label class="form-label" id="lab_kategori">Kategori *</label>
      <input name="kategori" id="kategori" class="form-control" maxlength="50" required value="<?= e($d['kategori']) ?>">
    </div>
    <div class="col-md-4">
      <label class="form-label">Juara *</label>
      <select name="juara" class="form-select" required>
        <option value="">-- Pilih --</option>
        <?php foreach ($JUARA as $o) echo '<option' . ($d['juara'] === $o ? ' selected' : '') . '>' . e($o) . '</option>'; ?>
      </select>
    </div>
    <div class="col-md-8">
      <label class="form-label">Foto Piagam Penghargaan * (JPG/PNG/WEBP, maks 3 MB)</label>
      <input type="file" name="foto_piagam" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required>
    </div>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button class="btn btn-success"><i class="bi bi-save"></i> Simpan Prestasi</button>
    <a href="detail.php?id=<?= (int)$sid ?>" class="btn btn-secondary">Batal</a>
  </div>
</form>

<script>
// Label dan contoh isian mengikuti kelas yang dipilih
const cabang = document.getElementById('cabang'), kat = document.getElementById('kategori'), lab = document.getElementById('lab_kategori');
function ubahKategori() {
  if (cabang.value === 'Poomsae') { lab.textContent = 'Geup yang Didaftarkan *'; kat.placeholder = 'contoh: Geup 7'; }
  else if (cabang.value === 'Kyorugi') { lab.textContent = 'Kelas Under (U-) *'; kat.placeholder = 'contoh: U-45'; }
  else { lab.textContent = 'Kategori * (pilih kelas dulu)'; kat.placeholder = ''; }
}
cabang.addEventListener('change', ubahKategori);
ubahKategori();
</script>
<?php foot(); ?>