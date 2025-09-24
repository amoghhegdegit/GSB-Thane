<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'View Ticket';

// Check if user is logged in
$currentUser = getCurrentUser();
if (!$currentUser) {
    header('Location: login.php?error=access_denied');
    exit;
}

$error = '';
$ticket = null;

// Get ticket ID from URL
$ticketId = isset($_GET['id']) ? sanitizeInput($_GET['id']) : '';

if (empty($ticketId)) {
    $error = 'Invalid ticket ID.';
} else {
    try {
        $db = new Database();
        $tickets = $db->select('tickets');
        
        // Find the ticket
        foreach ($tickets as $t) {
            if ($t['ticket_id'] === $ticketId && $t['user_id'] == $currentUser['id']) {
                $ticket = $t;
                break;
            }
        }
        
        if (!$ticket) {
            $error = 'Ticket not found or you do not have permission to view it.';
        }
    } catch(Exception $e) {
        $error = 'Database error. Please try again later.';
    }
}

include 'includes/header.php';
?>

<div class="container">
    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        </div>
        <div class="text-center">
            <a href="my-bookings.php" class="btn btn-primary">
                <i class="fas fa-arrow-left me-2"></i>Back to My Bookings
            </a>
        </div>
    <?php elseif ($ticket): ?>
        <!-- Ticket Display -->
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card ticket-card">
                    <div class="card-header bg-primary text-white text-center">
                        <h4 class="mb-0">
                            <i class="fas fa-ticket-alt me-2"></i>GSB Community Ticket
                        </h4>
                        <small>Ticket ID: <?php echo htmlspecialchars($ticket['ticket_id']); ?></small>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <!-- Ticket Details -->
                            <div class="col-md-8">
                                <h5 class="text-primary mb-3">
                                    <i class="fas fa-<?php echo $ticket['service_type'] === 'pooja' ? 'pray' : 'hands-helping'; ?> me-2"></i>
                                    <?php echo htmlspecialchars($ticket['service_name']); ?>
                                </h5>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-user me-2"></i>Devotee:</strong><br>
                                        <?php echo htmlspecialchars($ticket['user_name']); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-envelope me-2"></i>Email:</strong><br>
                                        <?php echo htmlspecialchars($ticket['user_email']); ?>
                                    </div>
                                </div>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-calendar me-2"></i>Date:</strong><br>
                                        <?php echo date('l, F j, Y', strtotime($ticket['booking_date'])); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-clock me-2"></i>Time:</strong><br>
                                        <?php echo date('g:i A', strtotime($ticket['booking_time'])); ?>
                                    </div>
                                </div>
                                
                                <?php if (!empty($ticket['special_requests'])): ?>
                                <div class="mb-3">
                                    <strong><i class="fas fa-comment me-2"></i>Special Requests:</strong><br>
                                    <div class="bg-light p-2 rounded">
                                        <?php echo nl2br(htmlspecialchars($ticket['special_requests'])); ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                                
                                <div class="row mb-3">
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-rupee-sign me-2"></i>Amount:</strong><br>
                                        ₹<?php echo number_format($ticket['amount'], 2); ?>
                                    </div>
                                    <div class="col-sm-6">
                                        <strong><i class="fas fa-info-circle me-2"></i>Status:</strong><br>
                                        <span class="badge bg-<?php echo $ticket['checked_in'] ? 'success' : 'warning'; ?>">
                                            <?php echo $ticket['checked_in'] ? 'Checked In' : 'Active'; ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <?php if ($ticket['checked_in']): ?>
                                <div class="alert alert-success">
                                    <i class="fas fa-check-circle me-2"></i>
                                    Checked in on <?php echo date('M j, Y g:i A', strtotime($ticket['checked_in_at'])); ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            
                            <!-- QR Code -->
                            <div class="col-md-4 text-center">
                                <div class="qr-code-container">
                                    <div id="qrcode" class="mb-3"></div>
                                    <small class="text-muted">
                                        Show this QR code at the venue for check-in
                                    </small>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="text-center mt-4">
                            <button onclick="window.print()" class="btn btn-outline-primary me-2">
                                <i class="fas fa-print me-2"></i>Print Ticket
                            </button>
                            <button onclick="downloadTicket()" class="btn btn-outline-secondary me-2">
                                <i class="fas fa-download me-2"></i>Download PDF
                            </button>
                            <a href="my-bookings.php" class="btn btn-primary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Bookings
                            </a>
                        </div>
                    </div>
                    
                    <div class="card-footer text-center text-muted">
                        <small>
                            Generated on <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?><br>
                            GSB Community - Spiritual Services & Community Engagement
                        </small>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- QR Code Library -->
<script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>

<style>
.ticket-card {
    border: 2px dashed var(--border-color);
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
}

.qr-code-container {
    padding: 20px;
    background: var(--card-bg);
    border: 1px solid var(--border-color);
    border-radius: 8px;
}

#qrcode canvas {
    max-width: 100%;
    height: auto;
}

@media print {
    .btn, .navbar, .footer {
        display: none !important;
    }
    
    .ticket-card {
        border: 2px solid #000 !important;
        box-shadow: none !important;
    }
    
    .container {
        max-width: 100% !important;
    }
}

[data-theme="dark"] .ticket-card {
    background: var(--card-bg);
    border-color: var(--border-color);
}

[data-theme="dark"] .qr-code-container {
    background: var(--input-bg);
    border-color: var(--input-border);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Generate QR code
    <?php if ($ticket): ?>
    const qrData = <?php echo json_encode(base64_decode($ticket['qr_data'])); ?>;
    
    QRCode.toCanvas(document.getElementById('qrcode'), qrData, {
        width: 200,
        margin: 2,
        color: {
            dark: getComputedStyle(document.documentElement).getPropertyValue('--text-color').trim() || '#000000',
            light: getComputedStyle(document.documentElement).getPropertyValue('--card-bg').trim() || '#FFFFFF'
        }
    }, function (error) {
        if (error) {
            console.error('QR Code generation failed:', error);
            document.getElementById('qrcode').innerHTML = '<div class="alert alert-warning">QR Code generation failed</div>';
        }
    });
    <?php endif; ?>
});

function downloadTicket() {
    // Create a simple PDF download link
    const ticketId = '<?php echo htmlspecialchars($ticket['ticket_id'] ?? ''); ?>';
    window.open(`generate-ticket-pdf.php?id=${ticketId}`, '_blank');
}

// Update QR code colors when theme changes
document.addEventListener('themeChanged', function() {
    <?php if ($ticket): ?>
    const qrData = <?php echo json_encode(base64_decode($ticket['qr_data'])); ?>;
    
    // Clear existing QR code
    document.getElementById('qrcode').innerHTML = '';
    
    // Regenerate with new colors
    QRCode.toCanvas(document.getElementById('qrcode'), qrData, {
        width: 200,
        margin: 2,
        color: {
            dark: getComputedStyle(document.documentElement).getPropertyValue('--text-color').trim() || '#000000',
            light: getComputedStyle(document.documentElement).getPropertyValue('--card-bg').trim() || '#FFFFFF'
        }
    });
    <?php endif; ?>
});
</script>

<?php include 'includes/footer.php'; ?>