<?php
session_start();
require_once 'koneksi.php';
require_once 'includes.php';

checkAuthentication();

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        // Tambah data biaya
        $id_biaya = strtoupper(escape($_POST['id_biaya'])); // Convert to uppercase
        $nama_biaya = escape($_POST['nama_biaya']);
        $jumlah_biaya = escape($_POST['jumlah_biaya']);
        
        // Check if id_biaya already exists
        $check_query = "SELECT COUNT(*) as total FROM biaya WHERE id_biaya = '$id_biaya'";
        $check_result = getSingle($check_query);
        
        if ($check_result['total'] > 0) {
            $_SESSION['error'] = "Kode biaya '$id_biaya' sudah ada dalam database!";
        } else {
            $query = "INSERT INTO biaya (id_biaya, nama_biaya, jumlah_biaya) 
                      VALUES ('$id_biaya', '$nama_biaya', '$jumlah_biaya')";
            
            if (query($query)) {
                $_SESSION['success'] = "Data biaya berhasil ditambahkan!";
            } else {
                $_SESSION['error'] = "Gagal menambahkan data biaya!";
            }
        }
        
    } elseif (isset($_POST['edit'])) {
        // Edit data biaya
        $id_biaya = escape($_POST['id_biaya']);
        $nama_biaya = escape($_POST['nama_biaya']);
        $jumlah_biaya = escape($_POST['jumlah_biaya']);
        
        $query = "UPDATE biaya SET 
                  nama_biaya = '$nama_biaya', 
                  jumlah_biaya = '$jumlah_biaya' 
                  WHERE id_biaya = '$id_biaya'";
        
        if (query($query)) {
            $_SESSION['success'] = "Data biaya berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data biaya!";
        }
        
    } elseif (isset($_POST['hapus'])) {
        // Hapus data biaya
        $id_biaya = escape($_POST['id_biaya']);
        
        // Cek apakah biaya sudah digunakan di pembayaran
        $check = getSingle("SELECT COUNT(*) as total FROM pembayaran WHERE id_biaya = '$id_biaya'");
        
        if ($check['total'] > 0) {
            $_SESSION['error'] = "Tidak dapat menghapus biaya karena sudah digunakan dalam transaksi pembayaran!";
        } else {
            $query = "DELETE FROM biaya WHERE id_biaya = '$id_biaya'";
            if (query($query)) {
                $_SESSION['success'] = "Data biaya berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus data biaya!";
            }
        }
    }
    
    header("Location: biaya.php");
    exit;
}

// Get all biaya data
$biaya_data = getAll("SELECT * FROM biaya ORDER BY id_biaya");

// Get data for edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $id_biaya = escape($_GET['edit']);
    $edit_data = getSingle("SELECT * FROM biaya WHERE id_biaya = '$id_biaya'");
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Biaya - SIKEMAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .kode-hint {
            font-size: 0.875rem;
            color: #6c757d;
            margin-top: 0.25rem;
        }
    </style>
