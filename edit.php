<?php
require 'koneksi.php';

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
$st->execute([$id]);
$lama = $st->fetch();
if (!$lama) { flash('Data siswa tidak ditemukan.'); header('Location: data_siswa.php'); exit; }

$errors = [];
$d = $lama;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = ambil_input();
    $d['foto'] = $lama['foto'];
    $errors = validasi($d);
    $fotoBaru = null;

    if (!$errors) {
        $err = '';
        $fotoBaru = simpan_foto($_FILES['foto'] ?? null, $err);
        if ($fotoBaru === false) $errors[] = $err;
    }

    if (!$errors) {
        $db = siapkan_db($d);
        $set = implode(' = ?, ', $FIELDS) . ' = ?, foto = ?';
        $foto = $fotoBaru ?: $lama['foto'];
        $params = [];
        foreach ($FIELDS as $f) $params[] = $db[$f];
        $params[] = $foto;
        $params[] = $id;
        $up = $pdo->prepare("UPDATE siswa SET $set WHERE id = ?");
        $up->execute($params);
        if ($fotoBaru) hapus_foto($lama['foto']);
        flash('Data siswa berhasil diperbarui.');
        header('Location: data_siswa.php');
        exit;
    }
}

$judul = 'Edit Data Siswa';
head($judul);
require 'form_siswa.php';
foot();
