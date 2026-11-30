<?php
// Partial form dipakai oleh tambah.php dan edit.php. Membutuhkan: $d (nilai), $errors, $judul
function f_input($label, $name, $d, $type = 'text', $attr = '', $col = 6) {
    echo '<div class="col-md-' . $col . '"><label class="form-label">' . $label . '</label>'
       . '<input type="' . $type . '" name="' . $name . '" class="form-control" value="' . e($d[$name] ?? '') . '" ' . $attr . '></div>';
}
function f_select($label, $name, $d, $opsi, $attr = '', $col = 6) {
    echo '<div class="col-md-' . $col . '"><label class="form-label">' . $label . '</label>'
       . '<select name="' . $name . '" class="form-select" ' . $attr . '><option value="">-- Pilih --</option>';
    foreach ($opsi as $o) {
        $sel = (($d[$name] ?? '') === $o) ? 'selected' : '';
        echo '<option value="' . e($o) . '" ' . $sel . '>' . e($o) . '</option>';
    }
    echo '</select></div>';
}
?>
<h3 class="mb-3"><?= e($judul) ?></h3>
<?php if (!empty($errors)): ?>
  <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $er) echo '<li>' . e($er) . '</li>'; ?></ul></div>
<?php endif; ?>
<form method="post" enctype="multipart/form-data" class="card shadow-sm card-body">
  <div class="row g-3">
    <div class="col-12">
      <label class="form-label">Foto (JPG/PNG/WEBP, maks 2 MB)</label>
      <input type="file" name="foto" class="form-control" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
      <?php if (!empty($d['foto'])): ?>
        <div class="mt-2"><img src="uploads/<?= e($d['foto']) ?>" style="height:80px" class="rounded border"> <small class="text-muted">Foto saat ini (kosongkan jika tidak ingin mengganti)</small></div>
      <?php endif; ?>
    </div>
    <?php
    f_input('Nama Lengkap *', 'nama_lengkap', $d, 'text', 'required');
    f_input('NIK (16 digit)', 'nik', $d, 'text', 'maxlength="16" pattern="\d{16}" inputmode="numeric"');
    f_select('Jenis Kelamin *', 'jenis_kelamin', $d, $JK, 'required');
    f_input('Email', 'email', $d, 'email');
    f_input('Tempat Lahir', 'tempat_lahir', $d);
    f_input('Tanggal Lahir', 'tanggal_lahir', $d, 'date');
    f_select('Agama', 'agama', $d, $AGAMA);
    f_select('Golongan Darah', 'golongan_darah', $d, $GOLDAR);
    f_input('Berat Badan (kg)', 'berat_badan', $d, 'number', 'step="0.01" min="0"');
    f_input('Tinggi Badan (cm)', 'tinggi_badan', $d, 'number', 'step="0.01" min="0"');
    f_input('Tahun Masuk', 'tahun_masuk', $d, 'number', 'min="1990" max="2100"');
    f_select('Bulan Masuk', 'bulan_masuk', $d, $BULAN);
    f_select('Tingkatan Sabuk', 'tingkatan_sabuk', $d, $SABUK);
    f_input('No. Registrasi PBTI', 'no_reg_pbti', $d);
    f_select('Kelas yang Diikuti di Arok', 'kelas_diikuti', $d, $KELAS, '', 12);
    ?>
    <div class="col-12">
      <label class="form-label">Alamat Domisili</label>
      <textarea name="alamat_domisili" rows="3" class="form-control"><?= e($d['alamat_domisili'] ?? '') ?></textarea>
    </div>
    <div class="col-12"><hr><h6>Data Wali</h6></div>
    <?php
    f_input('Nama Wali', 'nama_wali', $d);
    f_select('Hubungan Wali', 'hubungan_wali', $d, $HUBWALI);
    f_input('Pekerjaan Wali', 'pekerjaan_wali', $d);
    f_input('No. HP Wali', 'no_hp_wali', $d, 'tel');
    ?>
  </div>
  <div class="mt-4 d-flex gap-2">
    <button type="submit" class="btn btn-success"><i class="bi bi-save"></i> Simpan</button>
    <a href="data_siswa.php" class="btn btn-secondary">Batal</a>
  </div>
</form>
