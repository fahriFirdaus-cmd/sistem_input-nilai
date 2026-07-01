<?php
// 1. MEMULAI MEMORI SESSION UNTUK DATA ARRAY & LOGIN
session_start();

// Data dummy awal
if (!isset($_SESSION['data_mhs'])) {
    $_SESSION['data_mhs'] = [
        ['nim' => '2255201001', 'nama' => 'Ahmad Fauzi', 'mata_kuliah' => 'Pemrograman Web', 'tugas' => 85, 'uts' => 80, 'uas' => 90, 'akhir' => 86, 'grade' => 'A', 'status' => 'LULUS'],
        ['nim' => '2255201002', 'nama' => 'Siti Aminah', 'mata_kuliah' => 'Struktur Data', 'tugas' => 75, 'uts' => 70, 'uas' => 80, 'akhir' => 76, 'grade' => 'B', 'status' => 'LULUS'],
        ['nim' => '2255201003', 'nama' => 'Budi Santoso', 'mata_kuliah' => 'Basis Data', 'tugas' => 50, 'uts' => 55, 'uas' => 45, 'akhir' => 49, 'grade' => 'D', 'status' => 'GAGAL'],
    ];
}

// Logika Proses Login
$error_login = "";
if (isset($_POST['proses_login'])) {
    if ($_POST['username'] === 'admin' && $_POST['password'] === 'admin') {
        $_SESSION['is_logged_in'] = true;
        header("Location: index.php?page=dashboard");
        exit();
    } else {
        $error_login = "Invalid credentials. Please try again.";
    }
}

// Logika Proses Logout
if (isset($_GET['action']) && $_GET['action'] == 'logout') {
    unset($_SESSION['is_logged_in']);
    header("Location: index.php");
    exit();
}

// Ekspor CSV
if (isset($_GET['action']) && $_GET['action'] == 'export_csv' && isset($_SESSION['is_logged_in'])) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=data_nilai_mahasiswa.csv');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('NIM', 'Nama Lengkap', 'Mata Kuliah', 'Tugas', 'UTS', 'UAS', 'Nilai Akhir', 'Grade', 'Status'));
    if (!empty($_SESSION['data_mhs'])) {
        foreach ($_SESSION['data_mhs'] as $row) {
            fputcsv($output, $row);
        }
    }
    fclose($output);
    exit();
}

// Hapus Data Spesifik
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['index']) && isset($_SESSION['is_logged_in'])) {
    $index = $_GET['index'];
    if (isset($_SESSION['data_mhs'][$index])) {
        unset($_SESSION['data_mhs'][$index]);
        $_SESSION['data_mhs'] = array_values($_SESSION['data_mhs']); // Re-index array
    }
    header("Location: index.php?page=dashboard");
    exit();
}

// Proses Tambah / Edit Rekaman Nilai Baru
if (isset($_POST['simpan_nilai'])) {
    $nim         = htmlspecialchars($_POST['nim']);
    $nama        = htmlspecialchars($_POST['nama']);
    $mata_kuliah = htmlspecialchars($_POST['mata_kuliah']);
    $tugas       = intval($_POST['tugas']);
    $uts         = intval($_POST['uts']);
    $uas         = intval($_POST['uas']);
    $edit_index  = isset($_POST['edit_index']) && $_POST['edit_index'] !== "" ? intval($_POST['edit_index']) : -1;

    $akhir = ($tugas * 0.20) + ($uts * 0.30) + ($uas * 0.50);

    if ($akhir >= 85) { $grade = "A"; }
    elseif ($akhir >= 75) { $grade = "B"; }
    elseif ($akhir >= 60) { $grade = "C"; }
    elseif ($akhir >= 50) { $grade = "D"; }
    else { $grade = "E"; }

    $status = ($akhir >= 60) ? "LULUS" : "GAGAL";

    $data_baru = [
        'nim' => $nim, 'nama' => $nama, 'mata_kuliah' => $mata_kuliah,
        'tugas' => $tugas, 'uts' => $uts, 'uas' => $uas, 'akhir' => $akhir, 'grade' => $grade, 'status' => $status
    ];

    if ($edit_index >= 0 && isset($_SESSION['data_mhs'][$edit_index])) {
        $_SESSION['data_mhs'][$edit_index] = $data_baru; // Update existing
    } else {
        $_SESSION['data_mhs'][] = $data_baru; // Add new
    }

    header("Location: index.php?page=dashboard");
    exit();
}

