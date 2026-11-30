<?php
require 'koneksi.php';

$q = trim($_GET['q'] ?? '');
$kelas = $_GET['kelas'] ?? '';
if (!in_array($kelas, $KELAS, true)) $kelas = '';

$daftarMasuk = array_map('strval', $pdo->query("SELECT DISTINCT tahun_masuk FROM siswa WHERE tahun_masuk IS NOT NULL ORDER BY tahun_masuk DESC")->fetchAll(PDO::FETCH_COLUMN));
$daftarLahir = array_map('strval', $pdo->query("SELECT DISTINCT YEAR(tanggal_lahir) FROM siswa WHERE tanggal_lahir IS NOT NULL ORDER BY 1 DESC")->fetchAll(PDO::FETCH_COLUMN));
$masuk = $_GET['masuk'] ?? '';
$bulan = $_GET['bulan'] ?? '';
$lahir = $_GET['lahir'] ?? '';
if (!in_array($masuk, $daftarMasuk, true)) $masuk = '';
if (!in_array($lahir, $daftarLahir, true)) $lahir = '';

// bulan yang tersedia hanya untuk tahun masuk yang dipilih
$daftarBulan = [];
if ($masuk !== '') {
    $cb = $pdo->prepare("SELECT DISTINCT bulan_masuk FROM siswa WHERE tahun_masuk = ? AND bulan_masuk IS NOT NULL");
    $cb->execute([$masuk]);
    $ada = $cb->fetchAll(PDO::FETCH_COLUMN);
    $daftarBulan = array_values(array_filter($BULAN, fn($b) => in_array($b, $ada, true)));
}
if (!in_array($bulan, $daftarBulan, true)) $bulan = '';

$where = [];
$params = [];
if ($q !== '') {
    $where[] = "(nama_lengkap LIKE ? OR nik LIKE ? OR no_reg_pbti LIKE ? OR kelas_diikuti LIKE ? OR tingkatan_sabuk LIKE ?)";
    $params = array_fill(0, 5, "%$q%");
}
if ($kelas !== '') {
    $where[] = "kelas_diikuti = ?";   // pencocokan persis
    $params[] = $kelas;
}

if ($masuk !== '') { $where[] = "tahun_masuk = ?"; $params[] = $masuk; }
if ($bulan !== '') { $where[] = "bulan_masuk = ?"; $params[] = $bulan; }
if ($lahir !== '') { $where[] = "YEAR(tanggal_lahir) = ?"; $params[] = $lahir; }

$sql = "SELECT * FROM siswa" . ($where ? " WHERE " . implode(' AND ', $where) : "") . " ORDER BY id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

$url = function (array $ubah = []) use ($q, $kelas, $masuk, $bulan, $lahir) {
  $p = array_merge(['q' => $q, 'kelas' => $kelas, 'masuk' => $masuk, 'bulan' => $bulan, 'lahir' => $lahir], $ubah);
  return 'data_siswa.php?' . http_build_query(array_filter($p, fn($v) => $v !== ''));
};
$link = fn($k) => $url(['kelas' => $k]);   // tombol kelas tetap memakai $link, jadi tidak perlu diubah


head('Data Siswa');
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h3 class="mb-0">Database Siswa</h3>
  <div class="d-flex gap-2">
    <a href="import_csv.php" class="btn btn-outline-primary"><i class="bi bi-file-earmark-arrow-up"></i> Import CSV</a>
    <a href="tambah.php" class="btn btn-success"><i class="bi bi-plus-lg"></i> Tambah Data (Create)</a>
  </div>
</div>

<form class="row g-2 mb-3" method="get">
  <input type="hidden" name="kelas" value="<?= e($kelas) ?>">
  <div class="col-md-6">
    <input type="text" name="q" value="<?= e($q) ?>" class="form-control" placeholder="Cari nama, NIK, No. Reg PBTI, kelas, atau sabuk...">
  </div>
  <input type="hidden" name="masuk" value="<?= e($masuk) ?>">
  <input type="hidden" name="bulan" value="<?= e($bulan) ?>">
  <input type="hidden" name="lahir" value="<?= e($lahir) ?>">
  <div class="col-auto"><button class="btn btn-danger"><i class="bi bi-search"></i> Cari</button></div>
  <?php if ($q !== '' || $kelas !== '' || $masuk !== '' || $bulan !== '' || $lahir !== ''): ?>
    <div class="col-auto"><a href="data_siswa.php" class="btn btn-outline-secondary">Reset</a></div><?php endif; ?>
</form>

<div class="mb-2 d-flex flex-wrap gap-2 align-items-center">
  <span class="small text-muted me-1">Tahun masuk:</span>
  <a href="<?= e($url(['masuk' => '', 'bulan' => ''])) ?>" class="btn btn-sm <?= $masuk === '' ? 'btn-danger' : 'btn-outline-danger' ?>">Semua</a>
  <?php foreach ($daftarMasuk as $y): ?>
    <a href="<?= e($url(['masuk' => $y, 'bulan' => ''])) ?>" class="btn btn-sm <?= $masuk === $y ? 'btn-danger' : 'btn-outline-danger' ?>"><?= e($y) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($masuk !== ''): ?>
