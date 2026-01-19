<!-- 
============================================================================
LAYOUT FOOTER
============================================================================

File ini adalah bagian bawah (footer) dari halaman website.
Berisi: Informasi copyright, logo HMJ, dan memuat script JavaScript.

Digunakan oleh: Halaman-halaman yang menggunakan layout/header.php
Cara pakai: include 'layout/footer.php'; di akhir file PHP

STRUKTUR:
- Menutup tag <main> yang dibuka di header.php
- Menampilkan footer dengan informasi organisasi
- Memuat Bootstrap JS untuk komponen interaktif
- Memuat custom JS jika ada
============================================================================
-->

</main>

<!-- FOOTER: Bagian paling bawah halaman -->
<footer class="bg-black border-top border-secondary py-4 mt-auto">
    <div class="container text-center">
        <p class="mb-2 text-warning fw-bold">HMJ Teknologi Informasi</p>
        <!-- Menampilkan tahun saat ini secara dinamis menggunakan PHP date() -->
        <p class="mb-0 text-secondary small">&copy; <?= date('Y') ?> - Sistem Informasi Pengelolaan Anggota & Kegiatan</p>
        <p class="mb-0 text-secondary small">Loyalitas Tanpa Batas</p>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle: Library untuk komponen interaktif (dropdown, modal, dll) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<!-- Custom JS: Script JavaScript khusus untuk website ini -->
<script src="/webpbl/assets/js/custom.js"></script>
</body>
</html>