// Proses Reset Semua Memori Data Nilai
if (isset($_POST['reset_system'])) {
    $_SESSION['data_mhs'] = [];
    header("Location: index.php?page=dashboard");
    exit();
}

// Router Alur Proteksi Halaman
if (!isset($_SESSION['is_logged_in']) || $_SESSION['is_logged_in'] !== true) {
    $page = 'login';
} else {
    $page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
}

// Persiapkan Data untuk Dashboard (Termasuk Pencarian)
$search_query = isset($_GET['search']) ? trim($_GET['search']) : "";
$display_data = [];
if ($search_query !== "") {
    foreach ($_SESSION['data_mhs'] as $index => $item) {
        if (stripos($item['nim'], $search_query) !== false || stripos($item['nama'], $search_query) !== false) {
            $item['original_index'] = $index;
            $display_data[] = $item;
        }
    }
} else {
    foreach ($_SESSION['data_mhs'] as $index => $item) {
        $item['original_index'] = $index;
        $display_data[] = $item;
    }
}
$display_data = array_reverse($display_data); // Show newest first

// Hitung Ringkasan Data Indikator
$total_mahasiswa = count($_SESSION['data_mhs']);
$rata_rata_nilai = 0;
if ($total_mahasiswa > 0) {
    $total_skor = 0;
    foreach ($_SESSION['data_mhs'] as $item) { $total_skor += $item['akhir']; }
    $rata_rata_nilai = $total_skor / $total_mahasiswa;
}

