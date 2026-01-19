<?php
/**
 * API ini digunakan untuk mengambil data pendaftar terbaru (5 orang terakhir)
 * untuk ditampilkan di dashboard admin.
 */

// Menyertakan file konfigurasi database agar dapat terhubung dengan database
require_once __DIR__ . '/../../config/db_config.php';

// Menyetel header response agar browser mengenali output sebagai format JSON
header('Content-Type: application/json');

try {
    /**
     * Mengambil data pendaftar terbaru dari tabel pendaftaran_kegiatan.
     * Query ini menggabungkan (JOIN) tabel pendaftaran_kegiatan dengan tabel kegiatan
     * dan tabel users untuk mendapatkan nama kegiatan dan foto profil pengguna.
     */
    $stmt = $conn->prepare("
        SELECT p.id, p.kegiatan_id, p.nama_lengkap as nama, p.created_at, p.status, 
               k.nama_kegiatan, u.foto
        FROM pendaftaran_kegiatan p 
        JOIN kegiatan k ON p.kegiatan_id = k.id 
        LEFT JOIN users u ON p.user_id = u.id
        WHERE k.deleted_at IS NULL
        ORDER BY p.created_at DESC LIMIT 5
    ");
    
    // Mengeksekusi query yang telah disiapkan
    if ($stmt->execute()) {
        $result = $stmt->get_result(); // Mengambil hasil eksekusi query
        $registrants = []; // Array untuk menampung data pendaftar
        
        // Melakukan perulangan untuk setiap baris data yang ditemukan
        while ($row = $result->fetch_assoc()) {
            // Memformat tanggal pendaftaran menjadi format 'hari/bulan' (contoh: 18/01)
            $row['formatted_date'] = date('d/m', strtotime($row['created_at']));
            
            // Mendapatkan inisial huruf pertama dari nama lengkap pendaftar (huruf kapital)
            $row['initial'] = strtoupper(substr($row['nama'], 0, 1));
            
            // Mengecek apakah file foto tersedia di folder uploads/avatars/
            // Jika ada, set path fotonya; jika tidak ada, set menjadi null
            $row['foto_path'] = (!empty($row['foto']) && file_exists(__DIR__ . '/../../assets/uploads/avatars/' . $row['foto'])) 
                                ? 'assets/uploads/avatars/' . $row['foto'] 
                                : null;
            
            // Menambahkan baris data yang sudah diproses ke dalam array registrants
            $registrants[] = $row;
        }
        
        // Mengirimkan respon sukses dengan data pendaftar dalam format JSON
        echo json_encode(['success' => true, 'data' => $registrants]);
    } else {
        // Melempar exception jika eksekusi query gagal
        throw new Exception("Query failed");
    }
} catch (Exception $e) {
    // Menangkap error, menyetel kode status HTTP ke 500 (Server Error)
    // dan mengirimkan pesan error dalam format JSON
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
