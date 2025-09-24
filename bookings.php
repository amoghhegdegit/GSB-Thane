<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Book Pooja & Seva';

// Function to generate ticket with QR code
function generateTicket($bookingId, $user, $service, $booking) {
    try {
        $db = new Database();
        
        // Load existing tickets
        $tickets = $db->select('tickets');
        
        // Generate unique ticket ID
        $ticketId = 'TKT' . str_pad($bookingId, 6, '0', STR_PAD_LEFT) . strtoupper(substr(md5(uniqid()), 0, 4));
        
        // Generate QR code data
        $qrData = json_encode([
            'ticket_id' => $ticketId,
            'booking_id' => $bookingId,
            'user_id' => $user['id'],
            'service_id' => $service['id'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'generated_at' => date('Y-m-d H:i:s')
        ]);
        
        // Create ticket record
        $newTicket = [
            'id' => count($tickets) > 0 ? max(array_column($tickets, 'id')) + 1 : 1,
            'ticket_id' => $ticketId,
            'booking_id' => $bookingId,
            'user_id' => $user['id'],
            'user_name' => $user['name'],
            'user_email' => $user['email'],
            'service_name' => $service['name'],
            'service_type' => $service['type'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'special_requests' => $booking['special_requests'],
            'amount' => $service['price'],
            'qr_data' => base64_encode($qrData),
            'status' => 'active',
            'checked_in' => false,
            'checked_in_at' => null,
            'checked_in_by' => null,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $tickets[] = $newTicket;
        
        if ($db->save('tickets', $tickets)) {
            return $ticketId;
        }
        
        return false;
    } catch(Exception $e) {
        return false;
    }
}

// Check if user has permission to book services
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'book_services')) {
    header('Location: login.php?error=access_denied');
    exit;
}

$error = '';
$success = '';

// Get services
try {
    $db = new Database();
    $allServices = $db->select('services');
    
    // Filter active services
    $services = array_filter($allServices, function($service) {
        return isset($service['is_active']) && $service['is_active'] == 1;
    });
    
    // Sort services by type and name
    usort($services, function($a, $b) {
        if ($a['type'] === $b['type']) {
            return strcmp($a['name'], $b['name']);
        }
        return strcmp($a['type'], $b['type']);
    });
    
    // Group services by type
    $pooja_services = array_filter($services, function($service) {
        return $service['type'] === 'pooja';
    });
    
    $seva_services = array_filter($services, function($service) {
        return $service['type'] === 'seva';
    });
} catch(Exception $e) {
    $services = [];
    $pooja_services = [];
    $seva_services = [];
}

// Handle booking submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $service_id = (int)$_POST['service_id'];
        $booking_date = sanitizeInput($_POST['booking_date']);
        $booking_time = sanitizeInput($_POST['booking_time']);
        $special_requests = sanitizeInput($_POST['special_requests']);

        // Validation
        if (empty($service_id) || empty($booking_date) || empty($booking_time)) {
            $error = 'Please fill in all required fields.';
        } elseif (strtotime($booking_date) < strtotime(date('Y-m-d'))) {
            $error = 'Booking date cannot be in the past.';
        } else {
            try {
                // Get service details
                $service = null;
                foreach ($services as $s) {
                    if ($s['id'] == $service_id && (!isset($s['is_active']) || $s['is_active'] == 1)) {
                        $service = $s;
                        break;
                    }
                }

                if (!$service) {
                    $error = 'Invalid service selected.';
                } else {
                    // Check if slot is available
                    $bookings = $db->select('bookings');
                    $existing_bookings = 0;
                    
                    foreach ($bookings as $booking) {
                        if ($booking['service_id'] == $service_id && 
                            $booking['booking_date'] == $booking_date && 
                            $booking['booking_time'] == $booking_time &&
                            in_array($booking['status'], ['pending', 'confirmed'])) {
                            $existing_bookings++;
                        }
                    }

                    if ($existing_bookings > 0) {
                        $error = 'This time slot is already booked. Please choose another time.';
                    } else {
                        // Create booking
                        $newId = count($bookings) > 0 ? max(array_column($bookings, 'id')) + 1 : 1;
                        
                        $newBooking = [
                            'id' => $newId,
                            'user_id' => $_SESSION['user_id'],
                            'service_id' => $service_id,
                            'booking_date' => $booking_date,
                            'booking_time' => $booking_time,
                            'special_requests' => $special_requests,
                            'total_amount' => $service['price'],
                            'status' => 'pending',
                            'created_at' => date('Y-m-d H:i:s'),
                            'updated_at' => date('Y-m-d H:i:s')
                        ];
                        
                        $bookings[] = $newBooking;
                        
                        if ($db->save('bookings', $bookings)) {
                            // Generate ticket with QR code
                            $ticketId = generateTicket($newId, $currentUser, $service, $newBooking);
                            if ($ticketId) {
                                $success = "Booking created successfully! Booking ID: #$newId<br>
                                          <a href='view-ticket.php?id=$ticketId' class='btn btn-primary btn-sm mt-2'>
                                              <i class='fas fa-ticket-alt me-1'></i>View Ticket
                                          </a>";
                            } else {
                                $success = "Booking created successfully! Booking ID: #$newId";
                            }
                        } else {
                            $error = 'Failed to create booking. Please try again.';
                        }
                    }
                }
            } catch(Exception $e) {
                $error = 'Database error. Please try again later.';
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
            <h1><i class="fas fa-calendar-alt me-2 text-primary-custom"></i>Book Pooja & Seva Services</h1>
            <p class="text-muted">Schedule your spiritual services and volunteer activities</p>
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
            <div class="mt-2">
                <a href="my-bookings.php" class="btn btn-success btn-sm">View My Bookings</a>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Services List -->
        <div class="col-lg-8">
            <!-- Pooja Services -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-pray me-2"></i>Pooja Services</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($pooja_services as $service): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card service-card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h6>
                                        <p class="card-text text-muted small">
                                            <?php echo htmlspecialchars($service['description']); ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="service-price">₹<?php echo number_format($service['price'], 2); ?></span>
                                                <br>
                                                <small class="text-muted"><?php echo $service['duration_minutes']; ?> minutes</small>
                                            </div>
                                            <button class="btn btn-outline-primary btn-sm book-service-btn" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    data-service-name="<?php echo htmlspecialchars($service['name']); ?>"
                                                    data-service-price="<?php echo $service['price']; ?>">
                                                Book Now
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Seva Services -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h5 class="mb-0"><i class="fas fa-hands-helping me-2"></i>Seva Services</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <?php foreach ($seva_services as $service): ?>
                            <div class="col-md-6 mb-3">
                                <div class="card service-card h-100">
                                    <div class="card-body">
                                        <h6 class="card-title"><?php echo htmlspecialchars($service['name']); ?></h6>
                                        <p class="card-text text-muted small">
                                            <?php echo htmlspecialchars($service['description']); ?>
                                        </p>
                                        <div class="d-flex justify-content-between align-items-center">
                                            <div>
                                                <span class="service-price">
                                                    <?php echo $service['price'] > 0 ? '₹' . number_format($service['price'], 2) : 'Free'; ?>
                                                </span>
                                                <br>
                                                <small class="text-muted"><?php echo $service['duration_minutes']; ?> minutes</small>
                                            </div>
                                            <button class="btn btn-outline-secondary btn-sm book-service-btn" 
                                                    data-service-id="<?php echo $service['id']; ?>"
                                                    data-service-name="<?php echo htmlspecialchars($service['name']); ?>"
                                                    data-service-price="<?php echo $service['price']; ?>">
                                                Book Now
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Booking Form Sidebar -->
        <div class="col-lg-4">
            <div class="card sticky-top" style="top: 100px;">
                <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-calendar-plus me-2"></i>Book Service</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="bookingForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        <input type="hidden" name="service_id" id="selected_service_id">

                        <div class="mb-3">
                            <label class="form-label">Selected Service</label>
                            <div class="alert alert-info" id="selected_service_info">
                                <i class="fas fa-info-circle me-2"></i>Please select a service from the list
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="booking_date" class="form-label">Date *</label>
                            <input type="date" class="form-control" id="booking_date" name="booking_date" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>

                        <div class="mb-3">
                            <label for="booking_time" class="form-label">Time *</label>
                            <select class="form-select" id="booking_time" name="booking_time" required>
                                <option value="">Select Time</option>
                                <option value="06:00">6:00 AM</option>
                                <option value="07:00">7:00 AM</option>
                                <option value="08:00">8:00 AM</option>
                                <option value="09:00">9:00 AM</option>
                                <option value="10:00">10:00 AM</option>
                                <option value="11:00">11:00 AM</option>
                                <option value="16:00">4:00 PM</option>
                                <option value="17:00">5:00 PM</option>
                                <option value="18:00">6:00 PM</option>
                                <option value="19:00">7:00 PM</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="special_requests" class="form-label">Special Requests</label>
                            <textarea class="form-control" id="special_requests" name="special_requests" 
                                      rows="3" placeholder="Any special requirements or requests..."></textarea>
                        </div>

                        <div class="d-grid">
                            <button type="submit" class="btn btn-success" id="submitBooking" disabled>
                                <i class="fas fa-calendar-check me-2"></i>Confirm Booking
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- My Recent Bookings -->
            <div class="card mt-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-history me-2"></i>Recent Bookings</h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        // Get user's bookings
                        $bookings = $db->select('bookings', ['user_id' => $_SESSION['user_id']], 'created_at DESC', 3);
                        
                        // Get services for joining
                        $services = $db->select('services');
                        $servicesById = [];
                        foreach ($services as $service) {
                            $servicesById[$service['id']] = $service;
                        }
                        
                        // Join bookings with services
                        $recent_bookings = [];
                        foreach ($bookings as $booking) {
                            if (isset($servicesById[$booking['service_id']])) {
                                $booking['service_name'] = $servicesById[$booking['service_id']]['name'];
                                $booking['type'] = $servicesById[$booking['service_id']]['type'];
                                $recent_bookings[] = $booking;
                            }
                        }
                    } catch(Exception $e) {
                        $recent_bookings = [];
                    }
                    ?>

                    <?php if (empty($recent_bookings)): ?>
                        <p class="text-muted mb-0">No recent bookings</p>
                    <?php else: ?>
                        <?php foreach ($recent_bookings as $booking): ?>
                            <div class="mb-2 pb-2 border-bottom">
                                <h6 class="mb-1"><?php echo htmlspecialchars($booking['service_name']); ?></h6>
                                <small class="text-muted">
                                    <?php echo date('M j, Y g:i A', strtotime($booking['booking_date'] . ' ' . $booking['booking_time'])); ?>
                                    <br>
                                    <span class="badge bg-<?php 
                                        echo $booking['status'] == 'confirmed' ? 'success' : 
                                            ($booking['status'] == 'pending' ? 'warning' : 'secondary'); 
                                    ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </small>
                            </div>
                        <?php endforeach; ?>
                        <div class="text-center mt-2">
                            <a href="my-bookings.php" class="btn btn-outline-info btn-sm">View All</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const bookServiceBtns = document.querySelectorAll('.book-service-btn');
    const selectedServiceInfo = document.getElementById('selected_service_info');
    const selectedServiceId = document.getElementById('selected_service_id');
    const submitBooking = document.getElementById('submitBooking');

    bookServiceBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const serviceId = this.dataset.serviceId;
            const serviceName = this.dataset.serviceName;
            const servicePrice = parseFloat(this.dataset.servicePrice);

            // Update form
            selectedServiceId.value = serviceId;
            selectedServiceInfo.innerHTML = `
                <strong>${serviceName}</strong><br>
                <small>Price: ${servicePrice > 0 ? '₹' + servicePrice.toFixed(2) : 'Free'}</small>
            `;
            selectedServiceInfo.className = 'alert alert-success';

            // Enable submit button
            submitBooking.disabled = false;

            // Highlight selected service
            document.querySelectorAll('.service-card').forEach(card => {
                card.classList.remove('border-primary');
            });
            this.closest('.service-card').classList.add('border-primary');

            // Scroll to form
            document.getElementById('bookingForm').scrollIntoView({ behavior: 'smooth' });
        });
    });

    // Form validation
    const bookingForm = document.getElementById('bookingForm');
    bookingForm.addEventListener('submit', function(e) {
        const serviceId = selectedServiceId.value;
        const bookingDate = document.getElementById('booking_date').value;
        const bookingTime = document.getElementById('booking_time').value;

        if (!serviceId) {
            e.preventDefault();
            alert('Please select a service first.');
            return;
        }

        if (!bookingDate || !bookingTime) {
            e.preventDefault();
            alert('Please select both date and time.');
            return;
        }

        // Check if booking is for today and time has passed
        const selectedDateTime = new Date(bookingDate + 'T' + bookingTime);
        const now = new Date();
        
        if (selectedDateTime <= now) {
            e.preventDefault();
            alert('Please select a future date and time.');
            return;
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>