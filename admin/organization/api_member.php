<?php
/**
 * ============================================================================
 * API: KELOLA ANGGOTA ORGANISASI
 * ============================================================================
 * 
 * Endpoint API untuk mengelola anggota departemen (AJAX).
 * Menerima request POST dengan action:
 * - add_member: Tambah anggota baru
 * - edit_member: Edit data anggota
 * - delete_member: Hapus anggota
 * 
 * Response: JSON dengan status dan message
 * AKSES: Hanya admin
 */

// Memuat konfigurasi database dan sistem autentikasi
require_once __DIR__ . '/../../config/db_config.php';
require_once __DIR__ . '/../../config/auth.php';

// Wajib role admin
requireRole('admin');

// Set header JSON
header('Content-Type: application/json');

$response = ['status' => 'error', 'message' => 'Invalid request'];

// ===========================================
// PROSES REQUEST (METHOD POST)
// ===========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    
    // ===========================================
    // TAMBAH ANGGOTA BARU
    // ===========================================
    if ($_POST['action'] === 'add_member') {
        $dept_id = intval($_POST['department_id']);
        $name = trim($_POST['name']);
        $role = trim($_POST['role']);
        $prodi = trim($_POST['prodi'] ?? '');
        
        // Handle Photo Upload
        $photo = '';
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_name = uniqid() . '.' . $ext;
                $dest = __DIR__ . '/../../assets/uploads/org/' . $new_name;
                if (!is_dir(__DIR__ . '/../../assets/uploads/org')) mkdir(__DIR__ . '/../../assets/uploads/org', 0777, true);
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $photo = $new_name;
                }
            }
        }
        
        $stmt = $conn->prepare("INSERT INTO department_members (department_id, name, role, prodi, photo) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("issss", $dept_id, $name, $role, $prodi, $photo);
        if ($stmt->execute()) {
            $newId = $conn->insert_id;
            $response = [
                'status' => 'success', 
                'message' => 'Anggota berhasil ditambahkan.',
                'member_id' => $newId,
                'department_id' => $dept_id
            ];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal menambah anggota.'];
        }
    }
    
    // Edit Member
    if ($_POST['action'] === 'edit_member') {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $role = trim($_POST['role']);
        $prodi = trim($_POST['prodi'] ?? '');
        
        $sql = "UPDATE department_members SET name=?, role=?, prodi=? WHERE id=?";
        $params = [$name, $role, $prodi, $id];
        $types = "sssi";

        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === 0) {
            $allowed = ['jpg', 'jpeg', 'png', 'webp'];
            $filename = $_FILES['photo']['name'];
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            
            if (in_array($ext, $allowed)) {
                $new_name = uniqid() . '.' . $ext;
                $dest = __DIR__ . '/../../assets/uploads/org/' . $new_name;
                
                if (!is_dir(__DIR__ . '/../../assets/uploads/org')) mkdir(__DIR__ . '/../../assets/uploads/org', 0777, true);
                
                if (move_uploaded_file($_FILES['photo']['tmp_name'], $dest)) {
                    $sql = "UPDATE department_members SET name=?, role=?, prodi=?, photo=? WHERE id=?";
                    $params = [$name, $role, $prodi, $new_name, $id];
                    $types = "ssssi";
                }
            }
        }
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        if ($stmt->execute()) {
            // Fetch department_id for the member
            $memberQuery = $conn->query("SELECT department_id FROM department_members WHERE id = $id");
            $memberData = $memberQuery->fetch_assoc();
            $response = [
                'status' => 'success', 
                'message' => 'Data anggota diperbarui.',
                'member_id' => $id,
                'department_id' => $memberData['department_id'] ?? 0
            ];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal update anggota.'];
        }
    }

    // Delete Member
    if ($_POST['action'] === 'delete_member') {
        $id = intval($_POST['id']);
        
        // Get department_id before delete
        $memberQuery = $conn->query("SELECT department_id FROM department_members WHERE id = $id");
        $memberData = $memberQuery->fetch_assoc();
        $deptId = $memberData['department_id'] ?? 0;
        
        $stmt = $conn->prepare("DELETE FROM department_members WHERE id = ?");
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $response = [
                'status' => 'success', 
                'message' => 'Anggota berhasil dihapus.',
                'department_id' => $deptId
            ];
        } else {
            $response = ['status' => 'error', 'message' => 'Gagal menghapus anggota.'];
        }
    }
}

echo json_encode($response);
