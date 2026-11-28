<?php
require 'koneksi.php';

if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="template_siswa.csv"');
    echo "\xEF\xBB\xBF" . implode(',', $FIELDS) . "\n";
    exit;
}

// ---------- fungsi bantu khusus import ----------
function kunci($s) { return preg_replace('/[^a-z0-9]/', '', strtolower($s)); }

// Mengenali header kolom (nama field asli ATAU header Google Form)
function petakan_kolom($h) {
    global $FIELDS;
    $h = trim(preg_replace('/^\xEF\xBB\xBF/', '', $h));
    if (in_array(strtolower($h), $FIELDS, true)) return strtolower($h);
    $k = kunci($h);
    $aturan = [
        'tahunmasuk' => 'tahun_masuk', 'bulanmasuk' => 'bulan_masuk',
        'timestamp' => '_timestamp', 'email' => 'email',
        'pekerjaan' => 'pekerjaan_wali', 'hubungan' => 'hubungan_wali',
        'hp' => 'no_hp_wali', 'telepon' => 'no_hp_wali', 'telp' => 'no_hp_wali', 'whatsapp' => 'no_hp_wali',
        'wali' => 'nama_wali', 'orangtua' => 'nama_wali',
        'namalengkap' => 'nama_lengkap', 'induk' => 'nik', 'nik' => 'nik',
        'jeniskelamin' => 'jenis_kelamin', 'tempatlahir' => 'tempat_lahir', 'tanggallahir' => 'tanggal_lahir',
        'agama' => 'agama', 'golongandarah' => 'golongan_darah',
        'beratbadan' => 'berat_badan', 'tinggibadan' => 'tinggi_badan', 'alamat' => 'alamat_domisili',
        'sabuk' => 'tingkatan_sabuk', 'registrasi' => 'no_reg_pbti', 'pbti' => 'no_reg_pbti',
        'kelas' => 'kelas_diikuti',
    ];
    foreach ($aturan as $kata => $field) {
        if (strpos($k, $kata) !== false) return $field;
    }
    return null;
}

// Timestamp Sheets (bulan/tanggal/tahun jam) -> [tahun, nama bulan]
function dari_timestamp($ts) {
    global $BULAN;
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})#', $ts, $m)) {
        $bln = ($m[1] <= 12) ? (int)$m[1] : (int)$m[2];
        if ($bln >= 1 && $bln <= 12) return [$m[3], $BULAN[$bln - 1]];
    }
    if (preg_match('#^(\d{4})-(\d{1,2})-(\d{1,2})#', $ts, $m) && $m[2] >= 1 && $m[2] <= 12) {
        return [$m[1], $BULAN[(int)$m[2] - 1]];
    }
    return null;
}

// Tanggal lahir -> yyyy-mm-dd. Strip/titik = hari-bulan-tahun. Garis miring tergantung $mdy.
function parse_tanggal($s, $mdy) {
    if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $s, $m)) { $y = $m[1]; $mo = $m[2]; $d = $m[3]; }
    elseif (preg_match('/^(\d{1,2})[-.](\d{1,2})[-.](\d{4})$/', $s, $m)) { $d = $m[1]; $mo = $m[2]; $y = $m[3]; }
    elseif (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $s, $m)) {
        $y = $m[3];
        if ($mdy && $m[1] <= 12) { $mo = $m[1]; $d = $m[2]; } else { $d = $m[1]; $mo = $m[2]; }
    } else return false;
    return checkdate((int)$mo, (int)$d, (int)$y) ? sprintf('%04d-%02d-%02d', $y, $mo, $d) : false;
}

// "Geup 10 / Sabuk Putih / ..." -> "Geup-10", "DAN 4" -> "Dan-4"
function ubah_sabuk($s) {
    if (preg_match('/ge?u?p\s*-?\s*(\d{1,2})/i', $s, $m)) return 'Geup-' . (int)$m[1];
    if (preg_match('/\bdan\s*-?\s*(\d{1,2})/i', $s, $m)) return 'Dan-' . (int)$m[1];
    return $s;
}

