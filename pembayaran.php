<?php
session_start();
require_once 'koneksi.php';
require_once 'includes.php';

checkAuthentication();

// Handle form actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['simpan'])) {
        // Tambah data pembayaran
        $no_transaksi = escape($_POST['no_transaksi']);
        $id_biaya = escape($_POST['id_biaya']);
        $nominal_bayar = escape($_POST['nominal_bayar']);
        $tgl_bayar = escape($_POST['tgl_bayar']);
        $nim = escape($_POST['nim']);
        
        // Check if no_transaksi already exists
        $check_query = "SELECT COUNT(*) as total FROM pembayaran WHERE no_transaksi = '$no_transaksi'";
        $check_result = getSingle($check_query);
        
        if ($check_result['total'] > 0) {
            $_SESSION['error'] = "No. Transaksi '$no_transaksi' sudah ada dalam database!";
        } else {
            $query = "INSERT INTO pembayaran (no_transaksi, id_biaya, nominal_bayar, tgl_bayar, nim) 
                      VALUES ('$no_transaksi', '$id_biaya', '$nominal_bayar', '$tgl_bayar', '$nim')";
            
            if (query($query)) {
                $_SESSION['success'] = "Data pembayaran berhasil ditambahkan!";
            } else {
                $_SESSION['error'] = "Gagal menambahkan data pembayaran!";
            }
        }
    }
    
    header("Location: pembayaran.php" . (isset($_GET['nim']) ? '?nim=' . $_GET['nim'] : ''));
    exit;
}

// Check payment status if NIM is provided
$payment_status = [];
if (isset($_GET['nim'])) {
    $nim = escape($_GET['nim']);
    
    // Get all payment types
    $biaya_list = getAll("SELECT id_biaya, nama_biaya, jumlah_biaya FROM biaya ORDER BY id_biaya");
    
    foreach ($biaya_list as $biaya) {
        $id_biaya = $biaya['id_biaya'];
        
        // Check if payment exists for this NIM and payment type
        $payment_query = "SELECT COUNT(*) as total, SUM(nominal_bayar) as total_bayar 
                         FROM pembayaran 
                         WHERE nim = '$nim' AND id_biaya = '$id_biaya'";
        $payment_result = getSingle($payment_query);
        
        $payment_status[$id_biaya] = [
            'nama_biaya' => $biaya['nama_biaya'],
            'jumlah_biaya' => $biaya['jumlah_biaya'],
            'total_bayar' => $payment_result['total_bayar'] ?: 0,
            'status' => ($payment_result['total_bayar'] >= $biaya['jumlah_biaya']) ? 'LUNAS' : 'BELUM LUNAS'
        ];
    }
}

// Get data for dropdowns
$mahasiswa_list = getAll("SELECT nim, nama FROM mahasiswa ORDER BY nama");
$biaya_list = getAll("SELECT id_biaya, nama_biaya, jumlah_biaya FROM biaya ORDER BY id_biaya");

