<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has required permissions
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has permission to generate receipts
$userRole = getUserRole($_SESSION['user_id']);
if (!in_array($userRole, ['admin', 'moderator', 'cashier'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate required fields
        $required_fields = ['devotee_name', 'pooja_type', 'amount', 'payment_method'];
        foreach ($required_fields as $field) {
            if (empty($_POST[$field])) {
                throw new Exception("Please fill in all required fields.");
            }
        }

        // Generate receipt ID
        $receipt_id = 'RCP-' . date('Ymd') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);

        // Prepare receipt data
        $receipt_data = [
            'receipt_id' => $receipt_id,
            'devotee_name' => trim($_POST['devotee_name']),
            'devotee_phone' => trim($_POST['devotee_phone']),
            'devotee_address' => trim($_POST['devotee_address']),
            'pooja_type' => $_POST['pooja_type'],
            'pooja_date' => $_POST['pooja_date'],
            'pooja_time' => $_POST['pooja_time'],
            'priest_name' => trim($_POST['priest_name']),
            'amount' => floatval($_POST['amount']),
            'payment_method' => $_POST['payment_method'],
            'transaction_id' => trim($_POST['transaction_id']),
            'special_instructions' => trim($_POST['special_instructions']),
            'generated_by' => $_SESSION['user_id'],
            'generated_at' => date('Y-m-d H:i:s'),
            'status' => 'active'
        ];

        // Load existing receipts
        $receipts_file = 'data/receipts.json';
        $receipts = [];
        if (file_exists($receipts_file)) {
            $receipts = json_decode(file_get_contents($receipts_file), true) ?: [];
        }

        // Add new receipt
        $receipts[] = $receipt_data;

        // Save receipts
        if (file_put_contents($receipts_file, json_encode($receipts, JSON_PRETTY_PRINT))) {
            $message = "Receipt generated successfully! Receipt ID: " . $receipt_id;
            $messageType = 'success';
            
            // Clear form data after successful submission
            $_POST = [];
        } else {
            throw new Exception("Failed to save receipt data.");
        }

    } catch (Exception $e) {
        $message = $e->getMessage();
        $messageType = 'danger';
    }
}

// Pooja types
$pooja_types = [
    'Ganesha Pooja' => 'Ganesha Pooja',
    'Lakshmi Pooja' => 'Lakshmi Pooja',
    'Saraswati Pooja' => 'Saraswati Pooja',
    'Durga Pooja' => 'Durga Pooja',
    'Shiva Pooja' => 'Shiva Pooja',
    'Vishnu Pooja' => 'Vishnu Pooja',
    'Hanuman Pooja' => 'Hanuman Pooja',
    'Satyanarayan Pooja' => 'Satyanarayan Pooja',
    'Griha Pravesh' => 'Griha Pravesh',
    'Vastu Shanti' => 'Vastu Shanti',
    'Navagraha Pooja' => 'Navagraha Pooja',
    'Rudrabhishek' => 'Rudrabhishek',
    'Other' => 'Other'
];

