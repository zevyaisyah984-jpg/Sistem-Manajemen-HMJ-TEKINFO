<?php
// Include database connection
if (!isset($conn)) {
    include '../../config/db_config.php';
}

// Include helper functions
require_once 'dokumentasi_helpers.php';

// Initialize variables
$errors = [];
$success = false;

// Fetch all activities for the dropdown
$kegiatan_list = [];
$res_kegiatan = $conn->query("SELECT id, nama_kegiatan, tanggal FROM kegiatan ORDER BY tanggal DESC");
while ($row = $res_kegiatan->fetch_assoc()) {
    $kegiatan_list[] = $row;
}

// Fetch all rundowns grouped by kegiatan_id for JS selection
$rundown_map = [];
$res_rundown = $conn->query("SELECT id, kegiatan_id, agenda, waktu_mulai FROM rundown_kegiatan ORDER BY waktu_mulai ASC");
while ($row = $res_rundown->fetch_assoc()) {
    $rundown_map[$row['kegiatan_id']][] = $row;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Get form data
    $formData = [
        'kegiatan_id' => $_POST['kegiatan_id'] ?? null,
        'rundown_id' => !empty($_POST['rundown_id']) ? $_POST['rundown_id'] : null,
        'judul' => trim($_POST['judul'] ?? ''),
        'deskripsi' => trim($_POST['deskripsi'] ?? ''),
        'tanggal' => $_POST['tanggal'] ?? '',
        'drive_link' => trim($_POST['drive_link'] ?? '')
    ];
    
    // Validate data
    $validation = validateDokumentasiData($formData);
    
    if ($validation['valid']) {
        $fotoFilename = null;
        
        // Handle file upload if provided
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
            $uploadResult = uploadFotoDokumentasi($_FILES['foto']);
            
            if ($uploadResult['success']) {
                $fotoFilename = $uploadResult['filename'];
            } else {
                $errors['foto'] = $uploadResult['error'];
            }
        }
        
        // Insert to database if no upload errors
        if (empty($errors)) {
            $stmt = $conn->prepare("INSERT INTO dokumentasi (kegiatan_id, rundown_id, judul, deskripsi, tanggal, foto, drive_link) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param('iisssss', $formData['kegiatan_id'], $formData['rundown_id'], $formData['judul'], $formData['deskripsi'], $formData['tanggal'], $fotoFilename, $formData['drive_link']);
            
            if ($stmt->execute()) {
                $stmt->close();
                // Redirect to list page
                header('Location: dokumentasiKegiatan.php?success=tambah');
                exit;
            } else {
                $errors['database'] = 'Gagal menyimpan data: ' . $conn->error;
                $stmt->close();
            }
        }
    } else {
        $errors = array_merge($errors, $validation['errors']);
    }
}
?>
<?php include '../../layout/header.php'; ?>
<script src="https://cdn.tailwindcss.com"></script>

