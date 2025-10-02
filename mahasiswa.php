<?php
session_start();
require_once 'koneksi.php';
require_once 'includes.php';

checkAuthentication();

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['tambah'])) {
        // Tambah data mahasiswa
        $nim = escape($_POST['nim']);
        $nama = escape($_POST['nama']);
        $alamat = escape($_POST['alamat']);
        $jurusan = escape($_POST['jurusan']);
        $no_hp = escape($_POST['no_hp']);
        $jenjang = escape($_POST['jenjang']);
        
        // Check if NIM already exists
        $check_query = "SELECT COUNT(*) as total FROM mahasiswa WHERE nim = '$nim'";
        $check_result = getSingle($check_query);
        
        if ($check_result['total'] > 0) {
            $_SESSION['error'] = "NIM '$nim' sudah ada dalam database!";
        } else {
            $query = "INSERT INTO mahasiswa (nim, nama, alamat, jurusan, no_hp, jenjang) 
                      VALUES ('$nim', '$nama', '$alamat', '$jurusan', '$no_hp', '$jenjang')";
            
            if (query($query)) {
                $_SESSION['success'] = "Data mahasiswa berhasil ditambahkan!";
            } else {
                $_SESSION['error'] = "Gagal menambahkan data mahasiswa!";
            }
        }
        
    } elseif (isset($_POST['edit'])) {
        // Edit data mahasiswa
        $nim = escape($_POST['nim']);
        $nama = escape($_POST['nama']);
        $alamat = escape($_POST['alamat']);
        $jurusan = escape($_POST['jurusan']);
        $no_hp = escape($_POST['no_hp']);
        $jenjang = escape($_POST['jenjang']);
        
        $query = "UPDATE mahasiswa SET 
                  nama = '$nama', 
                  alamat = '$alamat', 
                  jurusan = '$jurusan', 
                  no_hp = '$no_hp', 
                  jenjang = '$jenjang' 
                  WHERE nim = '$nim'";
        
        if (query($query)) {
            $_SESSION['success'] = "Data mahasiswa berhasil diupdate!";
        } else {
            $_SESSION['error'] = "Gagal mengupdate data mahasiswa!";
        }
        
    } elseif (isset($_POST['hapus'])) {
        // Hapus data mahasiswa
        $nim = escape($_POST['nim']);
        
        // Cek apakah mahasiswa sudah memiliki transaksi pembayaran
        $check = getSingle("SELECT COUNT(*) as total FROM pembayaran WHERE nim = '$nim'");
        
        if ($check['total'] > 0) {
            $_SESSION['error'] = "Tidak dapat menghapus mahasiswa karena sudah memiliki riwayat pembayaran!";
        } else {
            $query = "DELETE FROM mahasiswa WHERE nim = '$nim'";
            if (query($query)) {
                $_SESSION['success'] = "Data mahasiswa berhasil dihapus!";
            } else {
                $_SESSION['error'] = "Gagal menghapus data mahasiswa!";
            }
        }
    }
    
    header("Location: mahasiswa.php");
    exit;
}