function pilih_cocok($field, $nilai, $opsi) {
    if ($field === 'jenis_kelamin') {
        $alias = ['l' => 'Laki-laki', 'laki' => 'Laki-laki', 'lakilaki' => 'Laki-laki', 'laki-laki' => 'Laki-laki',
                  'pria' => 'Laki-laki', 'p' => 'Perempuan', 'wanita' => 'Perempuan', 'perempuan' => 'Perempuan'];
        $v = str_replace(' ', '', strtolower(trim($nilai)));
        if (isset($alias[$v])) return $alias[$v];
    }
    foreach ($opsi as $o) {
        if ($field === 'kelas_diikuti') { if (kunci($o) === kunci($nilai)) return $o; }   // "Pra Cadet" = "Pra-Cadet"
        elseif (strcasecmp($o, trim($nilai)) === 0) return $o;
    }
    return null;
}

// ---------- proses upload ----------
$errors = [];
$info = '';
$kosong = '/^(-|–|belum( ada| punya| memiliki)?|tidak( ada| punya)?|n\/?a|null)$/iu';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mdy = ($_POST['format_tgl'] ?? 'mdy') === 'mdy';
    $mode = $_POST['mode'] ?? 'timpa';
    if (!in_array($mode, ['lewati', 'timpa', 'ganti'], true)) $mode = 'timpa';
    if ($mode === 'ganti' && empty($_POST['yakin'])) {
        $errors[] = 'Untuk mode "Ganti seluruh isi tabel", centang kotak konfirmasi terlebih dahulu.';
    }
    $f = $_FILES['csv'] ?? null;

    if ($errors) {
        // konfirmasi mode ganti belum dicentang: berhenti di sini
    } elseif (!$f || $f['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Pilih file CSV terlebih dahulu.';
    } elseif (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'csv') {
        $errors[] = 'File harus berformat .csv';
    } else {
        $fh = fopen($f['tmp_name'], 'r');
        $baris1 = preg_replace('/^\xEF\xBB\xBF/', '', (string)fgets($fh));
        rewind($fh);
        $sep = substr_count($baris1, ';') > substr_count($baris1, ',') ? ';' : ',';
        $head = fgetcsv($fh, 0, $sep) ?: [];

        $peta = []; $sudah = []; $diabaikan = [];
        foreach ($head as $i => $h) {
            $field = petakan_kolom((string)$h);
            if ($field && !isset($sudah[$field])) { $peta[$i] = $field; $sudah[$field] = true; }
            elseif (trim((string)$h) !== '') $diabaikan[] = trim((string)$h);
        }
        $info = 'Kolom dikenali: ' . implode(', ', array_diff($sudah ? array_keys($sudah) : [], ['_timestamp']))
              . ($diabaikan ? '. Kolom diabaikan: ' . implode(', ', $diabaikan) : '') . '.';

        if (!isset($sudah['nama_lengkap'], $sudah['jenis_kelamin'])) {
            $errors[] = 'Kolom nama dan jenis kelamin tidak ditemukan di baris pertama. Pastikan baris pertama berisi judul kolom.';
        } else {
            $pilihan = ['jenis_kelamin' => $JK, 'agama' => $AGAMA, 'golongan_darah' => $GOLDAR,
                        'hubungan_wali' => $HUBWALI, 'bulan_masuk' => $BULAN,
                        'tingkatan_sabuk' => $SABUK, 'kelas_diikuti' => $KELAS];
            // indeks data lama: NIK -> id, dan (nama|tanggal lahir) -> id
            $idNik = []; $idNama = [];
            foreach ($pdo->query("SELECT id, nik, nama_lengkap, tanggal_lahir FROM siswa") as $x) {
                if ($x['nik'] !== null && $x['nik'] !== '') $idNik[$x['nik']] = (int)$x['id'];
                if ($x['tanggal_lahir'] !== null) $idNama[strtolower(trim($x['nama_lengkap'])) . '|' . $x['tanggal_lahir']] = (int)$x['id'];
            }
            $aksi = [];            // daftar tindakan: ['insert', $d] atau ['update', $id, $d]
            $sedangNik = []; $sedangNama = [];   // untuk mendeteksi duplikat di dalam CSV
            $dilewati = 0; $ganda = 0; $no = 1;

            while (($row = fgetcsv($fh, 0, $sep)) !== false) {
                $no++;
                if (!array_filter($row, fn($v) => trim((string)$v) !== '')) continue;

                $d = array_fill_keys($FIELDS, '');
                $ts = '';
                foreach ($peta as $i => $field) {
                    $v = ltrim(trim((string)($row[$i] ?? '')), "'");
                    if ($field === '_timestamp') { $ts = $v; continue; }
                    if (!in_array($field, ['nama_lengkap', 'alamat_domisili'], true) && preg_match($kosong, $v)) $v = '';
                    if ($field === 'nik') $v = preg_replace('/[\s.\-]/', '', $v);
                    $d[$field] = $v;
                }

                if ($d['tahun_masuk'] === '' && $d['bulan_masuk'] === '' && $ts !== '' && ($t = dari_timestamp($ts))) {
                    [$d['tahun_masuk'], $d['bulan_masuk']] = $t;
                }
                if ($d['tanggal_lahir'] !== '') {
                    $tgl = parse_tanggal($d['tanggal_lahir'], $mdy);
                    if ($tgl === false) $errors[] = "Baris $no: tanggal lahir '{$d['tanggal_lahir']}' tidak dikenali.";
                    else $d['tanggal_lahir'] = $tgl;
                }
                if ($d['tingkatan_sabuk'] !== '') $d['tingkatan_sabuk'] = ubah_sabuk($d['tingkatan_sabuk']);
                foreach (['berat_badan', 'tinggi_badan'] as $k) {
                    if ($d[$k] !== '') $d[$k] = str_replace(',', '.', preg_replace('/[^0-9.,]/', '', $d[$k]));
                }
                foreach ($pilihan as $k => $opsi) {
                    if ($d[$k] === '') continue;
                    $c = pilih_cocok($k, $d[$k], $opsi);
                    if ($c === null) $errors[] = "Baris $no: nilai '{$d[$k]}' tidak valid untuk kolom $k.";
                    else $d[$k] = $c;
                }
                foreach (validasi($d) as $er) $errors[] = "Baris $no: $er";

                // duplikat di dalam CSV sendiri: baris kedua dan seterusnya dilewati
                $kn = ($d['tanggal_lahir'] !== '' && $d['tanggal_lahir'] !== false)
                    ? strtolower(trim($d['nama_lengkap'])) . '|' . $d['tanggal_lahir'] : '';
                if (($d['nik'] !== '' && isset($sedangNik[$d['nik']])) || ($kn !== '' && isset($sedangNama[$kn]))) {
                    $ganda++; continue;
                }
                if ($d['nik'] !== '') $sedangNik[$d['nik']] = true;
                if ($kn !== '') $sedangNama[$kn] = true;

                // cari data lama yang sama: NIK dulu, lalu nama + tanggal lahir
                $idLama = null;
                if ($mode !== 'ganti') {
                    if ($d['nik'] !== '' && isset($idNik[$d['nik']])) $idLama = $idNik[$d['nik']];
                    elseif ($kn !== '' && isset($idNama[$kn])) $idLama = $idNama[$kn];
                }
                if ($idLama === null) $aksi[] = ['insert', $d];
                elseif ($mode === 'timpa') $aksi[] = ['update', $idLama, $d];
                else $dilewati++;   // mode lewati
            }

            if (!$aksi && !$errors) {
                $errors[] = $dilewati ? 'Semua baris dilewati karena sudah ada di database. Pilih mode "Timpa" jika ingin memperbarui.' : 'File tidak berisi data.';
            }

            // Semua atau tidak sama sekali
            if (!$errors) {
                $baru = 0; $diperbarui = 0; $tanpaPerubahan = 0; $fotoHapus = [];
                try {
                    $pdo->beginTransaction();
                    if ($mode === 'ganti') {
                        $fotoHapus = $pdo->query("SELECT foto FROM siswa WHERE foto IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN);
                        $pdo->exec("DELETE FROM siswa");
                    }
                    $ins = $pdo->prepare("INSERT INTO siswa (" . implode(', ', $FIELDS) . ") VALUES ("
                        . implode(', ', array_fill(0, count($FIELDS), '?')) . ")");
                    foreach ($aksi as $a) {
                        if ($a[0] === 'insert') {
                            $ins->execute(array_values(siapkan_db($a[1])));
                            $baru++;
                        } else {
                            // update: hanya kolom yang terisi di CSV yang menimpa; kolom kosong tidak menghapus data lama
                            $db = siapkan_db($a[2]);
                            $set = []; $par = [];
                            foreach ($FIELDS as $k) {
                                if ($db[$k] === null || ($k === 'golongan_darah' && $db[$k] === '-')) continue;
                                $set[] = "$k = ?"; $par[] = $db[$k];
                            }
                            if (!$set) { $tanpaPerubahan++; continue; }
                            $par[] = $a[1];
                            $pdo->prepare("UPDATE siswa SET " . implode(', ', $set) . " WHERE id = ?")->execute($par);
                            $diperbarui++;
                        }
                    }
                    $pdo->commit();
                    foreach ($fotoHapus as $fh2) hapus_foto($fh2);   // setelah commit berhasil

                    $ringkas = [];
                    if ($mode === 'ganti') $ringkas[] = 'tabel diganti seluruhnya';
                    if ($baru) $ringkas[] = "$baru data baru ditambahkan";
                    if ($diperbarui) $ringkas[] = "$diperbarui data diperbarui";
                    if ($tanpaPerubahan) $ringkas[] = "$tanpaPerubahan data tanpa perubahan";
                    if ($dilewati) $ringkas[] = "$dilewati baris dilewati karena sudah ada";
                    if ($ganda) $ringkas[] = "$ganda baris ganda di dalam CSV dilewati";
                    flash('Import selesai: ' . implode(', ', $ringkas) . '.'
                        . ($diabaikan ? ' Kolom diabaikan: ' . implode(', ', $diabaikan) . '.' : ''));
                    header('Location: data_siswa.php');
                    exit;
                } catch (Exception $ex) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $errors[] = 'Gagal menyimpan ke database: ' . $ex->getMessage();
                }
            }
        }
        fclose($fh);
    }
}

