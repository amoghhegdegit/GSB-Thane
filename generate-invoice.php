<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Generate Invoice';

// Check if user has permission to generate invoices
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'generate_invoices')) {
    header('Location: index.php?error=access_denied');
    exit;
}

$error = '';
$success = '';
$invoice_generated = false;
$invoice_data = null;

// Get users and services for dropdowns
try {
    $db = new Database();
    $users = $db->select('users');
    $services = $db->select('services');
    $bookings = $db->select('bookings');
} catch(Exception $e) {
    $users = [];
    $services = [];
    $bookings = [];
}

// Handle invoice generation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $invoice_type = sanitizeInput($_POST['invoice_type']);
        $customer_id = (int)$_POST['customer_id'];
        $invoice_date = sanitizeInput($_POST['invoice_date']);
        $due_date = sanitizeInput($_POST['due_date']);
        $items = $_POST['items'] ?? [];
        $notes = sanitizeInput($_POST['notes']);
        $discount_percentage = (float)($_POST['discount_percentage'] ?? 0);
        $tax_percentage = (float)($_POST['tax_percentage'] ?? 18); // Default GST

        // Validation
        if (empty($invoice_type) || empty($customer_id) || empty($invoice_date) || empty($items)) {
            $error = 'Please fill in all required fields and add at least one item.';
        } else {
            try {
                // Get customer details
                $customer = null;
                foreach ($users as $user) {
                    if ($user['id'] == $customer_id) {
                        $customer = $user;
                        break;
                    }
                }

                if (!$customer) {
                    $error = 'Invalid customer selected.';
                } else {
                    // Calculate totals
                    $subtotal = 0;
                    $processed_items = [];

                    foreach ($items as $item) {
                        if (!empty($item['description']) && !empty($item['quantity']) && !empty($item['rate'])) {
                            $quantity = (float)$item['quantity'];
                            $rate = (float)$item['rate'];
                            $amount = $quantity * $rate;
                            $subtotal += $amount;

                            $processed_items[] = [
                                'description' => sanitizeInput($item['description']),
                                'quantity' => $quantity,
                                'rate' => $rate,
                                'amount' => $amount
                            ];
                        }
                    }

                    if (empty($processed_items)) {
                        $error = 'Please add at least one valid item.';
                    } else {
                        // Calculate final amounts
                        $discount_amount = ($subtotal * $discount_percentage) / 100;
                        $taxable_amount = $subtotal - $discount_amount;
                        $tax_amount = ($taxable_amount * $tax_percentage) / 100;
                        $total_amount = $taxable_amount + $tax_amount;

                        // Generate invoice number
                        $invoices = $db->select('invoices');
                        $invoice_number = 'INV-' . date('Y') . '-' . str_pad(count($invoices) + 1, 4, '0', STR_PAD_LEFT);

                        // Create invoice data
                        $invoice_data = [
                            'id' => count($invoices) + 1,
                            'invoice_number' => $invoice_number,
                            'invoice_type' => $invoice_type,
                            'customer_id' => $customer_id,
                            'customer_name' => $customer['full_name'],
                            'customer_email' => $customer['email'],
                            'customer_phone' => $customer['phone'],
                            'customer_address' => $customer['address'],
                            'invoice_date' => $invoice_date,
                            'due_date' => $due_date,
                            'items' => $processed_items,
                            'subtotal' => $subtotal,
                            'discount_percentage' => $discount_percentage,
                            'discount_amount' => $discount_amount,
                            'tax_percentage' => $tax_percentage,
                            'tax_amount' => $tax_amount,
                            'total_amount' => $total_amount,
                            'notes' => $notes,
                            'status' => 'pending',
                            'generated_by' => $currentUser['id'],
                            'generated_by_name' => $currentUser['full_name'],
                            'created_at' => date('Y-m-d H:i:s')
                        ];

                        // Save invoice
                        if ($db->insert('invoices', $invoice_data)) {
                            $success = 'Invoice generated successfully!';
                            $invoice_generated = true;
                        } else {
                            $error = 'Failed to generate invoice. Please try again.';
                        }
                    }
                }
            } catch(Exception $e) {
                $error = 'An error occurred while generating the invoice.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1><i class="fas fa-file-invoice-dollar me-2 text-primary"></i>Generate Invoice</h1>
                    <p class="text-muted">Create professional invoices for services and donations</p>
                </div>
                <div>
                    <a href="financial-dashboard.php" class="btn btn-outline-secondary">
                        <i class="fas fa-chart-bar me-2"></i>Dashboard
                    </a>
                </div>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (!$invoice_generated): ?>
            <!-- Invoice Generation Form -->
            <div class="card shadow-lg">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-plus-circle me-2"></i>New Invoice</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="" id="invoiceForm">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                        
                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="invoice_type" class="form-label">Invoice Type *</label>
                                <select class="form-select" id="invoice_type" name="invoice_type" required>
                                    <option value="">Select Type</option>
                                    <option value="service">Service Invoice</option>
                                    <option value="donation">Donation Invoice</option>
                                    <option value="membership">Membership Invoice</option>
                                    <option value="event">Event Invoice</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="customer_id" class="form-label">Customer *</label>
                                <select class="form-select" id="customer_id" name="customer_id" required>
                                    <option value="">Select Customer</option>
                                    <?php foreach ($users as $user): ?>
                                        <option value="<?php echo $user['id']; ?>">
                                            <?php echo htmlspecialchars($user['full_name'] . ' (' . $user['email'] . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="invoice_date" class="form-label">Invoice Date *</label>
                                <input type="date" class="form-control" id="invoice_date" name="invoice_date" 
                                       value="<?php echo date('Y-m-d'); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="due_date" class="form-label">Due Date</label>
                                <input type="date" class="form-control" id="due_date" name="due_date" 
                                       value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>">
                            </div>
                        </div>

                        <!-- Invoice Items -->
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5>Invoice Items</h5>
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="addInvoiceItem()">
                                    <i class="fas fa-plus me-1"></i>Add Item
                                </button>
                            </div>
                            
                            <div class="table-responsive">
                                <table class="table table-bordered" id="itemsTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="40%">Description</th>
                                            <th width="15%">Quantity</th>
                                            <th width="20%">Rate (₹)</th>
                                            <th width="20%">Amount (₹)</th>
                                            <th width="5%">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody id="itemsTableBody">
                                        <tr>
                                            <td>
                                                <input type="text" class="form-control" name="items[0][description]" 
                                                       placeholder="Item description" required>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control quantity" name="items[0][quantity]" 
                                                       value="1" min="0.01" step="0.01" required>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control rate" name="items[0][rate]" 
                                                       min="0.01" step="0.01" required>
                                            </td>
                                            <td>
                                                <input type="number" class="form-control amount" readonly>
                                            </td>
                                            <td>
                                                <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeInvoiceItem(this)">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Totals -->
                        <div class="row mb-4">
                            <div class="col-md-8"></div>
                            <div class="col-md-4">
                                <div class="card">
                                    <div class="card-body">
                                        <div class="row mb-2">
                                            <div class="col-6">Subtotal:</div>
                                            <div class="col-6 text-end">₹<span id="subtotalAmount">0.00</span></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <label for="discount_percentage" class="form-label">Discount (%):</label>
                                                <input type="number" class="form-control form-control-sm" 
                                                       id="discount_percentage" name="discount_percentage" 
                                                       value="0" min="0" max="100" step="0.01">
                                            </div>
                                            <div class="col-6 text-end pt-4">₹<span id="discountAmount">0.00</span></div>
                                        </div>
                                        <div class="row mb-2">
                                            <div class="col-6">
                                                <label for="tax_percentage" class="form-label">Tax (%):</label>
                                                <input type="number" class="form-control form-control-sm" 
                                                       id="tax_percentage" name="tax_percentage" 
                                                       value="18" min="0" max="100" step="0.01">
                                            </div>
                                            <div class="col-6 text-end pt-4">₹<span id="taxAmount">0.00</span></div>
                                        </div>
                                        <hr>
                                        <div class="row">
                                            <div class="col-6"><strong>Total:</strong></div>
                                            <div class="col-6 text-end"><strong>₹<span id="totalAmount">0.00</span></strong></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="notes" class="form-label">Notes</label>
                            <textarea class="form-control" id="notes" name="notes" rows="3" 
                                      placeholder="Additional notes or terms..."></textarea>
                        </div>

                        <div class="text-end">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fas fa-file-invoice me-2"></i>Generate Invoice
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            <?php else: ?>
            <!-- Invoice Preview -->
            <div class="card shadow-lg">
                <div class="card-header bg-success text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fas fa-file-invoice me-2"></i>Invoice Generated</h5>
                    <div>
                        <button onclick="printInvoice()" class="btn btn-light btn-sm me-2">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                        <button onclick="downloadInvoicePDF()" class="btn btn-light btn-sm">
                            <i class="fas fa-download me-1"></i>Download PDF
                        </button>
                    </div>
                </div>
                <div class="card-body" id="invoicePreview">
                    <!-- Invoice content will be displayed here -->
                    <div class="invoice-header text-center mb-4">
                        <h2 class="text-primary">GSB Community</h2>
                        <p class="text-muted">Gowda Saraswat Brahmin Community Center</p>
                        <hr>
                    </div>
                    
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5>Invoice Details</h5>
                            <p><strong>Invoice #:</strong> <?php echo $invoice_data['invoice_number']; ?></p>
                            <p><strong>Type:</strong> <?php echo ucfirst($invoice_data['invoice_type']); ?></p>
                            <p><strong>Date:</strong> <?php echo date('d/m/Y', strtotime($invoice_data['invoice_date'])); ?></p>
                            <?php if ($invoice_data['due_date']): ?>
                            <p><strong>Due Date:</strong> <?php echo date('d/m/Y', strtotime($invoice_data['due_date'])); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6">
                            <h5>Bill To</h5>
                            <p><strong><?php echo htmlspecialchars($invoice_data['customer_name']); ?></strong></p>
                            <p><?php echo htmlspecialchars($invoice_data['customer_email']); ?></p>
                            <p><?php echo htmlspecialchars($invoice_data['customer_phone']); ?></p>
                            <p><?php echo htmlspecialchars($invoice_data['customer_address']); ?></p>
                        </div>
                    </div>

                    <div class="table-responsive mb-4">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th>Description</th>
                                    <th class="text-center">Quantity</th>
                                    <th class="text-end">Rate (₹)</th>
                                    <th class="text-end">Amount (₹)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($invoice_data['items'] as $item): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($item['description']); ?></td>
                                    <td class="text-center"><?php echo number_format($item['quantity'], 2); ?></td>
                                    <td class="text-end"><?php echo number_format($item['rate'], 2); ?></td>
                                    <td class="text-end"><?php echo number_format($item['amount'], 2); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <?php if ($invoice_data['notes']): ?>
                            <div>
                                <h6>Notes:</h6>
                                <p><?php echo nl2br(htmlspecialchars($invoice_data['notes'])); ?></p>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-4">
                            <table class="table table-sm">
                                <tr>
                                    <td>Subtotal:</td>
                                    <td class="text-end">₹<?php echo number_format($invoice_data['subtotal'], 2); ?></td>
                                </tr>
                                <?php if ($invoice_data['discount_amount'] > 0): ?>
                                <tr>
                                    <td>Discount (<?php echo $invoice_data['discount_percentage']; ?>%):</td>
                                    <td class="text-end">-₹<?php echo number_format($invoice_data['discount_amount'], 2); ?></td>
                                </tr>
                                <?php endif; ?>
                                <tr>
                                    <td>Tax (<?php echo $invoice_data['tax_percentage']; ?>%):</td>
                                    <td class="text-end">₹<?php echo number_format($invoice_data['tax_amount'], 2); ?></td>
                                </tr>
                                <tr class="table-primary">
                                    <td><strong>Total:</strong></td>
                                    <td class="text-end"><strong>₹<?php echo number_format($invoice_data['total_amount'], 2); ?></strong></td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <div class="text-center mt-4">
                        <p class="text-muted">Generated by: <?php echo htmlspecialchars($invoice_data['generated_by_name']); ?> on <?php echo date('d/m/Y H:i', strtotime($invoice_data['created_at'])); ?></p>
                    </div>
                </div>
                <div class="card-footer text-center">
                    <a href="generate-invoice.php" class="btn btn-primary">
                        <i class="fas fa-plus me-2"></i>Generate Another Invoice
                    </a>
                    <a href="financial-dashboard.php" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-chart-bar me-2"></i>View Dashboard
                    </a>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
let itemCounter = 1;

function addInvoiceItem() {
    const tbody = document.getElementById('itemsTableBody');
    const newRow = document.createElement('tr');
    newRow.innerHTML = `
        <td>
            <input type="text" class="form-control" name="items[${itemCounter}][description]" 
                   placeholder="Item description" required>
        </td>
        <td>
            <input type="number" class="form-control quantity" name="items[${itemCounter}][quantity]" 
                   value="1" min="0.01" step="0.01" required>
        </td>
        <td>
            <input type="number" class="form-control rate" name="items[${itemCounter}][rate]" 
                   min="0.01" step="0.01" required>
        </td>
        <td>
            <input type="number" class="form-control amount" readonly>
        </td>
        <td>
            <button type="button" class="btn btn-outline-danger btn-sm" onclick="removeInvoiceItem(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(newRow);
    itemCounter++;
    
    // Add event listeners to new inputs
    const quantityInput = newRow.querySelector('.quantity');
    const rateInput = newRow.querySelector('.rate');
    quantityInput.addEventListener('input', calculateRowAmount);
    rateInput.addEventListener('input', calculateRowAmount);
}

function removeInvoiceItem(button) {
    const tbody = document.getElementById('itemsTableBody');
    if (tbody.children.length > 1) {
        button.closest('tr').remove();
        calculateTotals();
    }
}

function calculateRowAmount(event) {
    const row = event.target.closest('tr');
    const quantity = parseFloat(row.querySelector('.quantity').value) || 0;
    const rate = parseFloat(row.querySelector('.rate').value) || 0;
    const amount = quantity * rate;
    row.querySelector('.amount').value = amount.toFixed(2);
    calculateTotals();
}

function calculateTotals() {
    let subtotal = 0;
    document.querySelectorAll('.amount').forEach(input => {
        subtotal += parseFloat(input.value) || 0;
    });
    
    const discountPercentage = parseFloat(document.getElementById('discount_percentage').value) || 0;
    const taxPercentage = parseFloat(document.getElementById('tax_percentage').value) || 0;
    
    const discountAmount = (subtotal * discountPercentage) / 100;
    const taxableAmount = subtotal - discountAmount;
    const taxAmount = (taxableAmount * taxPercentage) / 100;
    const totalAmount = taxableAmount + taxAmount;
    
    document.getElementById('subtotalAmount').textContent = subtotal.toFixed(2);
    document.getElementById('discountAmount').textContent = discountAmount.toFixed(2);
    document.getElementById('taxAmount').textContent = taxAmount.toFixed(2);
    document.getElementById('totalAmount').textContent = totalAmount.toFixed(2);
}

function printInvoice() {
    const printContent = document.getElementById('invoicePreview').innerHTML;
    const originalContent = document.body.innerHTML;
    document.body.innerHTML = printContent;
    window.print();
    document.body.innerHTML = originalContent;
    location.reload();
}

function downloadInvoicePDF() {
    // This would integrate with a PDF generation library
    alert('PDF download functionality will be implemented with a PDF library.');
}

// Add event listeners when page loads
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.quantity, .rate').forEach(input => {
        input.addEventListener('input', calculateRowAmount);
    });
    
    document.getElementById('discount_percentage').addEventListener('input', calculateTotals);
    document.getElementById('tax_percentage').addEventListener('input', calculateTotals);
    
    // Calculate initial totals
    calculateTotals();
});
</script>

<?php include 'includes/footer.php'; ?>