<?php
session_start();
require_once 'koneksi.php';
require_once 'includes.php';

checkAuthentication();

// Get filter parameters
$start_date = isset($_GET['start_date']) ? escape($_GET['start_date']) : date('Y-m-01');
$end_date = isset($_GET['end_date']) ? escape($_GET['end_date']) : date('Y-m-d');
$jenis_laporan = isset($_GET['jenis_laporan']) ? escape($_GET['jenis_laporan']) : 'summary';

// Validate dates
if ($start_date > $end_date) {
    $start_date = $end_date;
}

// Get data based on report type
$laporan_data = [];
$total_pembayaran = 0;
$total_transaksi = 0;

switch ($jenis_laporan) {
    case 'summary':
        // Summary report
        $laporan_data = getAll("
            SELECT 
                DATE(p.tgl_bayar) as tanggal,
                COUNT(*) as jumlah_transaksi,
                SUM(p.nominal_bayar) as total_pembayaran
            FROM pembayaran p
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY DATE(p.tgl_bayar)
            ORDER BY tanggal DESC
        ");
        
        $summary_total = getSingle("
            SELECT 
                COUNT(*) as total_transaksi,
                SUM(p.nominal_bayar) as total_pembayaran
            FROM pembayaran p
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
        ");
        
        $total_transaksi = $summary_total['total_transaksi'] ?: 0;
        $total_pembayaran = $summary_total['total_pembayaran'] ?: 0;
        break;
        
    case 'per_biaya':
        // Report by biaya type
        $laporan_data = getAll("
            SELECT 
                b.id_biaya,
                b.nama_biaya,
                COUNT(*) as jumlah_transaksi,
                SUM(p.nominal_bayar) as total_pembayaran,
                AVG(p.nominal_bayar) as rata_rata
            FROM pembayaran p
            JOIN biaya b ON p.id_biaya = b.id_biaya
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY b.id_biaya, b.nama_biaya
            ORDER BY total_pembayaran DESC
        ");
        
        $total_transaksi = array_sum(array_column($laporan_data, 'jumlah_transaksi'));
        $total_pembayaran = array_sum(array_column($laporan_data, 'total_pembayaran'));
        break;
        
    case 'per_mahasiswa':
        // Report by mahasiswa
        $laporan_data = getAll("
            SELECT 
                m.nim,
                m.nama,
                m.jurusan,
                m.jenjang,
                COUNT(*) as jumlah_transaksi,
                SUM(p.nominal_bayar) as total_pembayaran
            FROM pembayaran p
            JOIN mahasiswa m ON p.nim = m.nim
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
            GROUP BY m.nim, m.nama, m.jurusan, m.jenjang
            ORDER BY total_pembayaran DESC
        ");
        
        $total_transaksi = array_sum(array_column($laporan_data, 'jumlah_transaksi'));
        $total_pembayaran = array_sum(array_column($laporan_data, 'total_pembayaran'));
        break;
        
    case 'per_jurusan':
        // Report by jurusan
        $laporan_data = getAll("
            SELECT 
                m.jurusan,
                COUNT(*) as jumlah_transaksi,
                COUNT(DISTINCT m.nim) as jumlah_mahasiswa,
                SUM(p.nominal_bayar) as total_pembayaran,
                AVG(p.nominal_bayar) as rata_rata
            FROM pembayaran p
            JOIN mahasiswa m ON p.nim = m.nim
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
            AND m.jurusan IS NOT NULL AND m.jurusan != ''
            GROUP BY m.jurusan
            ORDER BY total_pembayaran DESC
        ");
        
        $total_transaksi = array_sum(array_column($laporan_data, 'jumlah_transaksi'));
        $total_pembayaran = array_sum(array_column($laporan_data, 'total_pembayaran'));
        break;
        
    case 'detail':
        // Detailed transaction report
        $laporan_data = getAll("
            SELECT 
                p.no_transaksi,
                p.tgl_bayar,
                m.nim,
                m.nama as nama_mahasiswa,
                m.jurusan,
                b.id_biaya,
                b.nama_biaya,
                b.jumlah_biaya,
                p.nominal_bayar,
                CASE 
                    WHEN p.nominal_bayar >= b.jumlah_biaya THEN 'LUNAS'
                    ELSE 'BELUM LUNAS'
                END as status_pembayaran
            FROM pembayaran p
            JOIN mahasiswa m ON p.nim = m.nim
            JOIN biaya b ON p.id_biaya = b.id_biaya
            WHERE p.tgl_bayar BETWEEN '$start_date' AND '$end_date 23:59:59'
            ORDER BY p.tgl_bayar DESC, p.no_transaksi DESC
        ");
        
        $total_transaksi = count($laporan_data);
        $total_pembayaran = array_sum(array_column($laporan_data, 'nominal_bayar'));
        break;
}

// Get statistics for cards
$stats_today = getSingle("
    SELECT 
        COUNT(*) as transaksi_hari_ini,
        SUM(nominal_bayar) as pembayaran_hari_ini
    FROM pembayaran 
    WHERE DATE(tgl_bayar) = CURDATE()
");

$stats_month = getSingle("
    SELECT 
        COUNT(*) as transaksi_bulan_ini,
        SUM(nominal_bayar) as pembayaran_bulan_ini
    FROM pembayaran 
    WHERE MONTH(tgl_bayar) = MONTH(CURDATE()) 
    AND YEAR(tgl_bayar) = YEAR(CURDATE())
");

$stats_year = getSingle("
    SELECT 
        COUNT(*) as transaksi_tahun_ini,
        SUM(nominal_bayar) as pembayaran_tahun_ini
    FROM pembayaran 
    WHERE YEAR(tgl_bayar) = YEAR(CURDATE())
");

// Top payers this month
$top_payers = getAll("
    SELECT 
        m.nim,
        m.nama,
        m.jurusan,
        SUM(p.nominal_bayar) as total_pembayaran
    FROM pembayaran p
    JOIN mahasiswa m ON p.nim = m.nim
    WHERE MONTH(p.tgl_bayar) = MONTH(CURDATE()) 
    AND YEAR(p.tgl_bayar) = YEAR(CURDATE())
    GROUP BY m.nim, m.nama, m.jurusan
    ORDER BY total_pembayaran DESC
    LIMIT 5
");

// Monthly trend data for chart
$monthly_trend = getAll("
    SELECT 
        DATE_FORMAT(tgl_bayar, '%Y-%m') as bulan,
        COUNT(*) as jumlah_transaksi,
        SUM(nominal_bayar) as total_pembayaran
    FROM pembayaran 
    WHERE tgl_bayar >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(tgl_bayar, '%Y-%m')
    ORDER BY bulan
");
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - SIKEMAS</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .form-control:focus, .form-select:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
        }
        .report-card {
            transition: transform 0.2s;
        }
        .report-card:hover {
            transform: translateY(-2px);
        }
        .table-report {
            font-size: 0.9rem;
        }
        .table-report th {
            background-color: #667eea;
            color: white;
        }
        .chart-container {
            position: relative;
            height: 300px;
            width: 100%;
        }
        .badge-lunas {
            background-color: #28a745;
        }
        .badge-belum-lunas {
            background-color: #ffc107;
            color: #000;
        }
        .summary-box {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 20px;
        }
        .trend-up {
            color: #28a745;
        }
        .trend-down {
            color: #dc3545;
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
                            <a class="nav-link" href="pembayaran.php">
                                <i class="fas fa-money-bill-wave me-2"></i> Pembayaran
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="laporan.php">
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
                        <i class="fas fa-chart-bar me-2"></i> Laporan Keuangan
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <span class="me-3">Welcome, <?php echo $_SESSION['user_name']; ?></span>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card report-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-muted">Hari Ini</h6>
                                        <h4 class="text-primary">Rp <?php echo number_format($stats_today['pembayaran_hari_ini'] ?: 0, 0, ',', '.'); ?></h4>
                                        <small class="text-muted"><?php echo $stats_today['transaksi_hari_ini'] ?: 0; ?> transaksi</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-day fa-2x text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card report-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-muted">Bulan Ini</h6>
                                        <h4 class="text-success">Rp <?php echo number_format($stats_month['pembayaran_bulan_ini'] ?: 0, 0, ',', '.'); ?></h4>
                                        <small class="text-muted"><?php echo $stats_month['transaksi_bulan_ini'] ?: 0; ?> transaksi</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar-alt fa-2x text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card report-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-muted">Tahun Ini</h6>
                                        <h4 class="text-info">Rp <?php echo number_format($stats_year['pembayaran_tahun_ini'] ?: 0, 0, ',', '.'); ?></h4>
                                        <small class="text-muted"><?php echo $stats_year['transaksi_tahun_ini'] ?: 0; ?> transaksi</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-calendar fa-2x text-info"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="card report-card">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h6 class="card-title text-muted">Total Mahasiswa</h6>
                                        <h4 class="text-warning"><?php echo getSingle("SELECT COUNT(*) as total FROM mahasiswa")['total']; ?></h4>
                                        <small class="text-muted">Terdaftar</small>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="fas fa-users fa-2x text-warning"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-md-4">
                        <!-- Filter Laporan -->
                        <div class="card">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-filter me-2"></i> Filter Laporan
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="GET" action="" id="filterForm">
                                    <div class="mb-3">
                                        <label for="jenis_laporan" class="form-label">Jenis Laporan</label>
                                        <select class="form-select" id="jenis_laporan" name="jenis_laporan" required>
                                            <option value="summary" <?php echo $jenis_laporan == 'summary' ? 'selected' : ''; ?>>Summary Harian</option>
                                            <option value="per_biaya" <?php echo $jenis_laporan == 'per_biaya' ? 'selected' : ''; ?>>Per Jenis Biaya</option>
                                            <option value="per_mahasiswa" <?php echo $jenis_laporan == 'per_mahasiswa' ? 'selected' : ''; ?>>Per Mahasiswa</option>
                                            <option value="per_jurusan" <?php echo $jenis_laporan == 'per_jurusan' ? 'selected' : ''; ?>>Per Jurusan</option>
                                            <option value="detail" <?php echo $jenis_laporan == 'detail' ? 'selected' : ''; ?>>Detail Transaksi</option>
                                        </select>
                                    </div>
                                    <div class="mb-3">
                                        <label for="start_date" class="form-label">Tanggal Mulai</label>
                                        <input type="date" class="form-control" id="start_date" name="start_date" 
                                               value="<?php echo $start_date; ?>" required>
                                    </div>
                                    <div class="mb-3">
                                        <label for="end_date" class="form-label">Tanggal Akhir</label>
                                        <input type="date" class="form-control" id="end_date" name="end_date" 
                                               value="<?php echo $end_date; ?>" required>
                                    </div>
                                    <div class="d-grid gap-2">
                                        <button type="submit" class="btn btn-primary">
                                            <i class="fas fa-search me-1"></i> Tampilkan Laporan
                                        </button>
                                        <button type="button" class="btn btn-success" onclick="printReport()">
                                            <i class="fas fa-print me-1"></i> Cetak Laporan
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <!-- Top Payers -->
                        <div class="card mt-3">
                            <div class="card-header">
                                <h6 class="card-title mb-0">
                                    <i class="fas fa-trophy me-2"></i> Pembayar Bulan Ini
                                </h6>
                            </div>
                            <div class="card-body">
                                <?php if (!empty($top_payers)): ?>
                                    <?php foreach ($top_payers as $index => $payer): ?>
                                        <div class="d-flex justify-content-between align-items-center mb-2 p-2 border rounded">
                                            <div>
                                                <div class="fw-bold"><?php echo $payer['nama']; ?></div>
                                                <small class="text-muted"><?php echo $payer['nim']; ?></small>
                                            </div>
                                            <div class="text-end">
                                                <div class="text-success fw-bold">Rp <?php echo number_format($payer['total_pembayaran'], 0, ',', '.'); ?></div>
                                                <span class="badge bg-primary">#<?php echo $index + 1; ?></span>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <p class="text-muted text-center">Tidak ada data</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-8">
                        <!-- Summary Box -->
                        <div class="summary-box">
                            <div class="row text-center">
                                <div class="col-6">
                                    <h3>Rp <?php echo number_format($total_pembayaran, 0, ',', '.'); ?></h3>
                                    <small>Total Pembayaran</small>
                                </div>
                                <div class="col-6">
                                    <h3><?php echo $total_transaksi; ?></h3>
                                    <small>Total Transaksi</small>
                                </div>
                            </div>
                            <div class="text-center mt-2">
                                <small>
                                    Periode: <?php echo date('d M Y', strtotime($start_date)); ?> - <?php echo date('d M Y', strtotime($end_date)); ?>
                                    | Jenis: <?php echo ucfirst(str_replace('_', ' ', $jenis_laporan)); ?>
                                </small>
                            </div>
                        </div>

                        <!-- Chart Section -->
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-chart-line me-2"></i> Trend Pembayaran 6 Bulan Terakhir
                                </h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="trendChart"></canvas>
                                </div>
                            </div>
                        </div>

                        <!-- Laporan Table -->
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">
                                    <i class="fas fa-table me-2"></i> 
                                    <?php echo ucfirst(str_replace('_', ' ', $jenis_laporan)); ?> Report
                                </h5>
                                <span class="badge bg-primary">
                                    <?php echo count($laporan_data); ?> Records
                                </span>
                            </div>
                            <div class="card-body">
                                <?php if (empty($laporan_data)): ?>
                                    <div class="text-center py-4">
                                        <i class="fas fa-chart-bar fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">Tidak ada data untuk periode yang dipilih</h5>
                                        <p class="text-muted">Silakan pilih periode atau jenis laporan lainnya</p>
                                    </div>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover table-report" id="reportTable">
                                            <thead>
                                                <?php switch ($jenis_laporan): 
                                                    case 'summary': ?>
                                                        <tr>
                                                            <th>Tanggal</th>
                                                            <th class="text-center">Jumlah Transaksi</th>
                                                            <th class="text-end">Total Pembayaran</th>
                                                            <th class="text-end">Rata-rata</th>
                                                        </tr>
                                                        <?php break; ?>
                                                    <?php case 'per_biaya': ?>
                                                        <tr>
                                                            <th>Jenis Biaya</th>
                                                            <th class="text-center">Jumlah Transaksi</th>
                                                            <th class="text-end">Total Pembayaran</th>
                                                            <th class="text-end">Rata-rata</th>
                                                        </tr>
                                                        <?php break; ?>
                                                    <?php case 'per_mahasiswa': ?>
                                                        <tr>
                                                            <th>Mahasiswa</th>
                                                            <th>Jurusan</th>
                                                            <th class="text-center">Transaksi</th>
                                                            <th class="text-end">Total Pembayaran</th>
                                                        </tr>
                                                        <?php break; ?>
                                                    <?php case 'per_jurusan': ?>
                                                        <tr>
                                                            <th>Jurusan</th>
                                                            <th class="text-center">Mahasiswa</th>
                                                            <th class="text-center">Transaksi</th>
                                                            <th class="text-end">Total Pembayaran</th>
                                                            <th class="text-end">Rata-rata</th>
                                                        </tr>
                                                        <?php break; ?>
                                                    <?php case 'detail': ?>
                                                        <tr>
                                                            <th>No. Transaksi</th>
                                                            <th>Tanggal</th>
                                                            <th>Mahasiswa</th>
                                                            <th>Jenis Biaya</th>
                                                            <th class="text-end">Nominal</th>
                                                            <th class="text-center">Status</th>
                                                        </tr>
                                                        <?php break; ?>
                                                <?php endswitch; ?>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($laporan_data as $data): ?>
                                                    <?php switch ($jenis_laporan): 
                                                        case 'summary': ?>
                                                            <tr>
                                                                <td><?php echo date('d M Y', strtotime($data['tanggal'])); ?></td>
                                                                <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'] / $data['jumlah_transaksi'], 0, ',', '.'); ?></td>
                                                            </tr>
                                                            <?php break; ?>
                                                        <?php case 'per_biaya': ?>
                                                            <tr>
                                                                <td>
                                                                    <strong><?php echo $data['id_biaya']; ?></strong><br>
                                                                    <small><?php echo $data['nama_biaya']; ?></small>
                                                                </td>
                                                                <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['rata_rata'], 0, ',', '.'); ?></td>
                                                            </tr>
                                                            <?php break; ?>
                                                        <?php case 'per_mahasiswa': ?>
                                                            <tr>
                                                                <td>
                                                                    <strong><?php echo $data['nama']; ?></strong><br>
                                                                    <small class="text-muted"><?php echo $data['nim']; ?></small>
                                                                </td>
                                                                <td><?php echo $data['jurusan'] ?: '-'; ?></td>
                                                                <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                                            </tr>
                                                            <?php break; ?>
                                                        <?php case 'per_jurusan': ?>
                                                            <tr>
                                                                <td><strong><?php echo $data['jurusan']; ?></strong></td>
                                                                <td class="text-center"><?php echo $data['jumlah_mahasiswa']; ?></td>
                                                                <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                                                <td class="text-end">Rp <?php echo number_format($data['rata_rata'], 0, ',', '.'); ?></td>
                                                            </tr>
                                                            <?php break; ?>
                                                        <?php case 'detail': ?>
                                                            <tr>
                                                                <td><strong><?php echo $data['no_transaksi']; ?></strong></td>
                                                                <td><?php echo date('d/m/Y', strtotime($data['tgl_bayar'])); ?></td>
                                                                <td>
                                                                    <?php echo $data['nama_mahasiswa']; ?><br>
                                                                    <small class="text-muted"><?php echo $data['nim']; ?></small>
                                                                </td>
                                                                <td>
                                                                    <span class="badge bg-secondary"><?php echo $data['id_biaya']; ?></span><br>
                                                                    <small><?php echo $data['nama_biaya']; ?></small>
                                                                </td>
                                                                <td class="text-end">Rp <?php echo number_format($data['nominal_bayar'], 0, ',', '.'); ?></td>
                                                                <td class="text-center">
                                                                    <span class="badge <?php echo $data['status_pembayaran'] == 'LUNAS' ? 'badge-lunas' : 'badge-belum-lunas'; ?>">
                                                                        <?php echo $data['status_pembayaran']; ?>
                                                                    </span>
                                                                </td>
                                                            </tr>
                                                            <?php break; ?>
                                                    <?php endswitch; ?>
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
        // Trend Chart
        const trendCtx = document.getElementById('trendChart')?.getContext('2d');
        if (trendCtx) {
            const monthlyData = <?php echo json_encode($monthly_trend); ?>;
            
            const months = monthlyData.map(item => {
                const date = new Date(item.bulan + '-01');
                return date.toLocaleDateString('id-ID', { month: 'short', year: 'numeric' });
            });
            
            const transactions = monthlyData.map(item => item.jumlah_transaksi);
            const payments = monthlyData.map(item => item.total_pembayaran);
            
            new Chart(trendCtx, {
                type: 'line',
                data: {
                    labels: months,
                    datasets: [
                        {
                            label: 'Jumlah Transaksi',
                            data: transactions,
                            borderColor: '#667eea',
                            backgroundColor: 'rgba(102, 126, 234, 0.1)',
                            yAxisID: 'y',
                            tension: 0.4
                        },
                        {
                            label: 'Total Pembayaran (Rp)',
                            data: payments,
                            borderColor: '#28a745',
                            backgroundColor: 'rgba(40, 167, 69, 0.1)',
                            yAxisID: 'y1',
                            tension: 0.4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false,
                    },
                    scales: {
                        y: {
                            type: 'linear',
                            display: true,
                            position: 'left',
                            title: {
                                display: true,
                                text: 'Jumlah Transaksi'
                            }
                        },
                        y1: {
                            type: 'linear',
                            display: true,
                            position: 'right',
                            title: {
                                display: true,
                                text: 'Total Pembayaran (Rp)'
                            },
                            grid: {
                                drawOnChartArea: false,
                            },
                        }
                    }
                }
            });
        }

        // Print Report - Improved Version
        function printReport() {
            // Store original contents
            const originalContents = document.body.innerHTML;
            
            // Create print-friendly content
            const printContent = `
                <!DOCTYPE html>
                <html>
                <head>
                    <title>LAPORAN SIKEMAS - <?php echo date('d M Y'); ?></title>
                    <meta charset="UTF-8">
                    <style>
                        @media print {
                            @page {
                                size: A4;
                                margin: 1cm;
                            }
                            
                            body {
                                font-family: 'Arial', sans-serif;
                                font-size: 12px;
                                line-height: 1.4;
                                color: #000;
                                background: white;
                                margin: 0;
                                padding: 15px;
                            }
                            
                            .print-header {
                                text-align: center;
                                border-bottom: 3px double #333;
                                padding-bottom: 15px;
                                margin-bottom: 20px;
                            }
                            
                            .print-header h1 {
                                font-size: 20px;
                                margin: 0 0 5px 0;
                                color: #2c3e50;
                            }
                            
                            .print-header h2 {
                                font-size: 16px;
                                margin: 0 0 10px 0;
                                color: #34495e;
                                font-weight: normal;
                            }
                            
                            .print-summary {
                                background: #f8f9fa;
                                border: 1px solid #dee2e6;
                                border-radius: 5px;
                                padding: 15px;
                                margin-bottom: 20px;
                                display: flex;
                                justify-content: space-between;
                                align-items: center;
                            }
                            
                            .print-summary-item {
                                text-align: center;
                                flex: 1;
                            }
                            
                            .print-summary-value {
                                font-size: 18px;
                                font-weight: bold;
                                color: #2c3e50;
                                margin-bottom: 5px;
                            }
                            
                            .print-summary-label {
                                font-size: 12px;
                                color: #6c757d;
                                text-transform: uppercase;
                            }
                            
                            .print-info {
                                background: #e8f4fd;
                                border: 1px solid #b8daff;
                                border-radius: 5px;
                                padding: 10px 15px;
                                margin-bottom: 20px;
                                font-size: 11px;
                            }
                            
                            .print-table {
                                width: 100%;
                                border-collapse: collapse;
                                margin-bottom: 20px;
                            }
                            
                            .print-table th {
                                background: #2c3e50;
                                color: white;
                                font-weight: bold;
                                padding: 8px 10px;
                                text-align: left;
                                border: 1px solid #34495e;
                                font-size: 11px;
                            }
                            
                            .print-table td {
                                padding: 6px 10px;
                                border: 1px solid #dee2e6;
                                font-size: 11px;
                                vertical-align: top;
                            }
                            
                            .print-table tr:nth-child(even) {
                                background: #f8f9fa;
                            }
                            
                            .print-footer {
                                text-align: center;
                                margin-top: 30px;
                                padding-top: 15px;
                                border-top: 1px solid #dee2e6;
                                font-size: 10px;
                                color: #6c757d;
                            }
                            
                            .badge-lunas {
                                background: #28a745;
                                color: white;
                                padding: 3px 8px;
                                border-radius: 10px;
                                font-size: 10px;
                                font-weight: bold;
                            }
                            
                            .badge-belum-lunas {
                                background: #ffc107;
                                color: #000;
                                padding: 3px 8px;
                                border-radius: 10px;
                                font-size: 10px;
                                font-weight: bold;
                            }
                            
                            .text-end {
                                text-align: right;
                            }
                            
                            .text-center {
                                text-align: center;
                            }
                            
                            .fw-bold {
                                font-weight: bold;
                            }
                            
                            .text-muted {
                                color: #6c757d;
                            }
                            
                            .mb-0 {
                                margin-bottom: 0;
                            }
                            
                            .mt-2 {
                                margin-top: 10px;
                            }
                        }
                    </style>
                </head>
                <body>
                    <div class="print-header">
                        <h1>SISTEM KEUANGAN MAHASISWA (SIKEMAS)</h1>
                        <h2>LAPORAN KEUANGAN</h2>
                    </div>
                    
                    <div class="print-info">
                        <strong>Periode Laporan:</strong> <?php echo date('d F Y', strtotime($start_date)); ?> - <?php echo date('d F Y', strtotime($end_date)); ?><br>
                        <strong>Jenis Laporan:</strong> <?php echo ucfirst(str_replace('_', ' ', $jenis_laporan)); ?><br>
                        <strong>Tanggal Cetak:</strong> <?php echo date('d F Y H:i:s'); ?><br>
                        <strong>User:</strong> <?php echo $_SESSION['user_name']; ?>
                    </div>
                    
                    <div class="print-summary">
                        <div class="print-summary-item">
                            <div class="print-summary-value">Rp <?php echo number_format($total_pembayaran, 0, ',', '.'); ?></div>
                            <div class="print-summary-label">Total Pembayaran</div>
                        </div>
                        <div class="print-summary-item">
                            <div class="print-summary-value"><?php echo $total_transaksi; ?></div>
                            <div class="print-summary-label">Total Transaksi</div>
                        </div>
                    </div>
                    
                    <?php if (!empty($laporan_data)): ?>
                    <table class="print-table">
                        <thead>
                            <?php switch ($jenis_laporan): 
                                case 'summary': ?>
                                    <tr>
                                        <th width="20%">Tanggal</th>
                                        <th width="20%" class="text-center">Jumlah Transaksi</th>
                                        <th width="30%" class="text-end">Total Pembayaran</th>
                                        <th width="30%" class="text-end">Rata-rata per Transaksi</th>
                                    </tr>
                                    <?php break; ?>
                                <?php case 'per_biaya': ?>
                                    <tr>
                                        <th width="40%">Jenis Biaya</th>
                                        <th width="15%" class="text-center">Jumlah Transaksi</th>
                                        <th width="25%" class="text-end">Total Pembayaran</th>
                                        <th width="20%" class="text-end">Rata-rata</th>
                                    </tr>
                                    <?php break; ?>
                                <?php case 'per_mahasiswa': ?>
                                    <tr>
                                        <th width="40%">Mahasiswa</th>
                                        <th width="25%">Jurusan</th>
                                        <th width="15%" class="text-center">Jumlah Transaksi</th>
                                        <th width="20%" class="text-end">Total Pembayaran</th>
                                    </tr>
                                    <?php break; ?>
                                <?php case 'per_jurusan': ?>
                                    <tr>
                                        <th width="30%">Jurusan</th>
                                        <th width="15%" class="text-center">Jumlah Mahasiswa</th>
                                        <th width="15%" class="text-center">Jumlah Transaksi</th>
                                        <th width="20%" class="text-end">Total Pembayaran</th>
                                        <th width="20%" class="text-end">Rata-rata</th>
                                    </tr>
                                    <?php break; ?>
                                <?php case 'detail': ?>
                                    <tr>
                                        <th width="15%">No. Transaksi</th>
                                        <th width="12%">Tanggal</th>
                                        <th width="25%">Mahasiswa</th>
                                        <th width="20%">Jenis Biaya</th>
                                        <th width="13%" class="text-end">Nominal</th>
                                        <th width="15%" class="text-center">Status</th>
                                    </tr>
                                    <?php break; ?>
                            <?php endswitch; ?>
                        </thead>
                        <tbody>
                            <?php foreach ($laporan_data as $data): ?>
                                <?php switch ($jenis_laporan): 
                                    case 'summary': ?>
                                        <tr>
                                            <td><?php echo date('d M Y', strtotime($data['tanggal'])); ?></td>
                                            <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                            <td class="text-end fw-bold">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                            <td class="text-end">Rp <?php echo number_format($data['total_pembayaran'] / $data['jumlah_transaksi'], 0, ',', '.'); ?></td>
                                        </tr>
                                        <?php break; ?>
                                    <?php case 'per_biaya': ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $data['id_biaya']; ?></div>
                                                <div class="text-muted"><?php echo $data['nama_biaya']; ?></div>
                                            </td>
                                            <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                            <td class="text-end fw-bold">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                            <td class="text-end">Rp <?php echo number_format($data['rata_rata'], 0, ',', '.'); ?></td>
                                        </tr>
                                        <?php break; ?>
                                    <?php case 'per_mahasiswa': ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold"><?php echo $data['nama']; ?></div>
                                                <div class="text-muted">NIM: <?php echo $data['nim']; ?></div>
                                            </td>
                                            <td><?php echo $data['jurusan'] ?: '-'; ?></td>
                                            <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                            <td class="text-end fw-bold">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                        </tr>
                                        <?php break; ?>
                                    <?php case 'per_jurusan': ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $data['jurusan']; ?></td>
                                            <td class="text-center"><?php echo $data['jumlah_mahasiswa']; ?></td>
                                            <td class="text-center"><?php echo $data['jumlah_transaksi']; ?></td>
                                            <td class="text-end fw-bold">Rp <?php echo number_format($data['total_pembayaran'], 0, ',', '.'); ?></td>
                                            <td class="text-end">Rp <?php echo number_format($data['rata_rata'], 0, ',', '.'); ?></td>
                                        </tr>
                                        <?php break; ?>
                                    <?php case 'detail': ?>
                                        <tr>
                                            <td class="fw-bold"><?php echo $data['no_transaksi']; ?></td>
                                            <td><?php echo date('d/m/Y', strtotime($data['tgl_bayar'])); ?></td>
                                            <td>
                                                <div class="fw-bold"><?php echo $data['nama_mahasiswa']; ?></div>
                                                <div class="text-muted">NIM: <?php echo $data['nim']; ?></div>
                                            </td>
                                            <td>
                                                <div class="fw-bold"><?php echo $data['id_biaya']; ?></div>
                                                <div class="text-muted"><?php echo $data['nama_biaya']; ?></div>
                                            </td>
                                            <td class="text-end fw-bold">Rp <?php echo number_format($data['nominal_bayar'], 0, ',', '.'); ?></td>
                                            <td class="text-center">
                                                <span class="<?php echo $data['status_pembayaran'] == 'LUNAS' ? 'badge-lunas' : 'badge-belum-lunas'; ?>">
                                                    <?php echo $data['status_pembayaran']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php break; ?>
                                <?php endswitch; ?>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                    
                    <div class="print-footer">
                        Laporan ini dicetak secara otomatis dari Sistem Keuangan Mahasiswa (SIKEMAS)<br>
                        Hak Cipta © <?php echo date('Y'); ?> - Universitas Example
                    </div>
                    <?php else: ?>
                    <div style="text-align: center; padding: 40px; color: #6c757d;">
                        <h3>Tidak Ada Data</h3>
                        <p>Tidak ada data transaksi untuk periode yang dipilih.</p>
                    </div>
                    <?php endif; ?>
                </body>
                </html>
            `;
            
            // Replace body content with print content
            document.body.innerHTML = printContent;
            
            // Print the document
            window.print();
            
            // Restore original content
            document.body.innerHTML = originalContents;
            
            // Refresh the page to restore functionality
            window.location.reload();
        }

        // Date validation
        document.getElementById('start_date')?.addEventListener('change', function() {
            const endDate = document.getElementById('end_date');
            if (this.value > endDate.value) {
                endDate.value = this.value;
            }
        });

        document.getElementById('end_date')?.addEventListener('change', function() {
            const startDate = document.getElementById('start_date');
            if (this.value < startDate.value) {
                startDate.value = this.value;
            }
        });
    </script>
</body>
</html>