<?php
/**
 * ============================================================================
 * CORE DATABASE HELPER
 * ============================================================================
 * 
 * File ini berisi fungsi-fungsi pembantu (helper) untuk berinteraksi dengan
 * database MySQL. Fungsi-fungsi ini membungkus (wrap) operasi database standar
 * agar lebih mudah digunakan dan memiliki penanganan error yang konsisten.
 * 
 * Digunakan oleh: Semua file yang membutuhkan akses database
 */

// Memuat konfigurasi database (variabel $conn didefinisikan di sini)
require_once __DIR__ . '/../config/db_config.php';

/**
 * FUNGSI: dbQuery()
 * ------------------
 * Menjalankan query SQL langsung dan mengembalikan hasilnya.
 * Jika query gagal, akan menampilkan pesan error dan menghentikan script.
 * 
 * @param string $sql           - Query SQL yang akan dijalankan (contoh: "SELECT * FROM users")
 * @param string $errorMessage  - Pesan error yang ditampilkan jika query gagal
 * @return mysqli_result        - Hasil query dalam bentuk object mysqli_result
 * 
 * Contoh penggunaan:
 *   $result = dbQuery("SELECT * FROM kegiatan");
 *   while ($row = $result->fetch_assoc()) { ... }
 */
function dbQuery(string $sql, string $errorMessage = 'Database query error') {
    global $conn; // Menggunakan variabel koneksi global dari db_config.php
    
    $result = $conn->query($sql);
    
    // Jika query gagal (return false)
    if ($result === false) {
        error_log($errorMessage . ': ' . $conn->error); // Catat error ke log server
        die('<p style="color:red;">' . htmlspecialchars($errorMessage) . '</p>'); // Tampilkan error dan hentikan
    }
    
    return $result;
}

/**
 * FUNGSI: dbPrepare()
 * --------------------
 * Menyiapkan prepared statement untuk query yang lebih aman.
 * Prepared statement mencegah SQL Injection karena data user dipisahkan dari query.
 * 
 * @param string $sql - Query SQL dengan placeholder (?) untuk parameter
 * @return mysqli_stmt - Object prepared statement
 * 
 * Contoh penggunaan:
 *   $stmt = dbPrepare("SELECT * FROM users WHERE id = ?");
 *   $stmt->bind_param('i', $userId);  // 'i' = integer, 's' = string
 *   $stmt->execute();
 */
function dbPrepare(string $sql) {
    global $conn;
    
    $stmt = $conn->prepare($sql);
    
    // Jika prepare gagal
    if ($stmt === false) {
        error_log('Prepare failed: ' . $conn->error);
        die('<p style="color:red;">Database prepare error.</p>');
    }
    
    return $stmt;
}
?>
