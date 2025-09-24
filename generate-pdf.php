<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has required permissions
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has permission to generate PDFs
$userRole = getUserRole($_SESSION['user_id']);
if (!in_array($userRole, ['admin', 'moderator', 'cashier'])) {
    header('Location: index.php');
    exit();
}

// Get parameters
$type = $_GET['type'] ?? '';
$id = $_GET['id'] ?? '';

if (!in_array($type, ['invoice', 'receipt']) || empty($id)) {
    header('Location: dashboard.php');
    exit();
}

// Load data based on type
$data = null;
if ($type === 'invoice') {
    $invoices_file = 'data/invoices.json';
    if (file_exists($invoices_file)) {
        $invoices = json_decode(file_get_contents($invoices_file), true) ?: [];
        foreach ($invoices as $invoice) {
            if ($invoice['invoice_id'] === $id) {
                $data = $invoice;
                break;
            }
        }
    }
} else {
    $receipts_file = 'data/receipts.json';
    if (file_exists($receipts_file)) {
        $receipts = json_decode(file_get_contents($receipts_file), true) ?: [];
        foreach ($receipts as $receipt) {
            if ($receipt['receipt_id'] === $id) {
                $data = $receipt;
                break;
            }
        }
    }
}

if (!$data) {
    header('Location: dashboard.php');
    exit();
}

// Set content type for PDF
header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $type . '_' . $id . '.pdf"');

// Generate PDF content using HTML to PDF conversion
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo ucfirst($type); ?> - <?php echo $id; ?></title>
    <style>
        body {
            font-family: 'Arial', sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
            line-height: 1.6;
        }
        
        .document {
            max-width: 800px;
            margin: 0 auto;
            background: white;
            padding: 40px;
            border: 1px solid #ddd;
        }
        
        .header {
            text-align: center;
            border-bottom: 3px solid #007bff;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        
        .header h1 {
            color: #007bff;
            margin: 0;
            font-size: 2.5em;
            font-weight: bold;
        }
        
        .header .subtitle {
            color: #666;
            font-size: 1.2em;
            margin-top: 5px;
        }
        
        .document-info {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }
        
        .document-info div {
            flex: 1;
            min-width: 200px;
        }
        
        .document-id {
            font-size: 1.5em;
            font-weight: bold;
            color: #007bff;
        }
        
        .section {
            margin-bottom: 25px;
        }
        
        .section-title {
            background: #f8f9fa;
            padding: 10px 15px;
            border-left: 4px solid #007bff;
            font-weight: bold;
            font-size: 1.1em;
            margin-bottom: 15px;
        }
        
        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        
        .info-item {
            display: flex;
            flex-direction: column;
        }
        
        .info-label {
            font-weight: bold;
            color: #555;
            font-size: 0.9em;
            margin-bottom: 3px;
        }
        
        .info-value {
            color: #333;
            font-size: 1em;
        }
        
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        
        .items-table th,
        .items-table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }
        
        .items-table th {
            background: #f8f9fa;
            font-weight: bold;
            color: #555;
        }
        
        .items-table .text-right {
            text-align: right;
        }
        
        .totals {
            margin-top: 20px;
            border-top: 2px solid #007bff;
            padding-top: 15px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 1.1em;
        }
        
        .total-row.final {
            font-weight: bold;
            font-size: 1.3em;
            color: #007bff;
            border-top: 1px solid #ddd;
            padding-top: 10px;
            margin-top: 10px;
        }
        
        .amount {
            background: #e8f4fd;
            padding: 15px;
            border-radius: 8px;
            text-align: center;
            font-size: 1.5em;
            font-weight: bold;
            color: #007bff;
            margin: 20px 0;
        }
        
        .footer {
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #ddd;
            text-align: center;
            color: #666;
            font-size: 0.9em;
        }
        
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
        }
        
        .signature-box {
            text-align: center;
            width: 200px;
        }
        
        .signature-line {
            border-top: 1px solid #333;
            margin-top: 50px;
            padding-top: 5px;
            font-size: 0.9em;
        }
        
        @media print {
            body { margin: 0; padding: 0; }
            .document { border: none; box-shadow: none; }
        }
    </style>