// Generate automatic transaction number
function generateNoTransaksi() {
    $prefix = 'TRX' . date('Ymd');
    $last_trans = getSingle("SELECT no_transaksi FROM pembayaran WHERE no_transaksi LIKE '$prefix%' ORDER BY no_transaksi DESC LIMIT 1");
    
    if ($last_trans) {
        $last_number = intval(substr($last_trans['no_transaksi'], -4));
        $new_number = str_pad($last_number + 1, 4, '0', STR_PAD_LEFT);
    } else {
        $new_number = '0001';
    }
    
    return $prefix . $new_number;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pembayaran - SIKEMAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-control:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .payment-card {
            transition: transform 0.2s;
            border-radius: 10px;
            border: none;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        .payment-card:hover {
            transform: translateY(-2px);
        }
        .status-lunas {
            background-color: #d4edda !important;
        }
        .status-pending {
            background-color: #fff3cd !important;
        }
        .badge-sm {
            font-size: 0.7rem;
        }
        .table-actions {
            white-space: nowrap;
        }
        .amount-paid {
            font-weight: bold;
            color: #28a745;
        }
        .amount-due {
            font-weight: bold;
            color: #dc3545;
        }
        .payment-form-container {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }
        .payment-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px 10px 0 0;
            padding: 1.5rem;
            margin: -2rem -2rem 2rem -2rem;
        }
        .status-badge {
            font-size: 0.8rem;
            padding: 5px 10px;
        }
        .payment-status {
            margin-top: 1.5rem;
            padding: 1rem;
            border-radius: 8px;
            background-color: #f8f9fa;
            border: 1px solid #e9ecef;
        }
        .payment-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.5rem 0;
            border-bottom: 1px solid #e9ecef;
        }
        .payment-item:last-child {
            border-bottom: none;
        }
        .date-display {
            font-size: 0.9rem;
            color: #6c757d;
            text-align: right;
            margin-bottom: 1rem;
            background: #f8f9fa;
            padding: 0.5rem 1rem;
            border-radius: 5px;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            padding: 10px 20px;
            font-weight: 600;
        }
        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8 0%, #6a4190 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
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
                            <a class="nav-link" href="biaya.php">
                                <i class="fas fa-money-bill me-2"></i> Data Biaya
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pembayaran.php">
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
                        <i class="fas fa-money-bill-wave me-2"></i> Pembayaran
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
                    <div class="col-lg-8 mx-auto">
                        <!-- Form Pembayaran -->
                        <div class="payment-form-container">
                            <div class="payment-header">
                                <h4 class="mb-0"><i class="fas fa-money-bill-wave me-2"></i> Pembayaran</h4>
                            </div>

                            <!-- Date Display -->
                            <div class="date-display">
                                No. <?php echo generateNoTransaksi(); ?><br>
                                Date: <?php echo date('d/m/Y'); ?>
                            </div>

                            <!-- Payment Form -->
                            <form method="POST" action="" id="formPembayaran">
                                <input type="hidden" name="no_transaksi" value="<?php echo generateNoTransaksi(); ?>">
                                <input type="hidden" name="tgl_bayar" value="<?php echo date('Y-m-d'); ?>">
                                
                                <div class="mb-3">
                                    <label for="nim" class="form-label fw-bold">NIM <span class="text-danger">*</span></label>
                                    <select class="form-select" id="nim" name="nim" required onchange="window.location.href='pembayaran.php?nim=' + this.value">
                                        <option value="">Pilih Mahasiswa</option>
                                        <?php foreach ($mahasiswa_list as $mhs): ?>
                                            <option value="<?php echo $mhs['nim']; ?>" 
                                                <?php echo (isset($_GET['nim']) && $_GET['nim'] == $mhs['nim']) ? 'selected' : ''; ?>>
                                                <?php echo $mhs['nim'] . ' - ' . $mhs['nama']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="id_biaya" class="form-label fw-bold">Jenis Biaya <span class="text-danger">*</span></label>
                                    <select class="form-select" id="id_biaya" name="id_biaya" required>
                                        <option value="">Pilih Jenis Biaya</option>
                                        <?php foreach ($biaya_list as $biaya): ?>
                                            <option value="<?php echo $biaya['id_biaya']; ?>" 
                                                data-amount="<?php echo $biaya['jumlah_biaya']; ?>">
                                                <?php echo $biaya['nama_biaya']; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label for="nominal_bayar" class="form-label fw-bold">Nominal Bayar <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text">Rp</span>
                                        <input type="number" class="form-control" id="nominal_bayar" name="nominal_bayar" 
                                               required min="0" step="1000" placeholder="0">
                                    </div>
                                    <div class="form-text">
                                        Biaya seharusnya: <span id="biaya-seharusnya" class="fw-bold">Rp 0</span>
                                        <span id="status-pembayaran" class="badge ms-2"></span>
                                    </div>
                                </div>

                                <div class="d-grid mt-4">
                                    <button type="submit" name="simpan" class="btn btn-primary btn-lg">
                                        <i class="fas fa-save me-2"></i> Simpan Pembayaran
                                    </button>
                                </div>
                            </form>

                            <!-- Payment Status -->
                            <?php if (!empty($payment_status)): ?>
                            <div class="payment-status">
                                <h5 class="mb-3"><i class="fas fa-info-circle me-2"></i>Status Pembayaran</h5>
                                <?php foreach ($payment_status as $id_biaya => $status): ?>
                                    <div class="payment-item">
                                        <div>
                                            <strong><?php echo $status['nama_biaya']; ?></strong>
                                            <div class="text-muted small">
                                                Rp <?php echo number_format($status['jumlah_biaya'], 0, ',', '.'); ?>
                                                <?php if ($status['total_bayar'] > 0): ?>
                                                    (Sudah bayar: Rp <?php echo number_format($status['total_bayar'], 0, ',', '.'); ?>)
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div>
                                            <?php if ($status['status'] == 'LUNAS'): ?>
                                                <span class="badge bg-success status-badge">LUNAS</span>
                                            <?php else: ?>
                                                <span class="badge bg-warning text-dark status-badge">BELUM LUNAS</span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto calculate payment status
        document.getElementById('id_biaya')?.addEventListener('change', function(e) {
            updatePaymentStatus();
        });

        document.getElementById('nominal_bayar')?.addEventListener('input', function(e) {
            updatePaymentStatus();
        });

        function updatePaymentStatus() {
            const biayaSelect = document.getElementById('id_biaya');
            const nominalInput = document.getElementById('nominal_bayar');
            const biayaSeharusnya = document.getElementById('biaya-seharusnya');
            const statusPembayaran = document.getElementById('status-pembayaran');
            
            if (biayaSelect.value && biayaSelect.selectedOptions[0].dataset.amount) {
                const biayaAmount = parseInt(biayaSelect.selectedOptions[0].dataset.amount);
                biayaSeharusnya.textContent = 'Rp ' + biayaAmount.toLocaleString('id-ID');
                
                if (nominalInput.value) {
                    const nominal = parseInt(nominalInput.value);
                    if (nominal >= biayaAmount) {
                        statusPembayaran.innerHTML = '<span class="badge bg-success">LUNAS</span>';
                    } else {
                        const kurang = biayaAmount - nominal;
                        statusPembayaran.innerHTML = '<span class="badge bg-warning text-dark">KURANG: Rp ' + kurang.toLocaleString('id-ID') + '</span>';
                    }
                } else {
                    statusPembayaran.innerHTML = '';
                }
            } else {
                biayaSeharusnya.textContent = 'Rp 0';
                statusPembayaran.innerHTML = '';
            }
        }

        // Initialize payment status on page load
        document.addEventListener('DOMContentLoaded', function() {
            updatePaymentStatus();
        });

        // Form validation
        document.getElementById('formPembayaran')?.addEventListener('submit', function(e) {
            const nim = document.getElementById('nim').value;
            const idBiaya = document.getElementById('id_biaya').value;
            const nominalBayar = document.getElementById('nominal_bayar').value;

            if (!nim) {
                alert('Mahasiswa harus dipilih!');
                e.preventDefault();
                return;
            }

            if (!idBiaya) {
                alert('Jenis biaya harus dipilih!');
                e.preventDefault();
                return;
            }

            if (!nominalBayar || parseInt(nominalBayar) <= 0) {
                alert('Nominal bayar harus diisi dengan angka yang valid!');
                e.preventDefault();
                return;
            }
        });

        // Auto format number inputs
        document.getElementById('nominal_bayar')?.addEventListener('blur', function(e) {
            if (this.value) {
                this.value = parseInt(this.value).toString();
            }
        });
    </script>
</body>
</html>