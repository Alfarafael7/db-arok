<?php
require 'koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT foto FROM siswa WHERE id = ?");
$st->execute([$id]);
$s = $st->fetch();

if ($s) {
    $del = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
    $del->execute([$id]);
    hapus_foto($s['foto']);
    flash('Data siswa berhasil dihapus.');
} else {
    flash('Data siswa tidak ditemukan.');
}
header('Location: data_siswa.php');
exit;
