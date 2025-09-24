<?php
require_once 'config/config.php';
require_once 'config/database.php';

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

if ($error) {
    echo "<script>alert('$error'); window.close();</script>";
    exit;
}

// Set headers for PDF download
header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GSB Community Ticket - <?php echo htmlspecialchars($ticket['ticket_id']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Arial', sans-serif;
            line-height: 1.6;
            color: #333;
            background: #f8f9fa;
            padding: 20px;
        }
        
        .ticket-container {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            border: 3px dashed #007bff;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .ticket-header {
            background: linear-gradient(135deg, #007bff, #0056b3);
            color: white;
            padding: 30px;
            text-align: center;
            position: relative;
        }
        
        .ticket-header::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100"><circle cx="50" cy="50" r="2" fill="rgba(255,255,255,0.1)"/></svg>') repeat;
            background-size: 20px 20px;
        }
        
        .ticket-header h1 {
            font-size: 2.5em;
            margin-bottom: 10px;
            position: relative;
            z-index: 1;
        }
        
        .ticket-id {
            font-size: 1.2em;
            font-weight: bold;
            background: rgba(255,255,255,0.2);
            padding: 8px 16px;
            border-radius: 20px;
            display: inline-block;
            position: relative;
            z-index: 1;
        }
        
        .ticket-body {
            padding: 40px;
        }
        
        .service-info {
            text-align: center;
            margin-bottom: 30px;
            padding: 20px;
            background: #f8f9fa;
            border-radius: 10px;
        }
        
        .service-name {
            font-size: 2em;
            color: #007bff;
            margin-bottom: 10px;
            font-weight: bold;
        }
        
        .service-type {
            background: #007bff;
            color: white;
            padding: 5px 15px;
            border-radius: 20px;
            display: inline-block;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }
        
        .detail-item {
            padding: 15px;
            border-left: 4px solid #007bff;
            background: #f8f9fa;
        }
        
        .detail-label {
            font-weight: bold;
            color: #666;
            font-size: 0.9em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }
        
        .detail-value {
            font-size: 1.1em;
            color: #333;
        }
        
        .qr-section {
            text-align: center;
            padding: 30px;
            background: #f8f9fa;
            border-radius: 10px;
            margin: 30px 0;
        }
        
        .qr-code {
            width: 200px;
            height: 200px;
            margin: 0 auto 15px;
            border: 2px solid #ddd;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: white;
        }
        
        .special-requests {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        
        .special-requests h4 {
            color: #856404;
            margin-bottom: 10px;
        }
        
        .status-badge {
            display: inline-block;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        .status-active {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .status-checked-in {
            background: #d1ecf1;
            color: #0c5460;
            border: 1px solid #bee5eb;
        }
        
        .ticket-footer {
            background: #f8f9fa;
            padding: 20px;
            text-align: center;
            border-top: 2px dashed #ddd;
            color: #666;
        }
        
        .important-note {
            background: #f8d7da;
            border: 1px solid #f5c6cb;
            color: #721c24;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }
        
        @media print {
            body {
                background: white;
                padding: 0;
            }
            
            .ticket-container {
                box-shadow: none;
                border: 2px solid #000;
            }
        }
    </style>
</head>
<body>
    <div class="ticket-container">
        <div class="ticket-header">
            <h1>🕉️ GSB Community</h1>
            <div class="ticket-id">Ticket: <?php echo htmlspecialchars($ticket['ticket_id']); ?></div>
        </div>
        
        <div class="ticket-body">
            <div class="service-info">
                <div class="service-name">
                    <?php echo htmlspecialchars($ticket['service_name']); ?>
                </div>
                <div class="service-type">
                    <?php echo htmlspecialchars($ticket['service_type']); ?>
                </div>
            </div>
            
            <div class="details-grid">
                <div class="detail-item">
                    <div class="detail-label">👤 Devotee Name</div>
                    <div class="detail-value"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📧 Email</div>
                    <div class="detail-value"><?php echo htmlspecialchars($ticket['user_email']); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📅 Date</div>
                    <div class="detail-value"><?php echo date('l, F j, Y', strtotime($ticket['booking_date'])); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">🕐 Time</div>
                    <div class="detail-value"><?php echo date('g:i A', strtotime($ticket['booking_time'])); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">💰 Amount</div>
                    <div class="detail-value">₹<?php echo number_format($ticket['amount'], 2); ?></div>
                </div>
                
                <div class="detail-item">
                    <div class="detail-label">📊 Status</div>
                    <div class="detail-value">
                        <span class="status-badge <?php echo $ticket['checked_in'] ? 'status-checked-in' : 'status-active'; ?>">
                            <?php echo $ticket['checked_in'] ? 'Checked In' : 'Active'; ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <?php if (!empty($ticket['special_requests'])): ?>
            <div class="special-requests">
                <h4>📝 Special Requests</h4>
                <p><?php echo nl2br(htmlspecialchars($ticket['special_requests'])); ?></p>
            </div>
            <?php endif; ?>
            
            <?php if ($ticket['checked_in']): ?>
            <div class="important-note">
                ✅ This ticket was checked in on <?php echo date('M j, Y g:i A', strtotime($ticket['checked_in_at'])); ?>
            </div>
            <?php endif; ?>
            
            <div class="qr-section">
                <div class="qr-code" id="qrcode">
                    <!-- QR Code will be generated here -->
                </div>
                <p><strong>Show this QR code at the venue for check-in</strong></p>
                <small>Scan with GSB Community mobile app or present to staff</small>
            </div>
            
            <div class="important-note">
                ⚠️ Please arrive 15 minutes before your scheduled time<br>
                📱 Keep this ticket handy on your mobile device or print a copy
            </div>
        </div>
        
        <div class="ticket-footer">
            <p><strong>Generated on:</strong> <?php echo date('M j, Y g:i A', strtotime($ticket['created_at'])); ?></p>
            <p>GSB Community - Spiritual Services & Community Engagement</p>
            <p>🙏 Thank you for choosing our services</p>
        </div>
    </div>

    <!-- QR Code Library -->
    <script src="https://cdn.jsdelivr.net/npm/qrcode@1.5.3/build/qrcode.min.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Generate QR code
            const qrData = <?php echo json_encode(base64_decode($ticket['qr_data'])); ?>;
            
            QRCode.toCanvas(document.getElementById('qrcode'), qrData, {
                width: 180,
                margin: 2,
                color: {
                    dark: '#000000',
                    light: '#FFFFFF'
                }
            }, function (error) {
                if (error) {
                    console.error('QR Code generation failed:', error);
                    document.getElementById('qrcode').innerHTML = '<div style="color: red;">QR Code generation failed</div>';
                } else {
                    // Auto-print after QR code is generated
                    setTimeout(() => {
                        window.print();
                    }, 1000);
                }
            });
        });
    </script>
</body>
</html>