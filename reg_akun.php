<?php
// edit.php
declare(strict_types=1);

require_once "koneksi.php";
require_once "helpers.php";
init_session();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Pengguna Akun SIUKDW</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-dark py-3 rounded-top-4">
                        <h4 class="mb-0 fw-bold">Daftar Pengguna Akun</h4>
                        <p>Silakan isi formulir di bawah ini untuk mendaftar akun</p>
                    </div>
                    <?php if (isset($_GET['status']) && $_GET['status'] === 'empty'): ?>
                        <p><strong>Peringatan:</strong> Semua kolom wajib diisi!</p>
                        <!--status diketahui dari parameter yg ada di query string-->
                        <hr>
                    <?php endif; ?>
                    <?php if (isset($_GET['status']) && $_GET['status'] === 'exists'): ?>
                        <p><strong>Gagal:</strong> Username sudah digunakan, silakan pilih username
                            lain!</p>
                        <hr>
                    <?php endif; ?>
                    <?php if (isset($_GET['status']) && $_GET['status'] === 'success'): ?>
                        <p><strong>Berhasil:</strong> Akun Anda berhasil dibuat! <a href="login.php">Klik
                                di sini untuk Login</a></p>
                        <hr>
                    <?php endif; ?>
                    <div class="card-body p-4">
                        <form action="proses_reg_akun.php" method="POST">
                            <div class="mb-3">
                                <label class="form-label fw-semibold">Username:</label><br>
                                <input type="text" id="username" name="username" placeholder="Masukkan
username" required autocomplete="off">
                            </div>

                            <div class="mb-3">
                                <label class="form-label fw-semibold">Nama Lengkap:</label><br>
                                <input type="text" id="nama_lengkap" name="nama_lengkap"
                                    placeholder="Masukkan nama lengkap" required>
                            </div>
                            <div class="mb-3">
                                <label for="kota" class="form-label fw-semibold">Password:</label><br>
                                <input type="password" id="password" name="password" placeholder="Masukkan
password" required>
                            </div>
                            <div>
                                <label for="role">Peran (Role):</label><br>
                                <select id="role" name="role" required>
                                    <option value="mahasiswa" selected>Mahasiswa</option>
                                    <option value="dosen">Dosen</option>
                                    <option value="biro">Biro Akademik</option>
                                </select>
                            </div>
                            <br>
                            <div class="d-flex justify-content-between">
                                <button type="submit" name="btn_reg_akun">Daftar Akun</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>

</html>