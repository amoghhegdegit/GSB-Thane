<?php
session_start();
require_once 'config/database.php';

// Check if user is logged in and has required permissions
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Check if user has permission to access financial dashboard
$userRole = getUserRole($_SESSION['user_id']);
if (!in_array($userRole, ['admin', 'moderator', 'cashier'])) {
    header('Location: index.php');
    exit();
}

// Load invoices and receipts
$invoices = [];
$receipts = [];

$invoices_file = 'data/invoices.json';
if (file_exists($invoices_file)) {
    $invoices = json_decode(file_get_contents($invoices_file), true) ?: [];
}

$receipts_file = 'data/receipts.json';
if (file_exists($receipts_file)) {
    $receipts = json_decode(file_get_contents($receipts_file), true) ?: [];
}

// Sort by date (newest first)
usort($invoices, function($a, $b) {
    return strtotime($b['generated_at']) - strtotime($a['generated_at']);
});

usort($receipts, function($a, $b) {
    return strtotime($b['generated_at']) - strtotime($a['generated_at']);
});

// Calculate statistics
$total_invoices = count($invoices);
$total_receipts = count($receipts);
$total_invoice_amount = array_sum(array_column($invoices, 'total'));
$total_receipt_amount = array_sum(array_column($receipts, 'amount'));

// Filter by search and date range
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';
$type_filter = $_GET['type'] ?? 'all';

function filterData($data, $search, $date_from, $date_to, $id_field, $name_field) {
    return array_filter($data, function($item) use ($search, $date_from, $date_to, $id_field, $name_field) {
        // Search filter
        if ($search && 
            stripos($item[$id_field], $search) === false && 
            stripos($item[$name_field], $search) === false) {
            return false;
        }
        
        // Date filter
        $item_date = date('Y-m-d', strtotime($item['generated_at']));
        if ($date_from && $item_date < $date_from) return false;
        if ($date_to && $item_date > $date_to) return false;
        
        return true;
    });
}

