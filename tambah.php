<?php
require 'koneksi.php';

$errors = [];
$d = array_fill_keys($FIELDS, '');
$d['golongan_darah'] = '-';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = ambil_input();
    $errors = validasi($d);
    $foto = null;

    if (!$errors) {
        $err = '';
        $foto = simpan_foto($_FILES['foto'] ?? null, $err);
        if ($foto === false) $errors[] = $err;
    }

    if (!$errors) {
        $db = siapkan_db($d);
        $kolom = implode(', ', $FIELDS) . ', foto';
        $tanda = implode(', ', array_fill(0, count($FIELDS) + 1, '?'));
        $st = $pdo->prepare("INSERT INTO siswa ($kolom) VALUES ($tanda)");
        $st->execute(array_merge(array_values($db), [$foto]));
        flash('Data siswa berhasil ditambahkan.');
        header('Location: data_siswa.php');
        exit;
    }
}

$judul = 'Tambah Data Siswa';
head($judul);
require 'form_siswa.php';
foot();