<div class="container mx-auto px-4 py-8">
    <!-- Back Button -->
    <div class="mb-6">
        <a href="dokumentasiKegiatan.php" class="inline-flex items-center gap-2 text-gray-400 hover:text-orange-500 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span class="font-medium">Kembali ke Daftar Dokumentasi</span>
        </a>
    </div>

    <div class="max-w-3xl mx-auto">
        <div class="bg-gray-800/50 backdrop-blur-xl border border-gray-700 shadow-2xl rounded-3xl p-8">
            <!-- Header -->
            <div class="text-center mb-8">
                <h1 class="text-3xl font-extrabold text-orange-500 tracking-tight">Tambah Dokumentasi</h1>
                <p class="text-gray-400 mt-2">Arsip baru untuk kegiatan organisasi</p>
            </div>

            <!-- Error Messages -->
            <?php if (!empty($errors)): ?>
                <div class="mb-6 bg-red-500/10 border border-red-500 rounded-xl p-4">
                    <div class="flex items-start gap-3">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-red-500 flex-shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div class="flex-1">
                            <h3 class="text-red-500 font-bold mb-2">Terjadi Kesalahan:</h3>
                            <ul class="text-red-400 text-sm space-y-1">
                                <?php foreach ($errors as $error): ?>
                                    <li>• <?= htmlspecialchars($error) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form method="POST" enctype="multipart/form-data" class="space-y-6">
                <!-- Hubungkan dengan Kegiatan (FR-11) -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                            Hubungkan ke Kegiatan <span class="text-red-500">*</span>
                        </label>
                        <select name="kegiatan_id" id="kegiatan_id" required onchange="updateRundownOptions()"
                                class="w-full bg-gray-900/50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500 transition-all">
                            <option value="">-- Pilih Kegiatan --</option>
                            <?php foreach ($kegiatan_list as $k): ?>
                                <option value="<?= $k['id'] ?>" <?= (isset($_POST['kegiatan_id']) && $_POST['kegiatan_id'] == $k['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($k['nama_kegiatan']) ?> (<?= date('d/m/Y', strtotime($k['tanggal'])) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="text-[10px] text-gray-500 mt-1">Pilih kegiatan yang ingin didokumentasikan.</p>
                    </div>

                    <div>
                        <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                            Hubungkan ke Rundown (FR-11)
                        </label>
                        <select name="rundown_id" id="rundown_id"
                                class="w-full bg-gray-900/50 border border-gray-700 rounded-xl px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500 transition-all">
                            <option value="">-- Pilih Rundown Item (Opsional) --</option>
                        </select>
                        <p class="text-[10px] text-gray-500 mt-1">Gunakan untuk mengelompokkan per sesi acara (FR-11).</p>
                    </div>
                </div>

                <!-- Judul -->
                <div>
                    <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                        Judul Dokumentasi <span class="text-red-500">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="judul" 
                        id="judul"
                        value="<?= htmlspecialchars($_POST['judul'] ?? '') ?>"
                        required 
                        placeholder="Contoh: Dokumentasi Sesi 1..."
                        class="w-full bg-gray-900/50 border <?= isset($errors['judul']) ? 'border-red-500' : 'border-gray-700' ?> rounded-xl px-4 py-3 text-white placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500 transition-all">
                    <p class="text-[10px] text-gray-500 mt-1 italic">Judul singkat untuk arsip foto/video.</p>
                </div>

                <!-- Deskripsi -->
                <div>
                    <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                        Deskripsi Kegiatan <span class="text-red-500">*</span>
                    </label>
                    <textarea 
                        name="deskripsi" 
                        required 
                        rows="5" 
                        placeholder="Jelaskan detail kegiatan di sini..."
                        class="w-full bg-gray-900/50 border <?= isset($errors['deskripsi']) ? 'border-red-500' : 'border-gray-700' ?> rounded-xl px-4 py-3 text-white placeholder-gray-600 focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500 transition-all resize-none"><?= htmlspecialchars($_POST['deskripsi'] ?? '') ?></textarea>
                    <p class="text-[10px] text-gray-500 mt-1 italic">Jelaskan suasana atau momen penting dalam dokumentasi ini.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Tanggal -->
                    <div>
                        <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                            Tanggal Kegiatan <span class="text-red-500">*</span>
                        </label>
                        <input 
                            type="date" 
                            name="tanggal" 
                            value="<?= htmlspecialchars($_POST['tanggal'] ?? '') ?>"
                            required
                            max="<?= date('Y-m-d') ?>"
                            class="w-full bg-gray-900/50 border <?= isset($errors['tanggal']) ? 'border-red-500' : 'border-gray-700' ?> rounded-xl px-4 py-3 text-white focus:outline-none focus:ring-2 focus:ring-orange-500/50 focus:border-orange-500 transition-all">
                    </div>

                    <!-- Foto -->
                    <div>
                        <label class="block text-sm font-bold text-gray-400 mb-2 ml-1 uppercase tracking-wider text-xs">
                            Foto Kegiatan (Opsional)
                        </label>
                        <div class="relative">
                            <input type="file" name="foto" id="foto" accept="image/*" class="hidden">
                            <label for="foto" class="flex items-center justify-center w-full bg-gray-900/50 border <?= isset($errors['foto']) ? 'border-red-500' : 'border-gray-700' ?> border-dashed rounded-xl px-4 py-3 text-gray-400 cursor-pointer hover:border-orange-500 hover:text-orange-500 transition-all">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span id="file-label">Pilih Foto</span>
                            </label>
                        </div>
                        <p class="text-xs text-gray-500 mt-2">Format: JPG, PNG, GIF, WEBP. Maksimal 5MB</p>
                    </div>
                </div>

                <!-- Buttons -->
                <div class="flex items-center gap-4 pt-4 border-t border-gray-700">
                    <a href="dokumentasiKegiatan.php"
                       class="flex-1 text-center px-6 py-3 rounded-xl border border-gray-700 text-gray-400 font-bold hover:bg-gray-700 hover:text-white transition-all">
                        Batal
                    </a>

                    <button type="submit"
                            class="flex-[2] bg-orange-600 text-white font-bold py-3 rounded-xl hover:bg-orange-500 transition-all shadow-lg hover:shadow-orange-500/20 transform hover:-translate-y-0.5">
                        <span class="flex items-center justify-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Simpan Dokumentasi
                        </span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

    // Rundown dependent dropdown logic
    const rundownMap = <?= json_encode($rundown_map) ?>;
    
    function updateRundownOptions() {
        const kegiatanId = document.getElementById('kegiatan_id').value;
        const rundownSelect = document.getElementById('rundown_id');
        const judulInput = document.getElementById('judul');
        
        // Reset rundown options
        rundownSelect.innerHTML = '<option value="">-- Pilih Rundown Item (Opsional) --</option>';
        
        if (kegiatanId && rundownMap[kegiatanId]) {
            rundownMap[kegiatanId].forEach(item => {
                const option = document.createElement('option');
                option.value = item.id;
                option.textContent = `${item.waktu_mulai.substring(0,5)} - ${item.agenda}`;
                rundownSelect.appendChild(option);
            });
        }

        // Auto-fill judul if empty
        if (!judulInput.value) {
            const selectedText = document.getElementById('kegiatan_id').options[document.getElementById('kegiatan_id').selectedIndex].text;
            judulInput.value = "Dokumentasi " + selectedText.split('(')[0].trim();
        }
    }

    // Initialize if editing/postback
    if (document.getElementById('kegiatan_id').value) {
        updateRundownOptions();
    }
</script>

<?php include '../../layout/footer.php'; ?>