$filtered_invoices = filterData($invoices, $search, $date_from, $date_to, 'invoice_id', 'customer_name');
$filtered_receipts = filterData($receipts, $search, $date_from, $date_to, 'receipt_id', 'devotee_name');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Financial Dashboard - GSB Community</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="style.css" rel="stylesheet">
    <style>
        .dashboard-card {
            background: var(--card-bg);
            border-radius: 15px;
            box-shadow: var(--shadow-color);
            padding: 1.5rem;
            margin-bottom: 1.5rem;
            transition: transform 0.3s ease;
        }
        
        .dashboard-card:hover {
            transform: translateY(-2px);
        }
        
        .stat-card {
            text-align: center;
            border-left: 4px solid;
        }
        
        .stat-card.invoices {
            border-left-color: #007bff;
        }
        
        .stat-card.receipts {
            border-left-color: #28a745;
        }
        
        .stat-card.revenue {
            border-left-color: #ffc107;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-muted);
            font-size: 0.9rem;
        }
        
        .filter-section {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: var(--shadow-color);
        }
        
        .table-container {
            background: var(--card-bg);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: var(--shadow-color);
        }
        
        .table {
            color: var(--text-color);
        }
        
        .table th {
            background: var(--table-header-bg, #f8f9fa);
            color: var(--text-color);
            border-color: var(--border-color);
        }
        
        .table td {
            border-color: var(--border-color);
        }
        
        .badge-status {
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
        }
        
        .badge-active {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-paid {
            background: #d1ecf1;
            color: #0c5460;
        }
        
        .badge-pending {
            background: #fff3cd;
            color: #856404;
        }
        
        .action-buttons .btn {
            margin-right: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .nav-tabs .nav-link {
            color: var(--text-color);
            border-color: var(--border-color);
        }
        
        .nav-tabs .nav-link.active {
            background: var(--card-bg);
            border-color: var(--border-color);
            color: var(--primary-color);
        }
        
        .tab-content {
            margin-top: 1rem;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>

    <div class="container mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="fas fa-chart-line me-2"></i>Financial Dashboard</h2>
                    <div class="btn-group">
                        <a href="generate-invoice.php" class="btn btn-primary">
                            <i class="fas fa-file-invoice me-1"></i>New Invoice
                        </a>
                        <a href="generate-receipt.php" class="btn btn-success">
                            <i class="fas fa-receipt me-1"></i>New Receipt
                        </a>
                    </div>
                </div>

                <!-- Statistics Cards -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="dashboard-card stat-card invoices">
                            <div class="stat-number text-primary"><?php echo $total_invoices; ?></div>
                            <div class="stat-label">Total Invoices</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card stat-card receipts">
                            <div class="stat-number text-success"><?php echo $total_receipts; ?></div>
                            <div class="stat-label">Total Receipts</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card stat-card revenue">
                            <div class="stat-number text-warning">₹<?php echo number_format($total_invoice_amount, 0); ?></div>
                            <div class="stat-label">Invoice Revenue</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="dashboard-card stat-card revenue">
                            <div class="stat-number text-warning">₹<?php echo number_format($total_receipt_amount, 0); ?></div>
                            <div class="stat-label">Receipt Revenue</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-section">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label for="search" class="form-label">Search</label>
                            <input type="text" class="form-control" id="search" name="search" 
                                   placeholder="ID, Name..." value="<?php echo htmlspecialchars($search); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="date_from" class="form-label">From Date</label>
                            <input type="date" class="form-control" id="date_from" name="date_from" 
                                   value="<?php echo htmlspecialchars($date_from); ?>">
                        </div>
                        <div class="col-md-3">
                            <label for="date_to" class="form-label">To Date</label>
                            <input type="date" class="form-control" id="date_to" name="date_to" 
                                   value="<?php echo htmlspecialchars($date_to); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">&nbsp;</label>
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-search me-1"></i>Filter
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- Tabs for Invoices and Receipts -->
                <ul class="nav nav-tabs" id="financialTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="invoices-tab" data-bs-toggle="tab" 
                                data-bs-target="#invoices" type="button" role="tab">
                            <i class="fas fa-file-invoice me-1"></i>Invoices (<?php echo count($filtered_invoices); ?>)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="receipts-tab" data-bs-toggle="tab" 
                                data-bs-target="#receipts" type="button" role="tab">
                            <i class="fas fa-receipt me-1"></i>Receipts (<?php echo count($filtered_receipts); ?>)
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="financialTabsContent">
                    <!-- Invoices Tab -->
                    <div class="tab-pane fade show active" id="invoices" role="tabpanel">
                        <div class="table-container">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Invoice ID</th>
                                            <th>Customer</th>
                                            <th>Amount</th>
                                            <th>Payment Status</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($filtered_invoices)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No invoices found</p>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($filtered_invoices as $invoice): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($invoice['invoice_id']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($invoice['customer_name']); ?>
                                                <?php if (!empty($invoice['customer_phone'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($invoice['customer_phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong>₹<?php echo number_format($invoice['total'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <span class="badge-status badge-<?php echo $invoice['payment_status']; ?>">
                                                    <?php echo ucfirst($invoice['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($invoice['generated_at'])); ?>
                                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($invoice['generated_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="generate-pdf.php?type=invoice&id=<?php echo urlencode($invoice['invoice_id']); ?>" 
                                                       class="btn btn-sm btn-outline-primary" target="_blank">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            onclick="viewDetails('invoice', '<?php echo htmlspecialchars($invoice['invoice_id']); ?>')">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <!-- Receipts Tab -->
                    <div class="tab-pane fade" id="receipts" role="tabpanel">
                        <div class="table-container">
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Receipt ID</th>
                                            <th>Devotee</th>
                                            <th>Pooja Type</th>
                                            <th>Amount</th>
                                            <th>Date</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($filtered_receipts)): ?>
                                        <tr>
                                            <td colspan="6" class="text-center py-4">
                                                <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                                <p class="text-muted">No receipts found</p>
                                            </td>
                                        </tr>
                                        <?php else: ?>
                                        <?php foreach ($filtered_receipts as $receipt): ?>
                                        <tr>
                                            <td>
                                                <strong><?php echo htmlspecialchars($receipt['receipt_id']); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($receipt['devotee_name']); ?>
                                                <?php if (!empty($receipt['devotee_phone'])): ?>
                                                <br><small class="text-muted"><?php echo htmlspecialchars($receipt['devotee_phone']); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo htmlspecialchars($receipt['pooja_type']); ?>
                                                <?php if (!empty($receipt['pooja_date'])): ?>
                                                <br><small class="text-muted"><?php echo date('M j, Y', strtotime($receipt['pooja_date'])); ?></small>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <strong>₹<?php echo number_format($receipt['amount'], 2); ?></strong>
                                            </td>
                                            <td>
                                                <?php echo date('M j, Y', strtotime($receipt['generated_at'])); ?>
                                                <br><small class="text-muted"><?php echo date('g:i A', strtotime($receipt['generated_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <a href="generate-pdf.php?type=receipt&id=<?php echo urlencode($receipt['receipt_id']); ?>" 
                                                       class="btn btn-sm btn-outline-primary" target="_blank">
                                                        <i class="fas fa-file-pdf"></i> PDF
                                                    </a>
                                                    <button class="btn btn-sm btn-outline-info" 
                                                            onclick="viewDetails('receipt', '<?php echo htmlspecialchars($receipt['receipt_id']); ?>')">
                                                        <i class="fas fa-eye"></i> View
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Details Modal -->
    <div class="modal fade" id="detailsModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="detailsModalTitle">Document Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="detailsModalBody">
                    <!-- Content will be loaded here -->
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="script.js"></script>
    <script>
        function viewDetails(type, id) {
            const modal = new bootstrap.Modal(document.getElementById('detailsModal'));
            const title = document.getElementById('detailsModalTitle');
            const body = document.getElementById('detailsModalBody');
            
            title.textContent = `${type.charAt(0).toUpperCase() + type.slice(1)} Details - ${id}`;
            body.innerHTML = '<div class="text-center"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
            
            modal.show();
            
            // Load details via AJAX (you can implement this endpoint)
            fetch(`get-details.php?type=${type}&id=${encodeURIComponent(id)}`)
                .then(response => response.text())
                .then(html => {
                    body.innerHTML = html;
                })
                .catch(error => {
                    body.innerHTML = '<div class="alert alert-danger">Error loading details</div>';
                });
        }

        // Auto-refresh statistics every 30 seconds
        setInterval(function() {
            location.reload();
        }, 30000);
    </script>
</body>
</html>