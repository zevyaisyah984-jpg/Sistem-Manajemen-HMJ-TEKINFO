
<!-- FOOTER COMPONENT -->
<!-- Styles from Landing Page -->
<style>
    .social-btn {
        width: 40px; 
        height: 40px; 
        border-radius: 50%; 
        background: rgba(255,255,255,0.05); 
        color: white; 
        display: flex; 
        align-items: center; 
        justify-content: center; 
        transition: all 0.3s ease;
        text-decoration: none;
    }
    .social-btn:hover {
        background: #F97316;
        color: white;
        transform: translateY(-3px);
    }
    .footer-link {
        color: #9CA3AF;
        text-decoration: none;
        transition: color 0.2s ease;
    }
    .footer-link:hover {
        color: #F97316;
    }
</style>

<footer class="py-5" style="background: #111827; color: #9CA3AF;">
    <div class="container pt-4">
        <div class="row g-4 mb-5">
            <!-- Brand & Social -->
            <div class="col-lg-4 mb-3" data-aos="fade-right">
                <div class="d-flex align-items-center gap-3 mb-4">
                    <div class="bg-white p-2 rounded-3 d-flex align-items-center justify-content-center" style="width: 48px; height: 48px;">
                        <img src="<?= BASE_URL ?>assets/images/hmjnobg.png" alt="Logo" class="img-fluid">
                    </div>
                    <div>
                        <h5 class="fw-bold text-white mb-0">HMJ Tekinfo</h5>
                        <small style="color: #6B7280;">Politeknik Negeri Padang</small>
                    </div>
                </div>
                <p class="mb-4" style="line-height: 1.6; max-width: 90%;">
                    Wadah aspirasi dan pengembangan potensi mahasiswa Teknologi Informasi yang inovatif, kontributif, dan berkarakter.
                </p>
            </div>

            <!-- Navigation -->
            <div class="col-6 col-md-4 col-lg-2 offset-lg-1" data-aos="fade-up" data-aos-delay="100">
                <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">Menu</h6>
                <ul class="list-unstyled d-flex flex-column gap-2">
                    <li><a href="<?= BASE_URL ?>pages/landing.php" class="footer-link">Home</a></li>
                    <li><a href="<?= BASE_URL ?>pages/kegiatan/upcoming.php" class="footer-link">Event Akan Datang</a></li>
                    <li><a href="<?= BASE_URL ?>pages/kegiatan/events.php" class="footer-link">Event Selesai</a></li>
                    <li><a href="<?= BASE_URL ?>pages/gallery.php" class="footer-link">Galeri</a></li>
                </ul>
            </div>

            <!-- Contact -->
            <div class="col-6 col-md-4 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">Kontak</h6>
                <ul class="list-unstyled d-flex flex-column gap-3">
                    <li>
                        <a href="mailto:hmjtekinfopnp23@gmail.com" class="d-flex gap-3 footer-link" style="text-decoration: none;">
                            <i class="bi bi-envelope fs-5" style="color: #F97316;"></i>
                            <span style="font-size: 0.95rem;">hmjtekinfopnp23@gmail.com</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://www.instagram.com/hmjtekinfopnp" target="_blank" class="d-flex gap-3 footer-link" style="text-decoration: none;">
                            <i class="bi bi-instagram fs-5" style="color: #F97316;"></i>
                            <span style="font-size: 0.95rem;">@hmjtekinfopnp</span>
                        </a>
                    </li>
                    <li>
                        <a href="https://maps.google.com/?q=Politeknik+Negeri+Padang" target="_blank" class="d-flex gap-3 footer-link" style="text-decoration: none;">
                            <i class="bi bi-geo-alt fs-5" style="color: #F97316;"></i>
                            <span style="font-size: 0.95rem;">Kampus Politeknik Negeri Padang, Limau Manis, Padang</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- CTA -->
            <div class="col-md-4 col-lg-2" data-aos="fade-up" data-aos-delay="300">
                <h6 class="fw-bold mb-4 text-white text-uppercase" style="letter-spacing: 1px;">Akademik</h6>
                <div class="p-3 rounded-3" style="border: 1px solid rgba(255,255,255,0.1); background: rgba(255,255,255,0.02);">
                    <p class="small mb-3 text-white-50">Akses cepat ke portal akademik</p>
                    <a href="<?= BASE_URL ?>admin/" class="btn btn-sm w-100 fw-bold d-flex align-items-center justify-content-center gap-2" 
                       style="background: #F97316; color: white; border: none; padding-top: 8px; padding-bottom: 8px;">
                        <i class="bi bi-shield-lock"></i> Admin Panel
                    </a>
                </div>
            </div>
        </div>

        <hr class="my-4" style="border-color: rgba(255,255,255,0.1);">
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3">
            <p class="small mb-0 text-center text-md-start">
                &copy; <?= date('Y') ?> HMJ Teknologi Informasi. All rights reserved.
            </p>
        </div>
    </div>
</footer>