// Handle data for edit mode
$edit_data = null;
if (isset($_GET['action']) && $_GET['action'] == 'edit' && isset($_GET['index'])) {
    $idx = intval($_GET['index']);
    if (isset($_SESSION['data_mhs'][$idx])) {
        $edit_data = $_SESSION['data_mhs'][$idx];
        $edit_data['index'] = $idx;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Siakad - Sistem Akademik Premium</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if ($page == 'login'): ?>
<div class="container d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="glass-panel" style="width: 100%; max-width: 400px;">
        <div class="glass-header justify-content-center">
            <h4 class="fw-bold m-0"><i class="bi bi-shield-lock me-2"></i>Secure Login</h4>
        </div>
        <div class="glass-body">
            <div class="text-center mb-4">
                <h3 class="fw-bold text-gradient">Siakad Portal</h3>
                <p class="text-secondary small">Masukan kredensial admin Anda</p>
            </div>
            
            <?php if ($error_login !== ""): ?>
                <div class="alert alert-danger bg-transparent border-danger text-danger p-2 small text-center mb-3">
                    <i class="bi bi-exclamation-triangle me-1"></i> <?= $error_login ?>
                </div>
            <?php endif; ?>

            <form action="" method="POST">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control modern-input" placeholder="admin" required autocomplete="off">
                </div>
                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control modern-input" placeholder="••••••••" required>
                </div>
                <button type="submit" name="proses_login" class="btn modern-btn w-100 py-2">
                    Login to Dashboard <i class="bi bi-box-arrow-in-right"></i>
                </button>
            </form>
        </div>
    </div>
</div>

<?php else: ?>
<div class="container-fluid py-4" style="max-width: 1300px;">
    
    <!-- Top Navigation -->
    <div class="modern-nav justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-2">
            <i class="bi bi-mortarboard-fill fs-3 text-gradient"></i>
            <h4 class="fw-bold m-0 text-gradient d-none d-md-block">SIAKAD v2.0</h4>
        </div>
        <div class="d-flex gap-2 overflow-auto" style="white-space: nowrap;">
            <a href="index.php?page=dashboard" class="<?= $page == 'dashboard' ? 'active' : '' ?>"><i class="bi bi-grid-1x2 me-1"></i> Dashboard</a>
            <a href="index.php?page=mahasiswa" class="<?= $page == 'mahasiswa' ? 'active' : '' ?>"><i class="bi bi-people me-1"></i> Mahasiswa</a>
            <a href="index.php?page=matakuliah" class="<?= $page == 'matakuliah' ? 'active' : '' ?>"><i class="bi bi-book me-1"></i> Kurikulum</a>
            <a href="index.php?action=logout" class="text-danger" onclick="return confirm('Apakah Anda yakin ingin keluar?')"><i class="bi bi-power me-1"></i> Logout</a>
        </div>
    </div>

    <?php if ($page == 'dashboard'): ?>
        
        <!-- Statistics Row -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="stat-card">
                    <span class="stat-title"><i class="bi bi-people-fill me-2 text-primary"></i>Total Mahasiswa</span>
                    <h2 class="stat-value text-gradient"><?= $total_mahasiswa ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <span class="stat-title"><i class="bi bi-graph-up me-2 text-success"></i>Rata-Rata Nilai</span>
                    <h2 class="stat-value text-success"><?= number_format($rata_rata_nilai, 1) ?></h2>
                </div>
            </div>
            <div class="col-md-4">
                <div class="stat-card">
                    <span class="stat-title"><i class="bi bi-check-circle-fill me-2 text-warning"></i>Sistem Status</span>
                    <h2 class="stat-value text-warning" style="font-size: 1.8rem; margin-top: 10px;">OPTIMAL</h2>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Form Input Panel -->
            <div class="col-lg-4">
                <div class="glass-panel h-100">
                    <div class="glass-header">
                        <h5 class="m-0"><i class="bi <?= $edit_data ? 'bi-pencil-square' : 'bi-plus-circle' ?> me-2"></i><?= $edit_data ? 'Edit Nilai' : 'Input Nilai Baru' ?></h5>
                        <?php if($edit_data): ?>
                            <a href="index.php?page=dashboard" class="btn btn-sm btn-outline-light border-0"><i class="bi bi-x-lg"></i> Batal</a>
                        <?php endif; ?>
                    </div>
                    <div class="glass-body">
                        <form action="index.php?page=dashboard" method="POST">
                            <input type="hidden" name="edit_index" value="<?= $edit_data ? $edit_data['index'] : '' ?>">
                            
                            <div class="mb-3">
                                <label class="form-label">Nomor Induk Mahasiswa</label>
                                <input type="text" name="nim" class="form-control modern-input" placeholder="e.g. 2255201001" value="<?= $edit_data ? htmlspecialchars($edit_data['nim']) : '' ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Nama Lengkap</label>
                                <input type="text" name="nama" class="form-control modern-input" placeholder="Nama Mahasiswa" value="<?= $edit_data ? htmlspecialchars($edit_data['nama']) : '' ?>" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Mata Kuliah</label>
                                <select name="mata_kuliah" class="form-select modern-input" required>
                                    <option value="Pemrograman Web" <?= ($edit_data && $edit_data['mata_kuliah'] == 'Pemrograman Web') ? 'selected' : '' ?>>Pemrograman Web</option>
                                    <option value="Struktur Data" <?= ($edit_data && $edit_data['mata_kuliah'] == 'Struktur Data') ? 'selected' : '' ?>>Struktur Data</option>
                                    <option value="Basis Data" <?= ($edit_data && $edit_data['mata_kuliah'] == 'Basis Data') ? 'selected' : '' ?>>Basis Data</option>
                                </select>
                            </div>
                            
                            <div class="row g-2 mb-4">
                                <div class="col-4">
                                    <label class="form-label">Tugas (20%)</label>
                                    <input type="number" name="tugas" class="form-control modern-input" min="0" max="100" value="<?= $edit_data ? $edit_data['tugas'] : '' ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">UTS (30%)</label>
                                    <input type="number" name="uts" class="form-control modern-input" min="0" max="100" value="<?= $edit_data ? $edit_data['uts'] : '' ?>" required>
                                </div>
                                <div class="col-4">
                                    <label class="form-label">UAS (50%)</label>
                                    <input type="number" name="uas" class="form-control modern-input" min="0" max="100" value="<?= $edit_data ? $edit_data['uas'] : '' ?>" required>
                                </div>
                            </div>
                            <button type="submit" name="simpan_nilai" class="btn modern-btn w-100 py-2">
                                <i class="bi bi-save2"></i> <?= $edit_data ? 'Update Data' : 'Simpan Data' ?>
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Data Table Panel -->
            <div class="col-lg-8">
                <div class="glass-panel h-100 d-flex flex-column">
                    <div class="glass-header flex-wrap gap-2">
                        <h5 class="m-0"><i class="bi bi-database me-2"></i>Database Nilai</h5>
                        
                        <div class="d-flex gap-2">
                            <!-- Search Form -->
                            <form action="" method="GET" class="d-flex">
                                <input type="hidden" name="page" value="dashboard">
                                <div class="input-group input-group-sm">
                                    <input type="text" name="search" class="form-control modern-input" placeholder="Cari NIM/Nama..." value="<?= htmlspecialchars($search_query) ?>" style="padding-top: 4px; padding-bottom: 4px; border-top-right-radius: 0; border-bottom-right-radius: 0;">
                                    <button class="btn modern-btn" type="submit" style="border-top-left-radius: 0; border-bottom-left-radius: 0;"><i class="bi bi-search"></i></button>
                                </div>
                            </form>

                            <a href="index.php?action=export_csv" class="btn modern-btn modern-btn-success btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i> CSV</a>
                            <form action="index.php?page=dashboard" method="POST" onsubmit="return confirm('BAHAYA: Apakah Anda yakin ingin mereset SELURUH data?')">
                                <button type="submit" name="reset_system" class="btn modern-btn modern-btn-danger btn-sm"><i class="bi bi-trash"></i> Reset</button>
                            </form>
                        </div>
                    </div>

                    <div class="glass-body p-0 flex-grow-1">
                        <div class="table-responsive modern-table-wrapper" style="border: none; border-radius: 0;">
                            <table class="table modern-table text-center align-middle">
                                <thead>
                                    <tr>
                                        <th class="text-start">Mahasiswa</th>
                                        <th>Matkul</th>
                                        <th>Total</th>
                                        <th>Grade</th>
                                        <th>Status</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if(!empty($display_data)): ?>
                                        <?php foreach($display_data as $row): ?>
                                            <tr>
                                                <td class="text-start">
                                                    <div class="fw-bold text-white"><?= $row['nama'] ?></div>
                                                    <div class="small text-secondary"><?= $row['nim'] ?></div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary bg-opacity-25 text-light border border-secondary border-opacity-25 rounded-pill px-3 py-2 fw-normal">
                                                        <?= $row['mata_kuliah'] ?>
                                                    </span>
                                                </td>
                                                <td class="fw-bold fs-5 text-white"><?= number_format($row['akhir'], 0) ?></td>
                                                <td>
                                                    <?php 
                                                        $gradeColor = 'text-primary';
                                                        if($row['grade'] == 'A') $gradeColor = 'text-success';
                                                        if($row['grade'] == 'D' || $row['grade'] == 'E') $gradeColor = 'text-danger';
                                                        if($row['grade'] == 'C') $gradeColor = 'text-warning';
                                                    ?>
                                                    <span class="fw-bold fs-4 <?= $gradeColor ?>"><?= $row['grade'] ?></span>
                                                </td>
                                                <td>
                                                    <span class="modern-badge <?= $row['status'] == 'LULUS' ? 'badge-lulus' : 'badge-gagal' ?>">
                                                        <i class="bi <?= $row['status'] == 'LULUS' ? 'bi-check-circle' : 'bi-x-circle' ?> me-1"></i><?= $row['status'] ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <a href="index.php?page=dashboard&action=edit&index=<?= $row['original_index'] ?>" class="btn modern-btn modern-btn-icon" style="padding: 4px 8px;" title="Edit">
                                                            <i class="bi bi-pencil"></i>
                                                        </a>
                                                        <a href="index.php?action=hapus&index=<?= $row['original_index'] ?>" onclick="return confirm('Hapus data <?= htmlspecialchars($row['nama']) ?>?')" class="btn modern-btn modern-btn-danger modern-btn-icon" style="padding: 4px 8px;" title="Hapus">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr><td colspan="6" class="text-muted py-5 text-center"><i class="bi bi-inbox fs-1 d-block mb-2"></i>Tidak ada data nilai ditemukan.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($page == 'mahasiswa'): ?>
        <div class="glass-panel">
            <div class="glass-header">
                <h5 class="m-0"><i class="bi bi-people me-2"></i>Direktori Mahasiswa</h5>
            </div>
            <div class="glass-body p-0">
                <div class="table-responsive modern-table-wrapper" style="border: none; border-radius: 0;">
                    <table class="table modern-table text-center">
                        <thead><tr><th>NIM</th><th class="text-start">Nama Lengkap</th><th>Status Aktif</th></tr></thead>
                        <tbody>
                            <?php 
                            $unique_mhs = [];
                            foreach($_SESSION['data_mhs'] as $m) {
                                $unique_mhs[$m['nim']] = $m['nama'];
                            }
                            ?>
                            <?php if(!empty($unique_mhs)): ?>
                                <?php foreach($unique_mhs as $nim => $nama): ?>
                                    <tr>
                                        <td><span class="text-secondary"><?= $nim ?></span></td>
                                        <td class="text-start fw-bold text-white"><?= $nama ?></td>
                                        <td><span class="modern-badge badge-lulus"><i class="bi bi-record-circle-fill me-1 small"></i>Terdaftar</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="3" class="text-muted py-4">Belum ada mahasiswa yang terdaftar.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($page == 'matakuliah'): ?>
        <div class="glass-panel mb-4">
            <div class="glass-header">
                <h5 class="m-0"><i class="bi bi-book me-2"></i>Katalog Mata Kuliah</h5>
            </div>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="glass-panel h-100 mb-0">
                    <div class="glass-body text-center py-5">
                        <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-primary bg-opacity-10 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-code-slash fs-2 text-primary"></i>
                        </div>
                        <h4 class="fw-bold text-white mb-1">Pemrograman Web</h4>
                        <span class="modern-badge border-secondary text-secondary mt-2">Bobot: 3 SKS</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-panel h-100 mb-0">
                    <div class="glass-body text-center py-5">
                        <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-success bg-opacity-10 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-diagram-3 fs-2 text-success"></i>
                        </div>
                        <h4 class="fw-bold text-white mb-1">Struktur Data</h4>
                        <span class="modern-badge border-secondary text-secondary mt-2">Bobot: 4 SKS</span>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="glass-panel h-100 mb-0">
                    <div class="glass-body text-center py-5">
                        <div class="d-inline-flex justify-content-center align-items-center rounded-circle bg-warning bg-opacity-10 mb-3" style="width: 64px; height: 64px;">
                            <i class="bi bi-server fs-2 text-warning"></i>
                        </div>
                        <h4 class="fw-bold text-white mb-1">Basis Data</h4>
                        <span class="modern-badge border-secondary text-secondary mt-2">Bobot: 3 SKS</span>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>