</head>
<body>
    <?php include 'header.php'; ?>
    
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center mb-4">
                        <h4><i class="fas fa-university"></i> SIKEMAS</h4>
                        <small>Sistem Keuangan Mahasiswa</small>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link" href="dashboard.php">
                                <i class="fas fa-tachometer-alt me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="mahasiswa.php">
                                <i class="fas fa-users me-2"></i> Data Mahasiswa
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="biaya.php">
                                <i class="fas fa-money-bill me-2"></i> Data Biaya
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pembayaran.php">
                                <i class="fas fa-money-bill-wave me-2"></i> Pembayaran
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="laporan.php">
                                <i class="fas fa-chart-bar me-2"></i> Laporan
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="logout.php">
                                <i class="fas fa-sign-out-alt me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 main-content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-money-bill me-2"></i> Data Biaya
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="me-3">Welcome, <?php echo $_SESSION['user_name']; ?></span>
                    </div>
                </div>

                <!-- Alert Messages -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo $_SESSION['success']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        <?php echo $_SESSION['error']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-4">
                        <!-- Form Tambah/Edit Biaya -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas <?php echo $edit_data ? 'fa-edit' : 'fa-plus'; ?> me-2"></i>
                                    <?php echo $edit_data ? 'Edit Data Biaya' : 'Tambah Data Biaya'; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" id="formBiaya">
                                    <div class="mb-3">
                                        <label for="id_biaya" class="form-label">Kode Biaya <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="id_biaya" name="id_biaya" 
                                               value="<?php echo $edit_data ? $edit_data['id_biaya'] : ''; ?>" 
                                               <?php echo $edit_data ? 'readonly' : 'required'; ?> 
                                               placeholder="Contoh: UKT, PENDAFTARAN"
                                               maxlength="20"
                                               oninput="this.value = this.value.toUpperCase()">
                                        <div class="kode-hint">
                                            Gunakan kode unik (huruf kapital)
                                        </div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="nama_biaya" class="form-label">Nama Biaya <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nama_biaya" name="nama_biaya" 
                                               value="<?php echo $edit_data ? $edit_data['nama_biaya'] : ''; ?>" 
                                               required placeholder="Contoh: Uang Kuliah Tunggal">
                                    </div>
                                    <div class="mb-3">
                                        <label for="jumlah_biaya" class="form-label">Jumlah Biaya <span class="text-danger">*</span></label>
                                        <div class="input-group">
                                            <span class="input-group-text">Rp</span>
                                            <input type="number" class="form-control" id="jumlah_biaya" name="jumlah_biaya" 
                                                   value="<?php echo $edit_data ? $edit_data['jumlah_biaya'] : ''; ?>" 
                                                   required min="0" step="1000" placeholder="0">
                                        </div>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <?php if ($edit_data): ?>
                                            <button type="submit" name="edit" class="btn btn-warning">
                                                <i class="fas fa-save me-1"></i> Update Biaya
                                            </button>
                                            <a href="biaya.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-1"></i> Batal
                                            </a>
                                        <?php else: ?>
                                            <button type="submit" name="tambah" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i> Tambah Biaya
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Info Biaya yang Sudah Ada -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-info-circle me-2"></i> Kode Biaya yang Sudah Ada
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php 
                                $existing_codes = getAll("SELECT id_biaya, nama_biaya FROM biaya ORDER BY id_biaya");
                                if (!empty($existing_codes)): 
                                ?>
                                    <div class="row">
                                        <?php foreach ($existing_codes as $code): ?>
                                            <div class="col-6 mb-1">
                                                <small>
                                                    <strong><?php echo $code['id_biaya']; ?></strong><br>
                                                    <span class="text-muted"><?php echo $code['nama_biaya']; ?></span>
                                                </small>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php else: ?>
                                    <small class="text-muted">Belum ada data biaya</small>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <!-- Tabel Data Biaya -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i> Daftar Biaya
                                </h5>
                                <span class="badge bg-primary">
                                    Total: <?php echo count($biaya_data); ?> Biaya
                                </span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($biaya_data)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-money-bill-wave fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Belum ada data biaya</h5>
                                        <p class="text-muted">Silakan tambah data biaya menggunakan form di samping</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th width="120">Kode Biaya</th>
                                                    <th>Nama Biaya</th>
                                                    <th width="200">Jumlah Biaya</th>
                                                    <th width="100">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($biaya_data as $biaya): ?>
                                                <tr>
                                                    <td>
                                                        <span class="badge bg-primary"><?php echo $biaya['id_biaya']; ?></span>
                                                    </td>
                                                    <td><?php echo $biaya['nama_biaya']; ?></td>
                                                    <td>
                                                        <strong>Rp <?php echo number_format($biaya['jumlah_biaya'], 0, ',', '.'); ?></strong>
                                                    </td>
                                                    <td>
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="biaya.php?edit=<?php echo $biaya['id_biaya']; ?>" 
                                                               class="btn btn-warning btn-sm" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <form method="POST" action="" class="d-inline">
                                                                <input type="hidden" name="id_biaya" value="<?php echo $biaya['id_biaya']; ?>">
                                                                <button type="submit" name="hapus" class="btn btn-danger btn-sm" title="Hapus"
                                                                        onclick="return confirm('Apakah Anda yakin ingin menghapus biaya <?php echo addslashes($biaya['nama_biaya']); ?>?')">
                                                                    <i class="fas fa-trash"></i>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto uppercase for kode biaya
        document.getElementById('id_biaya')?.addEventListener('input', function(e) {
            this.value = this.value.toUpperCase();
        });

        // Format number input
        document.getElementById('jumlah_biaya')?.addEventListener('blur', function(e) {
            if (this.value) {
                this.value = parseInt(this.value).toString();
            }
        });

        // Form validation
        document.getElementById('formBiaya')?.addEventListener('submit', function(e) {
            const idBiaya = document.getElementById('id_biaya').value;
            const namaBiaya = document.getElementById('nama_biaya').value;
            const jumlahBiaya = document.getElementById('jumlah_biaya').value;

            if (!idBiaya.trim()) {
                alert('Kode biaya harus diisi!');
                e.preventDefault();
                return;
            }

            if (!namaBiaya.trim()) {
                alert('Nama biaya harus diisi!');
                e.preventDefault();
                return;
            }

            if (!jumlahBiaya || parseInt(jumlahBiaya) < 0) {
                alert('Jumlah biaya harus diisi dengan angka yang valid!');
                e.preventDefault();
                return;
            }
        });
    </script>
</body>
</html>