</head>
<body>
    <div class="document">
        <div class="header">
            <h1>GSB Community</h1>
            <div class="subtitle">Gowda Saraswat Brahmin Community Center</div>
        </div>

        <div class="document-info">
            <div>
                <div class="document-id"><?php echo strtoupper($type); ?> #<?php echo htmlspecialchars($data[$type . '_id']); ?></div>
                <div style="margin-top: 10px;">
                    <strong>Date:</strong> <?php echo date('F j, Y', strtotime($data['generated_at'])); ?><br>
                    <strong>Time:</strong> <?php echo date('g:i A', strtotime($data['generated_at'])); ?>
                </div>
            </div>
            <div style="text-align: right;">
                <strong>Generated By:</strong> <?php echo htmlspecialchars(getUserName($data['generated_by']) ?? 'System'); ?><br>
                <strong>Status:</strong> <span style="color: #28a745;"><?php echo ucfirst($data['status']); ?></span>
            </div>
        </div>

        <?php if ($type === 'invoice'): ?>
            <!-- Invoice Content -->
            <div class="section">
                <div class="section-title">Customer Information</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Customer Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['customer_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['customer_phone'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['customer_email'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['customer_address'] ?: 'N/A'); ?></div>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-title">Invoice Details</div>
                <table class="items-table">
                    <thead>
                        <tr>
                            <th>Description</th>
                            <th class="text-right">Quantity</th>
                            <th class="text-right">Rate (₹)</th>
                            <th class="text-right">Amount (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($data['items'] as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['description']); ?></td>
                            <td class="text-right"><?php echo number_format($item['quantity'], 2); ?></td>
                            <td class="text-right">₹<?php echo number_format($item['rate'], 2); ?></td>
                            <td class="text-right">₹<?php echo number_format($item['amount'], 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="totals">
                    <div class="total-row">
                        <span>Subtotal:</span>
                        <span>₹<?php echo number_format($data['subtotal'], 2); ?></span>
                    </div>
                    <?php if ($data['discount'] > 0): ?>
                    <div class="total-row">
                        <span>Discount:</span>
                        <span>-₹<?php echo number_format($data['discount'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if ($data['tax'] > 0): ?>
                    <div class="total-row">
                        <span>Tax:</span>
                        <span>₹<?php echo number_format($data['tax'], 2); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row final">
                        <span>Total Amount:</span>
                        <span>₹<?php echo number_format($data['total'], 2); ?></span>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-title">Payment Information</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Payment Method</div>
                        <div class="info-value"><?php echo ucwords(str_replace('_', ' ', $data['payment_method'])); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Payment Status</div>
                        <div class="info-value"><?php echo ucfirst($data['payment_status']); ?></div>
                    </div>
                    <?php if (!empty($data['transaction_id'])): ?>
                    <div class="info-item">
                        <div class="info-label">Transaction ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['transaction_id']); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($data['due_date'])): ?>
                    <div class="info-item">
                        <div class="info-label">Due Date</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($data['due_date'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

        <?php else: ?>
            <!-- Receipt Content -->
            <div class="section">
                <div class="section-title">Devotee Information</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Devotee Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['devotee_name']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['devotee_phone'] ?: 'N/A'); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Address</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['devotee_address'] ?: 'N/A'); ?></div>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-title">Pooja Details</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Pooja Type</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['pooja_type']); ?></div>
                    </div>
                    <div class="info-item">
                        <div class="info-label">Priest Name</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['priest_name'] ?: 'N/A'); ?></div>
                    </div>
                    <?php if (!empty($data['pooja_date'])): ?>
                    <div class="info-item">
                        <div class="info-label">Pooja Date</div>
                        <div class="info-value"><?php echo date('F j, Y', strtotime($data['pooja_date'])); ?></div>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($data['pooja_time'])): ?>
                    <div class="info-item">
                        <div class="info-label">Pooja Time</div>
                        <div class="info-value"><?php echo date('g:i A', strtotime($data['pooja_time'])); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
                
                <?php if (!empty($data['special_instructions'])): ?>
                <div style="margin-top: 15px;">
                    <div class="info-label">Special Instructions</div>
                    <div class="info-value"><?php echo nl2br(htmlspecialchars($data['special_instructions'])); ?></div>
                </div>
                <?php endif; ?>
            </div>

            <div class="amount">
                Amount Received: ₹<?php echo number_format($data['amount'], 2); ?>
            </div>

            <div class="section">
                <div class="section-title">Payment Information</div>
                <div class="info-grid">
                    <div class="info-item">
                        <div class="info-label">Payment Method</div>
                        <div class="info-value"><?php echo ucwords(str_replace('_', ' ', $data['payment_method'])); ?></div>
                    </div>
                    <?php if (!empty($data['transaction_id'])): ?>
                    <div class="info-item">
                        <div class="info-label">Transaction ID</div>
                        <div class="info-value"><?php echo htmlspecialchars($data['transaction_id']); ?></div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="signature-section">
            <div class="signature-box">
                <div class="signature-line">Authorized Signature</div>
            </div>
            <div class="signature-box">
                <div class="signature-line">Customer Signature</div>
            </div>
        </div>

        <div class="footer">
            <p><strong>GSB Community Center</strong></p>
            <p>Thank you for your contribution to our community!</p>
            <p style="font-size: 0.8em; margin-top: 15px;">
                This is a computer-generated document. For any queries, please contact our office.
            </p>
        </div>
    </div>

    <script>
        // Auto-print when page loads (for PDF generation)
        window.onload = function() {
            window.print();
        };
    </script>
</body>
</html>

<?php
// Helper function to get user name
function getUserName($userId) {
    global $pdo;
    try {
        $stmt = $pdo->prepare("SELECT username FROM users WHERE id = ?");
        $stmt->execute([$userId]);
        $user = $stmt->fetch();
        return $user ? $user['username'] : null;
    } catch (Exception $e) {
        return null;
    }
}
?>