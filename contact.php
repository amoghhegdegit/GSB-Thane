<?php
require_once 'config/config.php';

$page_title = 'Contact Us';

$success = '';
$error = '';

// Handle contact form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $name = sanitizeInput($_POST['name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $subject = sanitizeInput($_POST['subject']);
        $message = sanitizeInput($_POST['message']);

        // Validation
        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            $error = 'Please fill in all required fields.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($message) < 10) {
            $error = 'Message must be at least 10 characters long.';
        } else {
            try {
                // Store contact message in database (you can create a contacts table)
                // For now, we'll just show success message
                $success = 'Thank you for your message! We will get back to you soon.';
                
                // Clear form data on success
                $name = $email = $phone = $subject = $message = '';
                
                // In a real application, you would:
                // 1. Store the message in a database
                // 2. Send an email notification to admin
                // 3. Send a confirmation email to the user
                
            } catch(Exception $e) {
                $error = 'Failed to send message. Please try again later.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1><i class="fas fa-envelope me-2 text-primary-custom"></i>Contact Us</h1>
            <p class="text-muted">Get in touch with us for any questions or assistance</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Contact Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-paper-plane me-2"></i>Send us a Message</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="name" name="name" 
                                       value="<?php echo isset($name) ? htmlspecialchars($name) : ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo isset($email) ? htmlspecialchars($email) : ''; ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo isset($phone) ? htmlspecialchars($phone) : ''; ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="subject" class="form-label">Subject *</label>
                                <select class="form-select" id="subject" name="subject" required>
                                    <option value="">Select a subject</option>
                                    <option value="General Inquiry" <?php echo (isset($subject) && $subject == 'General Inquiry') ? 'selected' : ''; ?>>General Inquiry</option>
                                    <option value="Pooja Booking" <?php echo (isset($subject) && $subject == 'Pooja Booking') ? 'selected' : ''; ?>>Pooja Booking</option>
                                    <option value="Seva Booking" <?php echo (isset($subject) && $subject == 'Seva Booking') ? 'selected' : ''; ?>>Seva Booking</option>
                                    <option value="Membership" <?php echo (isset($subject) && $subject == 'Membership') ? 'selected' : ''; ?>>Membership</option>
                                    <option value="Technical Support" <?php echo (isset($subject) && $subject == 'Technical Support') ? 'selected' : ''; ?>>Technical Support</option>
                                    <option value="Feedback" <?php echo (isset($subject) && $subject == 'Feedback') ? 'selected' : ''; ?>>Feedback</option>
                                    <option value="Other" <?php echo (isset($subject) && $subject == 'Other') ? 'selected' : ''; ?>>Other</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="message" class="form-label">Message *</label>
                            <textarea class="form-control" id="message" name="message" rows="6" 
                                      placeholder="Please describe your inquiry in detail..." required><?php echo isset($message) ? htmlspecialchars($message) : ''; ?></textarea>
                            <div class="form-text">Minimum 10 characters required</div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Home
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Send Message
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Contact Information -->
        <div class="col-lg-4">
            <!-- Contact Details -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Contact Information</h6>
                </div>
                <div class="card-body">
                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-map-marker-alt text-primary me-3 mt-1"></i>
                            <div>
                                <strong>Address</strong><br>
                                <small class="text-muted">
                                    GSB Temple Complex<br>
                                    123 Temple Street<br>
                                    Mumbai, Maharashtra 400001
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-phone text-success me-3 mt-1"></i>
                            <div>
                                <strong>Phone</strong><br>
                                <small class="text-muted">
                                    <a href="tel:+919876543210" class="text-decoration-none">+91 98765 43210</a><br>
                                    <a href="tel:+912212345678" class="text-decoration-none">+91 22 1234 5678</a>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="contact-item mb-3">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-envelope text-info me-3 mt-1"></i>
                            <div>
                                <strong>Email</strong><br>
                                <small class="text-muted">
                                    <a href="mailto:info@gsbtemple.org" class="text-decoration-none">info@gsbtemple.org</a><br>
                                    <a href="mailto:bookings@gsbtemple.org" class="text-decoration-none">bookings@gsbtemple.org</a>
                                </small>
                            </div>
                        </div>
                    </div>

                    <div class="contact-item">
                        <div class="d-flex align-items-start">
                            <i class="fas fa-clock text-warning me-3 mt-1"></i>
                            <div>
                                <strong>Temple Hours</strong><br>
                                <small class="text-muted">
                                    Monday - Sunday<br>
                                    6:00 AM - 12:00 PM<br>
                                    4:00 PM - 9:00 PM
                                </small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Office Hours -->
            <div class="card mb-4">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-business-time me-2"></i>Office Hours</h6>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <strong>Monday - Friday:</strong><br>
                        <small class="text-muted">9:00 AM - 6:00 PM</small>
                    </div>
                    <div class="mb-2">
                        <strong>Saturday:</strong><br>
                        <small class="text-muted">9:00 AM - 4:00 PM</small>
                    </div>
                    <div class="mb-2">
                        <strong>Sunday:</strong><br>
                        <small class="text-muted">10:00 AM - 2:00 PM</small>
                    </div>
                    <hr>
                    <div class="text-center">
                        <small class="text-muted">
                            <i class="fas fa-info-circle me-1"></i>
                            For urgent matters, please call our emergency number
                        </small>
                    </div>
                </div>
            </div>

            <!-- Social Media -->
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-share-alt me-2"></i>Follow Us</h6>
                </div>
                <div class="card-body text-center">
                    <div class="d-flex justify-content-center gap-3">
                        <a href="#" class="btn btn-outline-primary btn-sm">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="btn btn-outline-info btn-sm">
                            <i class="fab fa-twitter"></i>
                        </a>
                        <a href="#" class="btn btn-outline-danger btn-sm">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="btn btn-outline-success btn-sm">
                            <i class="fab fa-whatsapp"></i>
                        </a>
                        <a href="#" class="btn btn-outline-dark btn-sm">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                    <div class="mt-3">
                        <small class="text-muted">Stay connected with our community</small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- FAQ Section -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-question-circle me-2"></i>Frequently Asked Questions</h5>
                </div>
                <div class="card-body">
                    <div class="accordion" id="faqAccordion">
                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq1">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse1" aria-expanded="false" aria-controls="collapse1">
                                    How do I book a pooja or seva?
                                </button>
                            </h2>
                            <div id="collapse1" class="accordion-collapse collapse" aria-labelledby="faq1" 
                                 data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    You can book pooja and seva services by visiting our <a href="bookings.php">booking page</a>. 
                                    Simply select your preferred service, date, and time, then complete the booking form. 
                                    You'll receive a confirmation email once your booking is confirmed.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq2">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse2" aria-expanded="false" aria-controls="collapse2">
                                    What are the benefits of membership?
                                </button>
                            </h2>
                            <div id="collapse2" class="accordion-collapse collapse" aria-labelledby="faq2" 
                                 data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Our membership program offers priority booking, discounted rates on services, 
                                    exclusive access to special events, and monthly newsletters. Visit our 
                                    <a href="membership.php">membership page</a> to learn more about different plans.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq3">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse3" aria-expanded="false" aria-controls="collapse3">
                                    Can I cancel or reschedule my booking?
                                </button>
                            </h2>
                            <div id="collapse3" class="accordion-collapse collapse" aria-labelledby="faq3" 
                                 data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    Yes, you can cancel or reschedule your booking up to 24 hours before the scheduled time. 
                                    Visit <a href="my-bookings.php">My Bookings</a> to manage your reservations or contact us directly.
                                </div>
                            </div>
                        </div>

                        <div class="accordion-item">
                            <h2 class="accordion-header" id="faq4">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" 
                                        data-bs-target="#collapse4" aria-expanded="false" aria-controls="collapse4">
                                    How do I participate in the community forum?
                                </button>
                            </h2>
                            <div id="collapse4" class="accordion-collapse collapse" aria-labelledby="faq4" 
                                 data-bs-parent="#faqAccordion">
                                <div class="accordion-body">
                                    To participate in our <a href="forum.php">community forum</a>, you need to create an account 
                                    and log in. Once logged in, you can create posts, comment on discussions, and vote on content. 
                                    Please follow our community guidelines for respectful participation.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.contact-item {
    padding: 10px 0;
}

.contact-item:not(:last-child) {
    border-bottom: 1px solid #eee;
}

.contact-item i {
    width: 20px;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Character counter for message
    const messageTextarea = document.getElementById('message');
    const messageCounter = document.createElement('div');
    messageCounter.className = 'form-text text-end';
    messageTextarea.parentNode.appendChild(messageCounter);

    function updateCounter() {
        const length = messageTextarea.value.length;
        messageCounter.textContent = `${length} characters`;
        
        if (length < 10) {
            messageCounter.className = 'form-text text-end text-danger';
        } else {
            messageCounter.className = 'form-text text-end text-muted';
        }
    }

    messageTextarea.addEventListener('input', updateCounter);
    updateCounter(); // Initial count

    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const message = messageTextarea.value.trim();
        
        if (message.length < 10) {
            e.preventDefault();
            alert('Message must be at least 10 characters long.');
            messageTextarea.focus();
            return;
        }
    });

    // Auto-fill user info if logged in
    <?php if (isLoggedIn()): ?>
        // If user is logged in, we could pre-fill their information
        // This would require fetching user data from the session
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>