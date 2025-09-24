<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Ticket Scanner';

// Check if user has permission to scan tickets
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'manage_bookings')) {
    header('Location: login.php?error=access_denied');
    exit;
}

$message = '';
$messageType = '';

// Handle ticket validation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $message = 'Invalid request. Please try again.';
        $messageType = 'danger';
    } else {
        $action = $_POST['action'];
        
        if ($action === 'validate_ticket') {
            $qrData = sanitizeInput($_POST['qr_data']);
            
            try {
                $decodedData = json_decode($qrData, true);
                
                if (!$decodedData || !isset($decodedData['ticket_id'])) {
                    $message = 'Invalid QR code format.';
                    $messageType = 'danger';
                } else {
                    $db = new Database();
                    $tickets = $db->select('tickets');
                    
                    $ticket = null;
                    $ticketIndex = -1;
                    
                    foreach ($tickets as $index => $t) {
                        if ($t['ticket_id'] === $decodedData['ticket_id']) {
                            $ticket = $t;
                            $ticketIndex = $index;
                            break;
                        }
                    }
                    
                    if (!$ticket) {
                        $message = 'Ticket not found in database.';
                        $messageType = 'danger';
                    } elseif ($ticket['status'] !== 'active') {
                        $message = 'Ticket is not active.';
                        $messageType = 'warning';
                    } elseif ($ticket['checked_in']) {
                        $message = 'Ticket already checked in on ' . date('M j, Y g:i A', strtotime($ticket['checked_in_at']));
                        $messageType = 'warning';
                    } else {
                        // Valid ticket - show details for confirmation
                        $message = 'ticket_valid';
                        $messageType = 'success';
                        $validTicket = $ticket;
                    }
                }
            } catch(Exception $e) {
                $message = 'Error processing QR code.';
                $messageType = 'danger';
            }
        } elseif ($action === 'check_in_ticket') {
            $ticketId = sanitizeInput($_POST['ticket_id']);
            
            try {
                $db = new Database();
                $tickets = $db->select('tickets');
                
                $ticketIndex = -1;
                foreach ($tickets as $index => $t) {
                    if ($t['ticket_id'] === $ticketId) {
                        $ticketIndex = $index;
                        break;
                    }
                }
                
                if ($ticketIndex === -1) {
                    $message = 'Ticket not found.';
                    $messageType = 'danger';
                } else {
                    // Update ticket status
                    $tickets[$ticketIndex]['checked_in'] = true;
                    $tickets[$ticketIndex]['checked_in_at'] = date('Y-m-d H:i:s');
                    $tickets[$ticketIndex]['checked_in_by'] = $currentUser['id'];
                    
                    if ($db->save('tickets', $tickets)) {
                        $message = 'Ticket checked in successfully!';
                        $messageType = 'success';
                    } else {
                        $message = 'Failed to update ticket status.';
                        $messageType = 'danger';
                    }
                }
            } catch(Exception $e) {
                $message = 'Database error. Please try again.';
                $messageType = 'danger';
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
            <h1><i class="fas fa-qrcode me-2 text-primary-custom"></i>Ticket Scanner</h1>
            <p class="text-muted">Scan QR codes to validate and check-in tickets</p>
        </div>
    </div>

    <?php if ($message && $message !== 'ticket_valid'): ?>
        <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show">
            <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : ($messageType === 'warning' ? 'exclamation-triangle' : 'times-circle'); ?> me-2"></i>
            <?php echo $message; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Scanner Interface -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-camera me-2"></i>QR Code Scanner</h5>
                </div>
                <div class="card-body">
                    <!-- Camera Scanner -->
                    <div class="scanner-container mb-4">
                        <div id="scanner" class="text-center">
                            <div class="scanner-placeholder">
                                <i class="fas fa-camera fa-3x text-muted mb-3"></i>
                                <p class="text-muted">Click "Start Scanner" to begin scanning QR codes</p>
                                <button id="startScanner" class="btn btn-primary">
                                    <i class="fas fa-play me-2"></i>Start Scanner
                                </button>
                            </div>
                        </div>
                        <video id="preview" style="display: none; width: 100%; max-width: 500px; height: auto;"></video>
                    </div>
                    
                    <!-- Manual Input -->
                    <div class="manual-input">
                        <h6><i class="fas fa-keyboard me-2"></i>Manual QR Code Input</h6>
                        <form method="POST" class="row g-3">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="action" value="validate_ticket">
                            <div class="col-md-8">
                                <input type="text" class="form-control" name="qr_data" id="qrDataInput" 
                                       placeholder="Paste QR code data here or scan with camera" required>
                            </div>
                            <div class="col-md-4">
                                <button type="submit" class="btn btn-outline-primary w-100">
                                    <i class="fas fa-search me-2"></i>Validate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Scanner Status -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header bg-info text-white">
                    <h5 class="mb-0"><i class="fas fa-info-circle me-2"></i>Scanner Status</h5>
                </div>
                <div class="card-body">
                    <div id="scannerStatus">
                        <div class="status-item">
                            <i class="fas fa-circle text-danger me-2"></i>
                            <span>Scanner: Stopped</span>
                        </div>
                        <div class="status-item">
                            <i class="fas fa-circle text-muted me-2"></i>
                            <span>Camera: Not Active</span>
                        </div>
                    </div>
                    
                    <hr>
                    
                    <h6><i class="fas fa-question-circle me-2"></i>How to Use</h6>
                    <ol class="small">
                        <li>Click "Start Scanner" to activate camera</li>
                        <li>Point camera at QR code on ticket</li>
                        <li>Wait for automatic detection</li>
                        <li>Review ticket details and confirm check-in</li>
                    </ol>
                    
                    <div class="alert alert-warning small mt-3">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        Ensure good lighting and steady camera for best results
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Ticket Validation Result -->
    <?php if (isset($validTicket)): ?>
    <div class="row mt-4">
        <div class="col-12">
            <div class="card border-success">
                <div class="card-header bg-success text-white">
                    <h5 class="mb-0"><i class="fas fa-check-circle me-2"></i>Valid Ticket Found</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h6 class="text-success">Ticket Details</h6>
                            <table class="table table-sm">
                                <tr>
                                    <td><strong>Ticket ID:</strong></td>
                                    <td><?php echo htmlspecialchars($validTicket['ticket_id']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Service:</strong></td>
                                    <td><?php echo htmlspecialchars($validTicket['service_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Devotee:</strong></td>
                                    <td><?php echo htmlspecialchars($validTicket['user_name']); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Date & Time:</strong></td>
                                    <td><?php echo date('M j, Y g:i A', strtotime($validTicket['booking_date'] . ' ' . $validTicket['booking_time'])); ?></td>
                                </tr>
                                <tr>
                                    <td><strong>Amount:</strong></td>
                                    <td>₹<?php echo number_format($validTicket['amount'], 2); ?></td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-md-4 text-center">
                            <form method="POST">
                                <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                                <input type="hidden" name="action" value="check_in_ticket">
                                <input type="hidden" name="ticket_id" value="<?php echo htmlspecialchars($validTicket['ticket_id']); ?>">
                                <button type="submit" class="btn btn-success btn-lg">
                                    <i class="fas fa-check me-2"></i>Check In Ticket
                                </button>
                            </form>
                            <small class="text-muted mt-2 d-block">
                                Confirm the devotee is present before checking in
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
    
    <!-- Booking Management -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0"><i class="fas fa-users me-2"></i>Booking Management</h5>
                        <div class="d-flex gap-2">
                            <select id="dateFilter" class="form-select form-select-sm" style="width: auto;">
                                <option value="today">Today</option>
                                <option value="tomorrow">Tomorrow</option>
                                <option value="week">This Week</option>
                                <option value="all">All Upcoming</option>
                            </select>
                            <select id="statusFilter" class="form-select form-select-sm" style="width: auto;">
                                <option value="all">All Status</option>
                                <option value="pending">Pending</option>
                                <option value="confirmed">Confirmed</option>
                                <option value="completed">Completed</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row mb-3">
                        <div class="col-md-6">
                            <input type="text" id="searchBookings" class="form-control" placeholder="Search by name, service, or booking ID...">
                        </div>
                        <div class="col-md-6 text-end">
                            <button class="btn btn-outline-primary btn-sm" onclick="refreshBookings()">
                                <i class="fas fa-sync-alt me-1"></i>Refresh
                            </button>
                        </div>
                    </div>
                    
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-light">
                                <tr>
                                    <th>Booking ID</th>
                                    <th>Devotee</th>
                                    <th>Service</th>
                                    <th>Date & Time</th>
                                    <th>Status</th>
                                    <th>Check-in</th>
                                    <th>Prasad</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody id="bookingsList">
                                <!-- Bookings will be loaded here -->
                            </tbody>
                        </table>
                    </div>
                    
                    <div id="bookingsLoading" class="text-center py-4" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Loading...</span>
                        </div>
                        <div class="mt-2">Loading bookings...</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Check-ins -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-history me-2"></i>Recent Check-ins</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Time</th>
                                    <th>Ticket ID</th>
                                    <th>Devotee</th>
                                    <th>Service</th>
                                    <th>Amount</th>
                                </tr>
                            </thead>
                            <tbody id="recentCheckins">
                                <?php
                                try {
                                    $db = new Database();
                                    $tickets = $db->select('tickets');
                                    
                                    // Filter and sort recent check-ins
                                    $recentCheckins = array_filter($tickets, function($ticket) {
                                        return $ticket['checked_in'] && 
                                               strtotime($ticket['checked_in_at']) > strtotime('-24 hours');
                                    });
                                    
                                    usort($recentCheckins, function($a, $b) {
                                        return strtotime($b['checked_in_at']) - strtotime($a['checked_in_at']);
                                    });
                                    
                                    $recentCheckins = array_slice($recentCheckins, 0, 10);
                                    
                                    if (empty($recentCheckins)):
                                ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">No recent check-ins</td>
                                </tr>
                                <?php else: ?>
                                    <?php foreach ($recentCheckins as $checkin): ?>
                                    <tr>
                                        <td><?php echo date('g:i A', strtotime($checkin['checked_in_at'])); ?></td>
                                        <td><code><?php echo htmlspecialchars($checkin['ticket_id']); ?></code></td>
                                        <td><?php echo htmlspecialchars($checkin['user_name']); ?></td>
                                        <td><?php echo htmlspecialchars($checkin['service_name']); ?></td>
                                        <td>₹<?php echo number_format($checkin['amount'], 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                                <?php } catch(Exception $e) { ?>
                                <tr>
                                    <td colspan="5" class="text-center text-muted">Unable to load recent check-ins</td>
                                </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- QR Scanner Library -->
<script src="https://unpkg.com/instascan@1.0.0/instascan.min.js"></script>

<style>
.scanner-container {
    border: 2px dashed var(--border-color);
    border-radius: 10px;
    padding: 20px;
    background: var(--card-bg);
}

.scanner-placeholder {
    padding: 40px;
}

.status-item {
    margin-bottom: 10px;
}

#preview {
    border-radius: 10px;
    border: 2px solid var(--border-color);
}

.manual-input {
    border-top: 1px solid var(--border-color);
    padding-top: 20px;
}

[data-theme="dark"] .scanner-container {
    background: var(--input-bg);
    border-color: var(--input-border);
}
</style>

<script>
let scanner = null;
let isScanning = false;

document.addEventListener('DOMContentLoaded', function() {
    const startButton = document.getElementById('startScanner');
    const preview = document.getElementById('preview');
    const scannerDiv = document.getElementById('scanner');
    const qrDataInput = document.getElementById('qrDataInput');
    const statusDiv = document.getElementById('scannerStatus');
    
    startButton.addEventListener('click', function() {
        if (!isScanning) {
            startScanner();
        } else {
            stopScanner();
        }
    });
    
    function startScanner() {
        scanner = new Instascan.Scanner({ 
            video: preview,
            scanPeriod: 5,
            mirror: false
        });
        
        scanner.addListener('scan', function(content) {
            console.log('QR Code detected:', content);
            qrDataInput.value = content;
            
            // Auto-submit the form
            const form = qrDataInput.closest('form');
            if (form) {
                form.submit();
            }
        });
        
        Instascan.Camera.getCameras().then(function(cameras) {
            if (cameras.length > 0) {
                scanner.start(cameras[0]);
                isScanning = true;
                
                // Update UI
                document.querySelector('.scanner-placeholder').style.display = 'none';
                preview.style.display = 'block';
                startButton.innerHTML = '<i class="fas fa-stop me-2"></i>Stop Scanner';
                startButton.classList.remove('btn-primary');
                startButton.classList.add('btn-danger');
                
                updateStatus('Scanner: Active', 'success');
                updateStatus('Camera: Active', 'success', 1);
            } else {
                alert('No cameras found. Please ensure you have a camera connected and grant permission.');
                updateStatus('Scanner: No Camera', 'danger');
            }
        }).catch(function(e) {
            console.error('Camera error:', e);
            alert('Camera access denied or not available. You can still use manual input.');
            updateStatus('Scanner: Error', 'danger');
        });
    }
    
    function stopScanner() {
        if (scanner) {
            scanner.stop();
            scanner = null;
            isScanning = false;
            
            // Update UI
            document.querySelector('.scanner-placeholder').style.display = 'block';
            preview.style.display = 'none';
            startButton.innerHTML = '<i class="fas fa-play me-2"></i>Start Scanner';
            startButton.classList.remove('btn-danger');
            startButton.classList.add('btn-primary');
            
            updateStatus('Scanner: Stopped', 'danger');
            updateStatus('Camera: Not Active', 'muted', 1);
        }
    }
    
    function updateStatus(text, type, index = 0) {
        const statusItems = statusDiv.querySelectorAll('.status-item');
        if (statusItems[index]) {
            const icon = statusItems[index].querySelector('i');
            const span = statusItems[index].querySelector('span');
            
            icon.className = `fas fa-circle text-${type} me-2`;
            span.textContent = text;
        }
    }
    
    // Auto-refresh recent check-ins every 30 seconds
    setInterval(function() {
        fetch('get-recent-checkins.php')
            .then(response => response.text())
            .then(html => {
                document.getElementById('recentCheckins').innerHTML = html;
            })
            .catch(error => console.error('Error refreshing check-ins:', error));
    }, 30000);
    
    // Load bookings on page load
    loadBookings();
    
    // Event listeners for filters
    document.getElementById('dateFilter').addEventListener('change', loadBookings);
    document.getElementById('statusFilter').addEventListener('change', loadBookings);
    document.getElementById('searchBookings').addEventListener('input', debounce(loadBookings, 300));
    
    function debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    function loadBookings() {
        const dateFilter = document.getElementById('dateFilter').value;
        const statusFilter = document.getElementById('statusFilter').value;
        const searchTerm = document.getElementById('searchBookings').value;
        
        document.getElementById('bookingsLoading').style.display = 'block';
        document.getElementById('bookingsList').style.display = 'none';
        
        const params = new URLSearchParams({
            date_filter: dateFilter,
            status_filter: statusFilter,
            search: searchTerm
        });
        
        fetch(`get-bookings-management.php?${params}`)
            .then(response => response.text())
            .then(html => {
                document.getElementById('bookingsList').innerHTML = html;
                document.getElementById('bookingsLoading').style.display = 'none';
                document.getElementById('bookingsList').style.display = '';
            })
            .catch(error => {
                console.error('Error loading bookings:', error);
                document.getElementById('bookingsList').innerHTML = '<tr><td colspan="8" class="text-center text-danger">Error loading bookings</td></tr>';
                document.getElementById('bookingsLoading').style.display = 'none';
                document.getElementById('bookingsList').style.display = '';
            });
    }
    
    function refreshBookings() {
        loadBookings();
    }
    
    function updateBookingStatus(bookingId, action, button) {
        if (!confirm(`Are you sure you want to ${action.replace('_', ' ')} this booking?`)) {
            return;
        }
        
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
        button.disabled = true;
        
        const formData = new FormData();
        formData.append('booking_id', bookingId);
        formData.append('action', action);
        formData.append('csrf_token', '<?php echo generateCSRFToken(); ?>');
        
        fetch('update-booking-status.php', {
            method: 'POST',
            body: formData
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showAlert(data.message, 'success');
                loadBookings(); // Reload the bookings list
            } else {
                showAlert(data.message, 'danger');
                button.innerHTML = originalText;
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showAlert('An error occurred. Please try again.', 'danger');
            button.innerHTML = originalText;
            button.disabled = false;
        });
    }
    
    function showAlert(message, type) {
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} alert-dismissible fade show position-fixed`;
        alertDiv.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
        alertDiv.innerHTML = `
            ${message}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        `;
        document.body.appendChild(alertDiv);
        
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.parentNode.removeChild(alertDiv);
            }
        }, 5000);
    }
});
</script>

<?php include 'includes/footer.php'; ?>