<div class="mb-2 d-flex flex-wrap gap-2 align-items-center">
  <span class="small text-muted me-1">Bulan masuk <?= e($masuk) ?>:</span>
  <a href="<?= e($url(['bulan' => ''])) ?>" class="btn btn-sm <?= $bulan === '' ? 'btn-danger' : 'btn-outline-danger' ?>">Semua</a>
  <?php foreach ($daftarBulan as $b): ?>
    <a href="<?= e($url(['bulan' => $b])) ?>" class="btn btn-sm <?= $bulan === $b ? 'btn-danger' : 'btn-outline-danger' ?>"><?= e($b) ?></a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<form method="get" class="mb-3 d-flex flex-wrap gap-2 align-items-center">
  <?php foreach (['q' => $q, 'kelas' => $kelas, 'masuk' => $masuk, 'bulan' => $bulan] as $k => $v): ?>
    <?php if ($v !== ''): ?><input type="hidden" name="<?= $k ?>" value="<?= e($v) ?>"><?php endif; ?>
  <?php endforeach; ?>
  <span class="small text-muted me-1">Tahun lahir:</span>
  <select name="lahir" class="form-select form-select-sm w-auto" onchange="this.form.submit()">
    <option value="">Semua</option>
    <?php foreach ($daftarLahir as $o): ?><option <?= $lahir === $o ? 'selected' : '' ?>><?= e($o) ?></option><?php endforeach; ?>
  </select>
</form>

<div class="mb-3 d-flex flex-wrap gap-2">
  <a href="<?= e($link('')) ?>" class="btn btn-sm <?= $kelas === '' ? 'btn-danger' : 'btn-outline-danger' ?>">Semua Kelas</a>
  <?php foreach ($KELAS as $k): ?>
    <a href="<?= e($link($k)) ?>" class="btn btn-sm <?= $kelas === $k ? 'btn-danger' : 'btn-outline-danger' ?>"><?= e($k) ?></a>
  <?php endforeach; ?>
</div>

<div class="card shadow-sm">
  <div class="table-responsive">
    <table class="table table-hover table-striped align-middle text-nowrap mb-0">
      <thead class="table-dark">
        <tr>
          <th>No</th><th>Foto</th><th>Nama Lengkap</th><th>Tahun Masuk</th><th>Bulan Masuk</th><th>Email</th>
          <th>NIK</th><th>JK</th><th>Tempat Lahir</th><th>Tgl Lahir</th><th>Agama</th><th>Gol. Darah</th>
          <th>BB (kg)</th><th>TB (cm)</th><th>Alamat</th><th>Sabuk</th><th>No. Reg PBTI</th>
          <th>Nama Wali</th><th>Hubungan</th><th>Pekerjaan Wali</th><th>No. HP Wali</th><th>Kelas</th>
          <th class="text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$rows): ?>
        <tr><td colspan="23" class="text-center text-muted py-4">Belum ada data.</td></tr>
      <?php endif; ?>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><img class="foto-kecil" src="<?= $r['foto'] ? 'uploads/' . e($r['foto']) : 'https://ui-avatars.com/api/?background=8b0000&color=fff&name=' . urlencode($r['nama_lengkap']) ?>" alt="foto"></td>
          <td class="fw-semibold"><?= e($r['nama_lengkap']) ?></td>
          <td><?= e($r['tahun_masuk']) ?></td>
          <td><?= e($r['bulan_masuk']) ?></td>
          <td><?= e($r['email']) ?></td>
          <td><?= e($r['nik']) ?></td>
          <td><?= e($r['jenis_kelamin']) ?></td>
          <td><?= e($r['tempat_lahir']) ?></td>
          <td><?= e($r['tanggal_lahir']) ?></td>
          <td><?= e($r['agama']) ?></td>
          <td><?= e($r['golongan_darah']) ?></td>
          <td><?= e($r['berat_badan']) ?></td>
          <td><?= e($r['tinggi_badan']) ?></td>
          <td><?= e(mb_strimwidth((string)$r['alamat_domisili'], 0, 40, '...')) ?></td>
          <td><?= badge_sabuk($r['tingkatan_sabuk']) ?></td>
          <td><?= e($r['no_reg_pbti']) ?></td>
          <td><?= e($r['nama_wali']) ?></td>
          <td><?= e($r['hubungan_wali']) ?></td>
          <td><?= e($r['pekerjaan_wali']) ?></td>
          <td><?= e($r['no_hp_wali']) ?></td>
          <td><?= e($r['kelas_diikuti']) ?></td>
          <td class="text-center">
            <div class="btn-group btn-group-sm">
              <a href="detail.php?id=<?= (int)$r['id'] ?>" class="btn btn-info text-white" title="Detail"><i class="bi bi-eye"></i></a>
              <a href="edit.php?id=<?= (int)$r['id'] ?>" class="btn btn-warning" title="Edit"><i class="bi bi-pencil"></i></a>
              <a href="hapus.php?id=<?= (int)$r['id'] ?>" class="btn btn-danger" title="Hapus"
                 onclick="return confirm('Yakin ingin menghapus data ini?')"><i class="bi bi-trash"></i></a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>
<?php foot(); ?>