head('Import CSV');
?>
<h3 class="mb-3">Import Data Siswa dari CSV</h3>

<?php if ($errors): ?>
  <div class="alert alert-danger">
    <strong>Import dibatalkan, belum ada data yang disimpan. Perbaiki lalu unggah ulang:</strong>
    <ul class="mb-0 mt-2">
      <?php foreach (array_slice($errors, 0, 30) as $er) echo '<li>' . e($er) . '</li>'; ?>
      <?php if (count($errors) > 30) echo '<li>...dan ' . (count($errors) - 30) . ' kesalahan lainnya.</li>'; ?>
    </ul>
  </div>
  <?php if ($info): ?><div class="alert alert-secondary small"><?= e($info) ?></div><?php endif; ?>
<?php endif; ?>

<div class="card shadow-sm card-body mb-4">
  <form method="post" enctype="multipart/form-data" class="row g-3 align-items-end"
        onsubmit="if (document.getElementById('m_ganti').checked) return confirm('Semua data siswa yang ada sekarang akan DIHAPUS dan diganti isi CSV. Lanjutkan?');">
    <div class="col-md-6">
      <label class="form-label">File CSV</label>
      <input type="file" name="csv" class="form-control" accept=".csv" required>
    </div>
    <div class="col-md-6">
      <label class="form-label">Tanggal lahir dengan garis miring (/)</label>
      <select name="format_tgl" class="form-select">
        <option value="mdy">Bulan/Tanggal/Tahun (5/10/2020 = 10 Mei) - sesuai Sheets</option>
        <option value="dmy">Tanggal/Bulan/Tahun (5/10/2020 = 5 Oktober)</option>
      </select>
      <div class="form-text">Tanggal bertanda strip (22-04-2019) selalu dibaca hari-bulan-tahun.</div>
    </div>
    <div class="col-12">
      <label class="form-label">Jika siswa sudah ada di database</label>
      <?php $m = $_POST['mode'] ?? 'timpa'; ?>
      <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="m_timpa" value="timpa" <?= $m === 'timpa' ? 'checked' : '' ?>>
        <label class="form-check-label" for="m_timpa"><strong>Timpa (perbarui)</strong>: data yang sama diperbarui dari CSV, siswa baru ditambahkan. Kolom yang kosong di CSV tidak menghapus data lama, dan foto tidak berubah.</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="m_lewati" value="lewati" <?= $m === 'lewati' ? 'checked' : '' ?>>
        <label class="form-check-label" for="m_lewati"><strong>Lewati</strong>: data yang sudah ada dibiarkan, hanya siswa baru yang ditambahkan.</label></div>
      <div class="form-check"><input class="form-check-input" type="radio" name="mode" id="m_ganti" value="ganti" <?= $m === 'ganti' ? 'checked' : '' ?>>
        <label class="form-check-label text-danger" for="m_ganti"><strong>Ganti seluruh isi tabel</strong>: semua data dan foto yang ada dihapus, lalu diisi ulang dari CSV.</label></div>
      <div class="form-check ms-4 mt-1"><input class="form-check-input" type="checkbox" name="yakin" id="yakin" value="1">
        <label class="form-check-label small" for="yakin">Saya mengerti data lama akan hilang (hanya untuk mode Ganti)</label></div>
      <div class="form-text">Data dianggap sama jika NIK-nya sama, atau jika NIK kosong, jika nama dan tanggal lahirnya sama (huruf besar atau kecil tidak berpengaruh).</div>
    </div>
    <div class="col-auto"><button class="btn btn-success"><i class="bi bi-upload"></i> Import</button></div>
    <div class="col-auto"><a href="data_siswa.php" class="btn btn-secondary">Batal</a></div>
  </form>
</div>

<div class="card shadow-sm card-body">
  <h6>Cara menyiapkan file</h6>
  <ol>
    <li>Di Google Sheets: <strong>File, Unduh, Comma Separated Values (.csv)</strong>. Header bawaan Google Form dikenali langsung.</li>
    <li>Timestamp otomatis menjadi bulan dan tahun masuk. Sabuk seperti "Geup 10 / Sabuk Putih / ..." otomatis menjadi "Geup-10".</li>
    <li>Pilih mode di atas. Mode <strong>Timpa</strong> aman dipakai berulang kali saat data diperbarui, karena data yang sama diperbarui dan tidak digandakan.</li>
    <li>Kolom yang tidak dikenali ditampilkan di pesan hasil dan diabaikan.</li>
  </ol>
  <p class="mb-1"><strong>Wajib diisi:</strong> nama dan jenis kelamin.</p>
  <p class="mb-0 text-muted">Foto tidak ikut diimport. Tambahkan nanti lewat halaman Edit. <a href="import_csv.php?template=1">Unduh template CSV</a> (opsional).</p>
</div>
<?php foot(); ?>