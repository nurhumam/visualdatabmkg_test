<?php
// Mencegah error reporting yang tidak perlu di production
error_reporting(0);

// Set header ke JSON agar browser tahu ini adalah data, bukan halaman web
header('Content-Type: application/json');

// --- KONFIGURASI DATABASE ---
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'visualdatabmkg_test';
$db_table = 'ch_kecamatan'; // NAMA TABEL SUDAH DIPERBAIKI

// --- KONEKSI KE DATABASE ---
$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    echo json_encode(['error' => 'Koneksi database gagal: ' . $conn->connect_error]);
    exit();
}

// --- AMBIL DATA DARI REQUEST ---

$kecamatan = isset($_GET['kecamatan']) ? $_GET['kecamatan'] : '';
$tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : 2020;

if (empty($kecamatan)) {
    echo json_encode(['error' => 'Kecamatan tidak boleh kosong.']);
    exit();
}
if (empty($tahun) || $tahun < 2000 || $tahun > 2100) {
    echo json_encode(['error' => 'Tahun tidak valid.']);
    exit();
}

// --- QUERY KE DATABASE (MENGGUNAKAN PREPARED STATEMENT AGAR AMAN) ---

// Case-insensitive search for kecamatan
$sql = "SELECT * FROM {$db_table} WHERE LOWER(KECAMATAN) = LOWER(?) LIMIT 1";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $kecamatan);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();

if (!$row) {
    echo json_encode(['error' => 'Wilayah tidak ditemukan. Pastikan penulisan nama kecamatan benar.']);
    $stmt->close();
    $conn->close();
    exit();
}

// --- PROSES DATA UNTUK GRAFIK ---
$labels = [];
$data_values = [];

if ($row) {
    // Pengaturan awal untuk generate label tanggal
    $tahun_mulai = 2020;
    $bulan_mulai = 1;

    foreach ($row as $column_name => $value) {
        // Ambil hanya kolom COL yang sesuai tahun
        if (strpos($column_name, 'COL') === 0) {
            // Hitung tahun dan bulan dari urutan kolom COL
            $bulan_str = str_pad($bulan_mulai, 2, '0', STR_PAD_LEFT);
            if ($tahun_mulai == $tahun) {
                $labels[] = "{$tahun_mulai}.{$bulan_str}";
                $data_values[] = is_numeric($value) ? (float)$value : 0;
            }
            $bulan_mulai++;
            if ($bulan_mulai > 12) {
                $bulan_mulai = 1;
                $tahun_mulai++;
            }
        }
    }
}

// --- KEMBALIKAN HASIL SEBAGAI JSON ---

$response = [
    'kecamatan' => $kecamatan,
    'tahun' => $tahun,
    'labels' => $labels,
    'data' => $data_values
];

echo json_encode($response);

// Tutup koneksi
$stmt->close();
$conn->close();
?>