// Get all mahasiswa data dengan total pembayaran
$mahasiswa_data = getAll("
    SELECT m.*, 
           COALESCE(SUM(p.nominal_bayar), 0) as total_bayar,
           COUNT(p.no_transaksi) as total_transaksi
    FROM mahasiswa m 
    LEFT JOIN pembayaran p ON m.nim = p.nim 
    GROUP BY m.nim 
    ORDER BY m.nim
");

// Get data for edit
$edit_data = null;
if (isset($_GET['edit'])) {
    $nim = escape($_GET['edit']);
    $edit_data = getSingle("SELECT * FROM mahasiswa WHERE nim = '$nim'");
}

// Get unique jurusan untuk filter
$jurusan_list = getAll("SELECT DISTINCT jurusan FROM mahasiswa WHERE jurusan IS NOT NULL AND jurusan != '' ORDER BY jurusan");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa - SIKEMAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .student-card {
            transition: transform 0.2s;
        }
        .student-card:hover {
            transform: translateY(-2px);
        }
        .badge-transaksi {
            font-size: 0.7rem;
        }
        .table-actions {
            white-space: nowrap;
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
                            <a class="nav-link active" href="mahasiswa.php">
                                <i class="fas fa-users me-2"></i> Data Mahasiswa
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="biaya.php">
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
                        <i class="fas fa-users me-2"></i> Data Mahasiswa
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
                        <!-- Form Tambah/Edit Mahasiswa -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas <?php echo $edit_data ? 'fa-edit' : 'fa-user-plus'; ?> me-2"></i>
                                    <?php echo $edit_data ? 'Edit Data Mahasiswa' : 'Tambah Data Mahasiswa'; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST" action="" id="formMahasiswa">
                                    <div class="mb-3">
                                        <label for="nim" class="form-label">NIM <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nim" name="nim" 
                                               value="<?php echo $edit_data ? $edit_data['nim'] : ''; ?>" 
                                               <?php echo $edit_data ? 'readonly' : 'required'; ?> 
                                               placeholder="Contoh: 202301001"
                                               maxlength="20"
                                               pattern="[0-9]+"
                                               title="NIM harus berupa angka">
                                        <div class="form-text">NIM harus unik dan berupa angka</div>
                                    </div>
                                    <div class="mb-3">
                                        <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                        <input type="text" class="form-control" id="nama" name="nama" 
                                               value="<?php echo $edit_data ? $edit_data['nama'] : ''; ?>" 
                                               required placeholder="Contoh: Ahmad Rizki">
                                    </div>
                                    <div class="mb-3">
                                        <label for="alamat" class="form-label">Alamat</label>
                                        <textarea class="form-control" id="alamat" name="alamat" 
                                                  rows="3" placeholder="Contoh: Jl. Merdeka No. 123, Jakarta"><?php echo $edit_data ? $edit_data['alamat'] : ''; ?></textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label for="jurusan" class="form-label">Jurusan</label>
                                        <input type="text" class="form-control" id="jurusan" name="jurusan" 
                                               value="<?php echo $edit_data ? $edit_data['jurusan'] : ''; ?>" 
                                               placeholder="Contoh: Teknik Informatika">
                                    </div>
                                    <div class="mb-3">
                                        <label for="no_hp" class="form-label">No. HP</label>
                                        <input type="tel" class="form-control" id="no_hp" name="no_hp" 
                                               value="<?php echo $edit_data ? $edit_data['no_hp'] : ''; ?>" 
                                               placeholder="Contoh: 081234567890"
                                               pattern="[0-9]+"
                                               title="Nomor HP harus berupa angka">
                                    </div>
                                    <div class="mb-3">
                                        <label for="jenjang" class="form-label">Jenjang <span class="text-danger">*</span></label>
                                        <select class="form-select" id="jenjang" name="jenjang" required>
                                            <option value="">Pilih Jenjang</option>
                                            <option value="D3" <?php echo ($edit_data && $edit_data['jenjang'] == 'D3') ? 'selected' : ''; ?>>D3 - Diploma</option>
                                            <option value="D4" <?php echo ($edit_data && $edit_data['jenjang'] == 'D4') ? 'selected' : ''; ?>>D4 - Sarjana Terapan</option>
                                            <option value="S1" <?php echo ($edit_data && $edit_data['jenjang'] == 'S1') ? 'selected' : ''; ?>>S1 - Sarjana</option>
                                            <option value="S2" <?php echo ($edit_data && $edit_data['jenjang'] == 'S2') ? 'selected' : ''; ?>>S2 - Magister</option>
                                            <option value="S3" <?php echo ($edit_data && $edit_data['jenjang'] == 'S3') ? 'selected' : ''; ?>>S3 - Doktor</option>
                                        </select>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <?php if ($edit_data): ?>
                                            <button type="submit" name="edit" class="btn btn-warning">
                                                <i class="fas fa-save me-1"></i> Update Data
                                            </button>
                                            <a href="mahasiswa.php" class="btn btn-secondary">
                                                <i class="fas fa-times me-1"></i> Batal
                                            </a>
                                        <?php else: ?>
                                            <button type="submit" name="tambah" class="btn btn-primary">
                                                <i class="fas fa-plus me-1"></i> Tambah Mahasiswa
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Quick Stats -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-chart-pie me-2"></i> Statistik Mahasiswa
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php
                                $total_mahasiswa = count($mahasiswa_data);
                                $jenjang_stats = getAll("
                                    SELECT jenjang, COUNT(*) as total 
                                    FROM mahasiswa 
                                    GROUP BY jenjang 
                                    ORDER BY jenjang
                                ");
                                ?>
                                <div class="mb-2">
                                    <strong>Total Mahasiswa:</strong>
                                    <span class="badge bg-primary float-end"><?php echo $total_mahasiswa; ?></span>
                                </div>
                                <?php foreach ($jenjang_stats as $stat): ?>
                                <div class="mb-1">
                                    <small>
                                        <strong><?php echo $stat['jenjang']; ?>:</strong>
                                        <span class="badge bg-secondary float-end"><?php echo $stat['total']; ?></span>
                                    </small>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <!-- Filter dan Pencarian -->
                        <div class="card mb-3">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="input-group">
                                            <span class="input-group-text"><i class="fas fa-search"></i></span>
                                            <input type="text" id="searchInput" class="form-control" placeholder="Cari berdasarkan NIM atau Nama...">
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <select id="filterJurusan" class="form-select">
                                            <option value="">Semua Jurusan</option>
                                            <?php foreach ($jurusan_list as $jurusan): ?>
                                                <option value="<?php echo $jurusan['jurusan']; ?>"><?php echo $jurusan['jurusan']; ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <select id="filterJenjang" class="form-select">
                                            <option value="">Semua Jenjang</option>
                                            <option value="D3">D3</option>
                                            <option value="D4">D4</option>
                                            <option value="S1">S1</option>
                                            <option value="S2">S2</option>
                                            <option value="S3">S3</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Tabel Data Mahasiswa -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-list me-2"></i> Daftar Mahasiswa
                                </h5>
                                <span class="badge bg-primary">
                                    Total: <?php echo count($mahasiswa_data); ?> Mahasiswa
                                </span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($mahasiswa_data)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Belum ada data mahasiswa</h5>
                                        <p class="text-muted">Silakan tambah data mahasiswa menggunakan form di samping</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-striped" id="tableMahasiswa">
                                            <thead class="table-dark">
                                                <tr>
                                                    <th width="120">NIM</th>
                                                    <th>Nama</th>
                                                    <th width="150">Jurusan</th>
                                                    <th width="80">Jenjang</th>
                                                    <th width="120">Total Bayar</th>
                                                    <th width="100" class="text-center">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($mahasiswa_data as $mhs): ?>
                                                <tr>
                                                    <td>
                                                        <strong><?php echo $mhs['nim']; ?></strong>
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold"><?php echo $mhs['nama']; ?></div>
                                                        <small class="text-muted"><?php echo $mhs['no_hp']; ?></small>
                                                    </td>
                                                    <td><?php echo $mhs['jurusan'] ?: '<span class="text-muted">-</span>'; ?></td>
                                                    <td>
                                                        <span class="badge bg-info"><?php echo $mhs['jenjang']; ?></span>
                                                    </td>
                                                    <td>
                                                        <div class="fw-bold text-success">Rp <?php echo number_format($mhs['total_bayar'], 0, ',', '.'); ?></div>
                                                        <small class="text-muted badge-transaksi">
                                                            <?php echo $mhs['total_transaksi']; ?> transaksi
                                                        </small>
                                                    </td>
                                                    <td class="table-actions">
                                                        <div class="btn-group btn-group-sm">
                                                            <a href="mahasiswa.php?edit=<?php echo $mhs['nim']; ?>" 
                                                               class="btn btn-warning btn-sm" title="Edit">
                                                                <i class="fas fa-edit"></i>
                                                            </a>
                                                            <a href="pembayaran.php?nim=<?php echo $mhs['nim']; ?>" 
                                                               class="btn btn-info btn-sm" title="Lihat Pembayaran">
                                                                <i class="fas fa-money-bill-wave"></i>
                                                            </a>
                                                            <form method="POST" action="" class="d-inline">
                                                                <input type="hidden" name="nim" value="<?php echo $mhs['nim']; ?>">
                                                                <button type="submit" name="hapus" class="btn btn-danger btn-sm" title="Hapus"
                                                                        onclick="return confirm('Apakah Anda yakin ingin menghapus mahasiswa <?php echo addslashes($mhs['nama']); ?>?')">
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
        // Search functionality
        document.getElementById('searchInput')?.addEventListener('input', function(e) {
            const searchTerm = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tableMahasiswa tbody tr');
            
            rows.forEach(row => {
                const nim = row.cells[0].textContent.toLowerCase();
                const nama = row.cells[1].textContent.toLowerCase();
                const shouldShow = nim.includes(searchTerm) || nama.includes(searchTerm);
                row.style.display = shouldShow ? '' : 'none';
            });
        });

        // Filter by jurusan
        document.getElementById('filterJurusan')?.addEventListener('change', function(e) {
            filterTable();
        });

        // Filter by jenjang
        document.getElementById('filterJenjang')?.addEventListener('change', function(e) {
            filterTable();
        });

        function filterTable() {
            const jurusanFilter = document.getElementById('filterJurusan').value;
            const jenjangFilter = document.getElementById('filterJenjang').value;
            const rows = document.querySelectorAll('#tableMahasiswa tbody tr');
            
            rows.forEach(row => {
                const jurusan = row.cells[2].textContent.trim();
                const jenjang = row.cells[3].textContent.trim();
                
                const jurusanMatch = !jurusanFilter || jurusan === jurusanFilter;
                const jenjangMatch = !jenjangFilter || jenjang === jenjangFilter;
                
                row.style.display = (jurusanMatch && jenjangMatch) ? '' : 'none';
            });
        }

        // Form validation
        document.getElementById('formMahasiswa')?.addEventListener('submit', function(e) {
            const nim = document.getElementById('nim').value;
            const nama = document.getElementById('nama').value;
            const jenjang = document.getElementById('jenjang').value;

            if (!nim.trim()) {
                alert('NIM harus diisi!');
                e.preventDefault();
                return;
            }

            if (!/^\d+$/.test(nim)) {
                alert('NIM harus berupa angka!');
                e.preventDefault();
                return;
            }

            if (!nama.trim()) {
                alert('Nama lengkap harus diisi!');
                e.preventDefault();
                return;
            }

            if (!jenjang) {
                alert('Jenjang harus dipilih!');
                e.preventDefault();
                return;
            }
        });

        // Auto format phone number
        document.getElementById('no_hp')?.addEventListener('input', function(e) {
            this.value = this.value.replace(/\D/g, '');
        });
    </script>
</body>
</html>