<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'My Bookings';

// Check if user has permission to view bookings
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'book_services')) {
    header('Location: login.php?error=access_denied');
    exit;
}

$error = '';
$success = '';

// Handle booking cancellation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['cancel_booking'])) {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $booking_id = (int)$_POST['booking_id'];
        
        try {
            $db = new Database();
            $bookings = $db->select('bookings');
            
            // Check if booking belongs to user and can be cancelled
            $booking = null;
            $bookingIndex = null;
            
            foreach ($bookings as $index => $b) {
                if ($b['id'] == $booking_id && 
                    $b['user_id'] == $_SESSION['user_id'] && 
                    in_array($b['status'], ['pending', 'confirmed']) &&
                    strtotime($b['booking_date']) >= strtotime(date('Y-m-d'))) {
                    $booking = $b;
                    $bookingIndex = $index;
                    break;
                }
            }

            if (!$booking) {
                $error = 'Booking not found or cannot be cancelled.';
            } else {
                // Cancel booking
                $bookings[$bookingIndex]['status'] = 'cancelled';
                $bookings[$bookingIndex]['updated_at'] = date('Y-m-d H:i:s');
                
                if ($db->insert('bookings', $bookings)) {
                    $success = 'Booking cancelled successfully.';
                } else {
                    $error = 'Failed to cancel booking. Please try again.';
                }
            }
        } catch(Exception $e) {
            $error = 'Database error. Please try again later.';
        }
    }
}

// Get user's bookings
$filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;

