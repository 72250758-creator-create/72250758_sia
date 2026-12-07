<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
     <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-md-8 col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-header bg-primary text-white py-3 rounded-top-4">
                        <h4 class="mb-0 fw-bold">Form Registrasi Akun</h4>
                    </div>
                    <div class="card-body p-4">
                        <!-- WAJIB enctype="multipart/form-data" untuk upload file -->
                        <form action="proses_daftar.php" method="POST">
                            <div class="mb-3">
                                <label for="Username" class="form-label fw-semibold">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="mb-3">
                                <label for="nama" class="form-label fw-semibold">Nama Lengkap</label>
                                <input type="text" class="form-control" id="nama" name="nama" maxlength="100" required>
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label fw-semibold">Password Akun</label>
                                <input type="password" class="form-control" id="password" name="password" minlength="6" required>
                            </div>
                            <div class="mb-4">
                                <label for="peran" class="form-label fw-semibold">Peran (Role)</label>
                                <select name="peran" id="peran" required>
                                    <option value="biro">Biro Akademik</option>
                                    <option value="dosen">Dosen</option>
                                    <option value="mahasiswa">Mahasiswa</option>
                                </select>
                            </div>
                            <div class="d-flex justify-content-between">
                                <button type="submit" name="btn_daftar" class="btn btn-primary fw-bold px-4">Simpan Data</button>
                            </div>
                        </form>
                        <p>Sudah punya akun? Login <span><a href="login.php">disini</a></span></p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>