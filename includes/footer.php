</main>

    <!-- Footer -->
    <footer class="bg-dark text-light py-4 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5><i class="fas fa-om me-2"></i><?php echo SITE_NAME; ?></h5>
                    <p class="text-muted">A spiritual community platform for devotees to connect, share, and participate in religious activities.</p>
                </div>
                <div class="col-md-4">
                    <h6>Quick Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="<?php echo SITE_URL; ?>/forum.php" class="text-light text-decoration-none">Community Forum</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/bookings.php" class="text-light text-decoration-none">Book Services</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/membership.php" class="text-light text-decoration-none">Membership</a></li>
                        <li><a href="<?php echo SITE_URL; ?>/contact.php" class="text-light text-decoration-none">Contact Us</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6>Contact Info</h6>
                    <p class="text-muted mb-1"><i class="fas fa-map-marker-alt me-2"></i>Temple Address, City</p>
                    <p class="text-muted mb-1"><i class="fas fa-phone me-2"></i>+91 12345 67890</p>
                    <p class="text-muted mb-1"><i class="fas fa-envelope me-2"></i>info@gsbtemple.org</p>
                    <div class="mt-3">
                        <a href="#" class="text-light me-3"><i class="fab fa-facebook-f"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="text-light me-3"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="text-light"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
            </div>
            <hr class="my-4">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <p class="text-muted mb-0">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</p>
                </div>
                <div class="col-md-6 text-md-end">
                    <a href="#" class="text-light text-decoration-none me-3">Privacy Policy</a>
                    <a href="#" class="text-light text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Custom JS -->
    <script src="<?php echo SITE_URL; ?>/assets/js/script.js"></script>
</body>
</html>