// Payment methods
$payment_methods = [
    'cash' => 'Cash',
    'card' => 'Credit/Debit Card',
    'upi' => 'UPI',
    'bank_transfer' => 'Bank Transfer',
    'cheque' => 'Cheque'
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Pooja Receipt - GSB Community</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        .receipt-form {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow-color);
            padding: 2rem;
            margin-bottom: 2rem;
        }
        
        .form-section {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid var(--border-color);
        }
        
        .form-section:last-child {
            border-bottom: none;
            margin-bottom: 0;
        }
        
        .section-title {
            color: var(--primary-color);
            font-weight: 600;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .form-control, .form-select {
            border: 1px solid var(--input-border);
            background: var(--input-bg);
            color: var(--text-color);
            border-radius: 8px;
            padding: 0.75rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
            background: var(--input-bg);
            color: var(--text-color);
        }
        
        .btn-generate {
            background: linear-gradient(135deg, #007bff, #0056b3);
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 8px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
        }
        
        .amount-display {
            background: var(--success-bg, #d4edda);
            border: 1px solid var(--success-border, #c3e6cb);
            color: var(--success-text, #155724);
            padding: 1rem;
            border-radius: 8px;
            font-size: 1.2rem;
            font-weight: 600;
            text-align: center;
        }
        
        .receipt-preview {
            background: var(--card-bg);
            border: 2px dashed var(--border-color);
            border-radius: 10px;
            padding: 1.5rem;
            margin-top: 2rem;
        }
        
        .required-field::after {
            content: " *";
            color: #dc3545;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-receipt me-2"></i>Generate Pooja Receipt</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i>Back to Dashboard
                    </a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?> alert-dismissible fade show" role="alert">
                        <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-triangle'; ?> me-2"></i>
                        <?php echo htmlspecialchars($message); ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                    </div>
                <?php endif; ?>

                <form method="POST" class="receipt-form" id="receiptForm">
                    <!-- Devotee Information -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-user"></i>Devotee Information
                        </h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="devotee_name" class="form-label required-field">Devotee Name</label>
                                <input type="text" class="form-control" id="devotee_name" name="devotee_name" 
                                       value="<?php echo htmlspecialchars($_POST['devotee_name'] ?? ''); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="devotee_phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="devotee_phone" name="devotee_phone" 
                                       value="<?php echo htmlspecialchars($_POST['devotee_phone'] ?? ''); ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="devotee_address" class="form-label">Address</label>
                                <textarea class="form-control" id="devotee_address" name="devotee_address" rows="2"><?php echo htmlspecialchars($_POST['devotee_address'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Pooja Details -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-om"></i>Pooja Details
                        </h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="pooja_type" class="form-label required-field">Pooja Type</label>
                                <select class="form-select" id="pooja_type" name="pooja_type" required>
                                    <option value="">Select Pooja Type</option>
                                    <?php foreach ($pooja_types as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo (($_POST['pooja_type'] ?? '') === $value) ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="priest_name" class="form-label">Priest Name</label>
                                <input type="text" class="form-control" id="priest_name" name="priest_name" 
                                       value="<?php echo htmlspecialchars($_POST['priest_name'] ?? ''); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="pooja_date" class="form-label">Pooja Date</label>
                                <input type="date" class="form-control" id="pooja_date" name="pooja_date" 
                                       value="<?php echo $_POST['pooja_date'] ?? date('Y-m-d'); ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="pooja_time" class="form-label">Pooja Time</label>
                                <input type="time" class="form-control" id="pooja_time" name="pooja_time" 
                                       value="<?php echo $_POST['pooja_time'] ?? ''; ?>">
                            </div>
                            <div class="col-12 mb-3">
                                <label for="special_instructions" class="form-label">Special Instructions</label>
                                <textarea class="form-control" id="special_instructions" name="special_instructions" rows="3"><?php echo htmlspecialchars($_POST['special_instructions'] ?? ''); ?></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Information -->
                    <div class="form-section">
                        <h4 class="section-title">
                            <i class="fas fa-credit-card"></i>Payment Information
                        </h4>
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="amount" class="form-label required-field">Amount (₹)</label>
                                <input type="number" class="form-control" id="amount" name="amount" step="0.01" min="0" 
                                       value="<?php echo $_POST['amount'] ?? ''; ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="payment_method" class="form-label required-field">Payment Method</label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <?php foreach ($payment_methods as $value => $label): ?>
                                        <option value="<?php echo $value; ?>" <?php echo (($_POST['payment_method'] ?? '') === $value) ? 'selected' : ''; ?>>
                                            <?php echo $label; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="transaction_id" class="form-label">Transaction ID / Reference</label>
                                <input type="text" class="form-control" id="transaction_id" name="transaction_id" 
                                       value="<?php echo htmlspecialchars($_POST['transaction_id'] ?? ''); ?>">
                            </div>
                        </div>
                    </div>

                    <div class="text-center">
                        <button type="submit" class="btn btn-primary btn-generate">
                            <i class="fas fa-receipt me-2"></i>Generate Receipt
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-hide alerts after 5 seconds
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    const bsAlert = new bootstrap.Alert(alert);
                    bsAlert.close();
                }, 5000);
            });

            // Format amount input
            const amountInput = document.getElementById('amount');
            amountInput.addEventListener('input', function() {
                let value = this.value;
                if (value && !isNaN(value)) {
                    this.value = parseFloat(value).toFixed(2);
                }
            });

            // Show/hide transaction ID field based on payment method
            const paymentMethodSelect = document.getElementById('payment_method');
            const transactionIdGroup = document.getElementById('transaction_id').closest('.col-md-6');
            
            function toggleTransactionId() {
                const method = paymentMethodSelect.value;
                if (method === 'cash') {
                    transactionIdGroup.style.display = 'none';
                    document.getElementById('transaction_id').required = false;
                } else {
                    transactionIdGroup.style.display = 'block';
                    document.getElementById('transaction_id').required = method !== '';
                }
            }

            paymentMethodSelect.addEventListener('change', toggleTransactionId);
            toggleTransactionId(); // Initial call

            // Form validation
            const form = document.getElementById('receiptForm');
            form.addEventListener('submit', function(e) {
                const requiredFields = form.querySelectorAll('[required]');
                let isValid = true;

                requiredFields.forEach(field => {
                    if (!field.value.trim()) {
                        field.classList.add('is-invalid');
                        isValid = false;
                    } else {
                        field.classList.remove('is-invalid');
                    }
                });

                if (!isValid) {
                    e.preventDefault();
                    alert('Please fill in all required fields.');
                }
            });
        });
    </script>
</body>
</html>