try {
    $db = new Database();
    $allBookings = $db->select('bookings');
    $services = $db->select('services');
    
    // Create a service lookup array
    $serviceMap = [];
    foreach ($services as $service) {
        $serviceMap[$service['id']] = $service;
    }
    
    // Filter bookings for current user
    $userBookings = array_filter($allBookings, function($booking) {
        return $booking['user_id'] == $_SESSION['user_id'];
    });
    
    // Apply additional filters
    switch ($filter) {
        case 'upcoming':
            $userBookings = array_filter($userBookings, function($booking) {
                return strtotime($booking['booking_date']) >= strtotime(date('Y-m-d')) && 
                       in_array($booking['status'], ['pending', 'confirmed']);
            });
            break;
        case 'past':
            $userBookings = array_filter($userBookings, function($booking) {
                return strtotime($booking['booking_date']) < strtotime(date('Y-m-d')) || 
                       $booking['status'] == 'completed';
            });
            break;
        case 'cancelled':
            $userBookings = array_filter($userBookings, function($booking) {
                return $booking['status'] == 'cancelled';
            });
            break;
    }
    
    // Sort by booking date (newest first)
    usort($userBookings, function($a, $b) {
        return strtotime($b['booking_date']) - strtotime($a['booking_date']);
    });
    
    $total_bookings = count($userBookings);
    $total_pages = ceil($total_bookings / $limit);
    
    // Apply pagination
    $bookings = array_slice($userBookings, $offset, $limit);
    
    // Add service information to bookings
    foreach ($bookings as &$booking) {
        if (isset($serviceMap[$booking['service_id']])) {
            $service = $serviceMap[$booking['service_id']];
            $booking['service_name'] = $service['name'];
            $booking['type'] = $service['type'];
            $booking['duration_minutes'] = $service['duration_minutes'];
        }
    }

} catch(Exception $e) {
    $bookings = [];
    $total_bookings = 0;
    $total_pages = 0;
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1><i class="fas fa-calendar-check me-2 text-primary-custom"></i>My Bookings</h1>
            <p class="text-muted">Manage your pooja and seva bookings</p>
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

    <!-- Filter Tabs -->
    <div class="card mb-4">
        <div class="card-header">
            <ul class="nav nav-tabs card-header-tabs">
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter == 'all' ? 'active' : ''; ?>" 
                       href="?filter=all">All Bookings</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter == 'upcoming' ? 'active' : ''; ?>" 
                       href="?filter=upcoming">Upcoming</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter == 'past' ? 'active' : ''; ?>" 
                       href="?filter=past">Past</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link <?php echo $filter == 'cancelled' ? 'active' : ''; ?>" 
                       href="?filter=cancelled">Cancelled</a>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <?php if (empty($bookings)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-calendar-times fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">No bookings found</h5>
                    <p class="text-muted">
                        <?php if ($filter == 'all'): ?>
                            You haven't made any bookings yet.
                        <?php elseif ($filter == 'upcoming'): ?>
                            You don't have any upcoming bookings.
                        <?php elseif ($filter == 'past'): ?>
                            You don't have any past bookings.
                        <?php else: ?>
                            You don't have any cancelled bookings.
                        <?php endif; ?>
                    </p>
                    <a href="bookings.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Book a Service
                    </a>
                </div>
            <?php else: ?>
                <!-- Bookings List -->
                <div class="row">
                    <?php foreach ($bookings as $booking): ?>
                        <div class="col-lg-6 mb-3">
                            <div class="card booking-card h-100">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <h6 class="card-title mb-0">
                                            <i class="fas fa-<?php echo $booking['type'] == 'pooja' ? 'pray' : 'hands-helping'; ?> me-2"></i>
                                            <?php echo htmlspecialchars($booking['service_name']); ?>
                                        </h6>
                                        <span class="badge bg-<?php 
                                            echo $booking['status'] == 'confirmed' ? 'success' : 
                                                ($booking['status'] == 'pending' ? 'warning' : 
                                                ($booking['status'] == 'completed' ? 'info' : 'secondary')); 
                                        ?>">
                                            <?php echo ucfirst($booking['status']); ?>
                                        </span>
                                    </div>

                                    <div class="booking-details">
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <small class="text-muted">Date</small>
                                                <div><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Time</small>
                                                <div><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></div>
                                            </div>
                                        </div>

                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <small class="text-muted">Duration</small>
                                                <div><?php echo $booking['duration_minutes']; ?> minutes</div>
                                            </div>
                                            <div class="col-6">
                                                <small class="text-muted">Amount</small>
                                                <div class="fw-bold">
                                                    <?php echo $booking['total_amount'] > 0 ? '₹' . number_format($booking['total_amount'], 2) : 'Free'; ?>
                                                </div>
                                            </div>
                                        </div>

                                        <?php if (!empty($booking['special_requests'])): ?>
                                            <div class="mb-2">
                                                <small class="text-muted">Special Requests</small>
                                                <div class="small"><?php echo htmlspecialchars($booking['special_requests']); ?></div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="mb-2">
                                            <small class="text-muted">Booking ID</small>
                                            <div class="small font-monospace">#<?php echo $booking['id']; ?></div>
                                        </div>

                                        <div class="mb-3">
                                            <small class="text-muted">Booked on</small>
                                            <div class="small"><?php echo timeAgo($booking['created_at']); ?></div>
                                        </div>
                                    </div>

                                    <!-- Action Buttons -->
                                    <div class="d-flex gap-2">
                                        <?php if ($booking['status'] == 'pending' || $booking['status'] == 'confirmed'): ?>
                                            <?php if (strtotime($booking['booking_date']) >= strtotime(date('Y-m-d'))): ?>
                                                <button class="btn btn-outline-danger btn-sm" 
                                                        onclick="cancelBooking(<?php echo $booking['id']; ?>)">
                                                    <i class="fas fa-times me-1"></i>Cancel
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                        
                                        <?php
                                        // Check if ticket exists for this booking
                                        $tickets = $db->select('tickets');
                                        $hasTicket = false;
                                        foreach ($tickets as $ticket) {
                                            if ($ticket['booking_id'] == $booking['id']) {
                                                $hasTicket = true;
                                                break;
                                            }
                                        }
                                        ?>
                                        
                                        <?php if ($hasTicket): ?>
                                            <a href="view-ticket.php?id=<?php echo $booking['id']; ?>" 
                                               class="btn btn-success btn-sm">
                                                <i class="fas fa-ticket-alt me-1"></i>View Ticket
                                            </a>
                                        <?php endif; ?>
                                        
                                        <button class="btn btn-outline-primary btn-sm" 
                                                onclick="showBookingDetails(<?php echo htmlspecialchars(json_encode($booking)); ?>)">
                                            <i class="fas fa-eye me-1"></i>Details
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Bookings pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $page - 1; ?>">Previous</a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?filter=<?php echo $filter; ?>&page=<?php echo $page + 1; ?>">Next</a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body text-center">
                    <h6>Quick Actions</h6>
                    <div class="d-flex justify-content-center gap-2 flex-wrap">
                        <a href="bookings.php" class="btn btn-primary">
                            <i class="fas fa-plus me-2"></i>New Booking
                        </a>
                        <a href="forum.php" class="btn btn-outline-secondary">
                            <i class="fas fa-comments me-2"></i>Community Forum
                        </a>
                        <a href="membership.php" class="btn btn-outline-info">
                            <i class="fas fa-users me-2"></i>Membership
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Booking Details Modal -->
<div class="modal fade" id="bookingDetailsModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Booking Details</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="bookingDetailsContent">
                <!-- Content will be populated by JavaScript -->
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Cancel Booking Modal -->
<div class="modal fade" id="cancelBookingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cancel Booking</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Are you sure you want to cancel this booking?</p>
                <p class="text-muted small">This action cannot be undone.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Keep Booking</button>
                <form method="POST" style="display: inline;">
                    <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                    <input type="hidden" name="booking_id" id="cancelBookingId">
                    <button type="submit" name="cancel_booking" class="btn btn-danger">Yes, Cancel</button>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
function cancelBooking(bookingId) {
    document.getElementById('cancelBookingId').value = bookingId;
    new bootstrap.Modal(document.getElementById('cancelBookingModal')).show();
}

function showBookingDetails(booking) {
    const content = `
        <div class="row">
            <div class="col-12">
                <h6><i class="fas fa-${booking.type === 'pooja' ? 'pray' : 'hands-helping'} me-2"></i>${booking.service_name}</h6>
                <hr>
            </div>
        </div>
        <div class="row">
            <div class="col-6">
                <strong>Booking ID:</strong><br>
                <span class="font-monospace">#${booking.id}</span>
            </div>
            <div class="col-6">
                <strong>Status:</strong><br>
                <span class="badge bg-${booking.status === 'confirmed' ? 'success' : 
                    (booking.status === 'pending' ? 'warning' : 
                    (booking.status === 'completed' ? 'info' : 'secondary'))}">${booking.status.charAt(0).toUpperCase() + booking.status.slice(1)}</span>
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-6">
                <strong>Date:</strong><br>
                ${new Date(booking.booking_date).toLocaleDateString('en-US', { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                })}
            </div>
            <div class="col-6">
                <strong>Time:</strong><br>
                ${new Date('2000-01-01T' + booking.booking_time).toLocaleTimeString('en-US', { 
                    hour: 'numeric', 
                    minute: '2-digit', 
                    hour12: true 
                })}
            </div>
        </div>
        <hr>
        <div class="row">
            <div class="col-6">
                <strong>Duration:</strong><br>
                ${booking.duration_minutes} minutes
            </div>
            <div class="col-6">
                <strong>Amount:</strong><br>
                ${booking.total_amount > 0 ? '₹' + parseFloat(booking.total_amount).toFixed(2) : 'Free'}
            </div>
        </div>
        ${booking.special_requests ? `
        <hr>
        <div class="row">
            <div class="col-12">
                <strong>Special Requests:</strong><br>
                ${booking.special_requests}
            </div>
        </div>
        ` : ''}
        <hr>
        <div class="row">
            <div class="col-12">
                <strong>Booked on:</strong><br>
                ${new Date(booking.created_at).toLocaleString()}
            </div>
        </div>
    `;
    
    document.getElementById('bookingDetailsContent').innerHTML = content;
    new bootstrap.Modal(document.getElementById('bookingDetailsModal')).show();
}
</script>

<?php include 'includes/footer.php'; ?>