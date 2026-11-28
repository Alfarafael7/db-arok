<?php require 'koneksi.php'; ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Arok Taekwondo - Database Siswa</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<style>
.hero{min-height:100vh;display:flex;align-items:center;color:#fff;
background:linear-gradient(135deg,rgba(20,0,0,.92),rgba(139,0,0,.85)),#111}
.hero .icon{font-size:5rem;color:#ffc107}
</style>
</head>
<body>
<section class="hero">
  <div class="container text-center">
    <div class="icon mb-3"><i class="bi bi-trophy-fill"></i></div>
    <h1 class="display-4 fw-bold">Arok Taekwondo</h1>
    <p class="lead mx-auto mb-4" style="max-width:640px">
      Sistem database atlet dan siswa untuk mengelola profil, tingkatan sabuk,
      registrasi PBTI, kelas yang diikuti, serta data wali dalam satu tempat yang rapi dan aman.
    </p>
    <a href="data_siswa.php" class="btn btn-warning btn-lg px-5 fw-semibold">
      <i class="bi bi-people-fill"></i> Lihat Database Siswa
    </a>
  </div>
</section>
</body>
</html>
