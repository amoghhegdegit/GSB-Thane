<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Membership';

$error = '';
$success = '';

// Get membership plans
try {
    $db = new Database();
    $allPlans = $db->select('membership_plans');
    $membership_plans = array_filter($allPlans, function($plan) {
        return !isset($plan['is_active']) || $plan['is_active'] == 1;
    });
    
    // Sort by price ASC
    usort($membership_plans, function($a, $b) {
        return $a['price'] - $b['price'];
    });
} catch(Exception $e) {
    $membership_plans = [];
}

// Get user's current membership if logged in
$current_membership = null;
if (isLoggedIn()) {
    try {
        $db = new Database();
        $memberships = $db->select('memberships');
        $membershipPlans = $db->select('membership_plans');
        
        $activeMemberships = array_filter($memberships, function($m) {
            return $m['user_id'] == $_SESSION['user_id'] && 
                   $m['status'] == 'active' && 
                   strtotime($m['end_date']) >= strtotime(date('Y-m-d'));
        });
        
        if (!empty($activeMemberships)) {
            // Sort by end_date DESC and get the first one
            usort($activeMemberships, function($a, $b) {
                return strtotime($b['end_date']) - strtotime($a['end_date']);
            });
            
            $current_membership = $activeMemberships[0];
            
            // Add plan details
            foreach ($membershipPlans as $plan) {
                if ($plan['id'] == $current_membership['plan_id']) {
                    $current_membership['plan_name'] = $plan['name'];
                    $current_membership['price'] = $plan['price'];
                    $current_membership['duration_months'] = $plan['duration_months'];
                    break;
                }
            }
        }
    } catch(Exception $e) {
        $current_membership = null;
    }
}

// Handle membership registration
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!isLoggedIn()) {
        $error = 'Please login to register for membership.';
    } elseif (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $plan_id = (int)$_POST['plan_id'];
        $payment_method = sanitizeInput($_POST['payment_method']);

        // Validation
        if (empty($plan_id) || empty($payment_method)) {
            $error = 'Please select a membership plan and payment method.';
        } else {
            try {
                $db = new Database();
                
                // Get plan details
                $plan = $db->selectOne('membership_plans', ['id' => $plan_id]);

                if (!$plan) {
                    $error = 'Invalid membership plan selected.';
                } else {
                    // Check if user already has active membership
                    if ($current_membership) {
                        $error = 'You already have an active membership. Please wait for it to expire before purchasing a new one.';
                    } else {
                        // Calculate dates
                        $start_date = date('Y-m-d');
                        $end_date = date('Y-m-d', strtotime("+{$plan['duration_months']} months"));

                        // Generate new membership ID
                        $memberships = $db->select('memberships');
                        $newId = 1;
                        foreach ($memberships as $membership) {
                            if ($membership['id'] >= $newId) {
                                $newId = $membership['id'] + 1;
                            }
                        }

                        // Create membership
                        $newMembership = [
                            'id' => $newId,
                            'user_id' => $_SESSION['user_id'],
                            'plan_id' => $plan_id,
                            'start_date' => $start_date,
                            'end_date' => $end_date,
                            'amount_paid' => $plan['price'],
                            'payment_method' => $payment_method,
                            'status' => 'active',
                            'created_at' => date('Y-m-d H:i:s')
                        ];
                        
                        if ($db->save('memberships', $memberships)) {
                            $membership_id = $newId;
                            $success = "Membership registered successfully! Membership ID: #$membership_id. Your membership is valid until " . date('M j, Y', strtotime($end_date)) . ".";
                            
                            // Refresh current membership
                            $current_membership = $db->selectOne('memberships', ['id' => $membership_id]);
                            if ($current_membership) {
                                // Add plan details
                                $membershipPlans = $db->select('membership_plans');
                                foreach ($membershipPlans as $planData) {
                                    if ($planData['id'] == $current_membership['plan_id']) {
                                        $current_membership['plan_name'] = $planData['name'];
                                        $current_membership['price'] = $planData['price'];
                                        $current_membership['duration_months'] = $planData['duration_months'];
                                        break;
                                    }
                                }
                            }
                        } else {
                            $error = 'Failed to register membership. Please try again.';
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
        <div class="col-12 text-center">
            <h1><i class="fas fa-users me-2 text-primary-custom"></i>GSB Community Membership</h1>
            <p class="lead text-muted">Join our community and enjoy exclusive benefits</p>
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

    <!-- Current Membership Status -->
    <?php if (isLoggedIn()): ?>
        <div class="row mb-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="fas fa-id-card me-2"></i>Your Membership Status</h5>
                    </div>
                    <div class="card-body">
                        <?php if ($current_membership): ?>
                            <div class="row align-items-center">
                                <div class="col-md-8">
                                    <h6 class="text-success mb-1">
                                        <i class="fas fa-check-circle me-2"></i>Active Membership
                                    </h6>
                                    <p class="mb-1">
                                        <strong>Plan:</strong> <?php echo htmlspecialchars($current_membership['plan_name']); ?>
                                    </p>
                                    <p class="mb-1">
                                        <strong>Valid Until:</strong> <?php echo date('M j, Y', strtotime($current_membership['end_date'])); ?>
                                    </p>
                                    <p class="mb-0">
                                        <strong>Membership ID:</strong> #<?php echo $current_membership['id']; ?>
                                    </p>
                                </div>
                                <div class="col-md-4 text-md-end">
                                    <span class="badge bg-success fs-6 px-3 py-2">
                                        <?php 
                                        $days_left = ceil((strtotime($current_membership['end_date']) - time()) / (60 * 60 * 24));
                                        echo $days_left . ' days left';
                                        ?>
                                    </span>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="text-center">
                                <i class="fas fa-user-times fa-2x text-muted mb-3"></i>
                                <h6 class="text-muted">No Active Membership</h6>
                                <p class="text-muted mb-3">Join our community to access exclusive benefits and services.</p>
                                <a href="#membership-plans" class="btn btn-primary">
                                    <i class="fas fa-arrow-down me-2"></i>Choose a Plan
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Membership Benefits -->
    <div class="row mb-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0"><i class="fas fa-star me-2"></i>Membership Benefits</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Priority Booking</h6>
                                    <p class="text-muted mb-0">Get priority access to pooja and seva bookings</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Exclusive Events</h6>
                                    <p class="text-muted mb-0">Access to members-only events and celebrations</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Community Forum</h6>
                                    <p class="text-muted mb-0">Enhanced participation in community discussions</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Newsletter & Updates</h6>
                                    <p class="text-muted mb-0">Regular updates about community activities</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Discounted Services</h6>
                                    <p class="text-muted mb-0">Special discounts on various services</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="d-flex align-items-start">
                                <i class="fas fa-check-circle text-success me-3 mt-1"></i>
                                <div>
                                    <h6>Cultural Programs</h6>
                                    <p class="text-muted mb-0">Participate in cultural and educational programs</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Membership Plans -->
    <div class="row mb-5" id="membership-plans">
        <div class="col-12">
            <h2 class="text-center mb-4">Choose Your Membership Plan</h2>
            <div class="row justify-content-center">
                <?php foreach ($membership_plans as $plan): ?>
                    <div class="col-lg-4 col-md-6 mb-4">
                        <div class="card membership-card h-100 <?php echo $plan['name'] == 'Premium' ? 'border-primary' : ''; ?>">
                            <?php if ($plan['name'] == 'Premium'): ?>
                                <div class="card-header bg-primary text-white text-center">
                                    <i class="fas fa-crown me-2"></i>Most Popular
                                </div>
                            <?php endif; ?>
                            <div class="card-body text-center">
                                <h4 class="card-title"><?php echo htmlspecialchars($plan['name']); ?></h4>
                                <div class="price-display mb-3">
                                    <span class="price">₹<?php echo number_format($plan['price'], 0); ?></span>
                                    <span class="period">/ <?php echo $plan['duration_months']; ?> months</span>
                                </div>
                                <p class="card-text text-muted">
                                    <?php echo htmlspecialchars($plan['description']); ?>
                                </p>
                                
                                <!-- Plan Features -->
                                <ul class="list-unstyled text-start mb-4">
                                    <?php
                                    // Use benefits field and split by comma if it exists
                                    if (isset($plan['benefits']) && !empty($plan['benefits'])):
                                        $features = array_map('trim', explode(',', $plan['benefits']));
                                        foreach ($features as $feature):
                                    ?>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            <?php echo htmlspecialchars($feature); ?>
                                        </li>
                                    <?php 
                                        endforeach;
                                    else:
                                    ?>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            All basic membership benefits
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            Priority support
                                        </li>
                                        <li class="mb-2">
                                            <i class="fas fa-check text-success me-2"></i>
                                            Exclusive events access
                                        </li>
                                    <?php endif; ?>
                                </ul>

                                <?php if (isLoggedIn()): ?>
                                    <?php if ($current_membership): ?>
                                        <button class="btn btn-outline-secondary" disabled>
                                            <i class="fas fa-check me-2"></i>Already a Member
                                        </button>
                                    <?php else: ?>
                                        <button class="btn btn-<?php echo $plan['name'] == 'Premium' ? 'primary' : 'outline-primary'; ?> select-plan-btn" 
                                                data-plan-id="<?php echo $plan['id']; ?>"
                                                data-plan-name="<?php echo htmlspecialchars($plan['name']); ?>"
                                                data-plan-price="<?php echo $plan['price']; ?>"
                                                data-plan-duration="<?php echo $plan['duration_months']; ?>">
                                            <i class="fas fa-user-plus me-2"></i>Select Plan
                                        </button>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <a href="login.php?redirect=membership.php" class="btn btn-outline-primary">
                                        <i class="fas fa-sign-in-alt me-2"></i>Login to Join
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Membership Registration Form -->
    <?php if (isLoggedIn() && !$current_membership): ?>
        <div class="row justify-content-center">
            <div class="col-lg-6">
                <div class="card" id="membership-form" style="display: none;">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0"><i class="fas fa-user-plus me-2"></i>Complete Your Membership</h5>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <input type="hidden" name="plan_id" id="selected_plan_id">

                            <div class="mb-3">
                                <label class="form-label">Selected Plan</label>
                                <div class="alert alert-info" id="selected_plan_info">
                                    <i class="fas fa-info-circle me-2"></i>Please select a plan above
                                </div>
                            </div>

                            <div class="mb-3">
                                <label for="payment_method" class="form-label">Payment Method *</label>
                                <select class="form-select" id="payment_method" name="payment_method" required>
                                    <option value="">Select Payment Method</option>
                                    <option value="cash">Cash Payment</option>
                                    <option value="bank_transfer">Bank Transfer</option>
                                    <option value="upi">UPI Payment</option>
                                    <option value="cheque">Cheque</option>
                                </select>
                            </div>

                            <div class="alert alert-warning">
                                <i class="fas fa-info-circle me-2"></i>
                                <strong>Payment Instructions:</strong><br>
                                Please complete the payment using your selected method and bring the receipt to the temple office for verification.
                            </div>

                            <div class="d-grid">
                                <button type="submit" class="btn btn-success">
                                    <i class="fas fa-credit-card me-2"></i>Register Membership
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Contact Information -->
    <div class="row mt-5">
        <div class="col-12">
            <div class="card">
                <div class="card-header bg-dark text-white">
                    <h5 class="mb-0"><i class="fas fa-phone me-2"></i>Need Help?</h5>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Contact Us</h6>
                            <p class="mb-1"><i class="fas fa-phone me-2"></i>+91 98765 43210</p>
                            <p class="mb-1"><i class="fas fa-envelope me-2"></i>membership@gsbtemple.org</p>
                            <p class="mb-0"><i class="fas fa-clock me-2"></i>Office Hours: 9:00 AM - 6:00 PM</p>
                        </div>
                        <div class="col-md-6">
                            <h6>Visit Us</h6>
                            <p class="mb-0">
                                <i class="fas fa-map-marker-alt me-2"></i>
                                GSB Temple<br>
                                123 Temple Street<br>
                                City, State - 123456
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const selectPlanBtns = document.querySelectorAll('.select-plan-btn');
    const membershipForm = document.getElementById('membership-form');
    const selectedPlanInfo = document.getElementById('selected_plan_info');
    const selectedPlanId = document.getElementById('selected_plan_id');

    selectPlanBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const planId = this.dataset.planId;
            const planName = this.dataset.planName;
            const planPrice = parseFloat(this.dataset.planPrice);
            const planDuration = this.dataset.planDuration;

            // Update form
            selectedPlanId.value = planId;
            selectedPlanInfo.innerHTML = `
                <strong>${planName} Membership</strong><br>
                <small>Price: ₹${planPrice.toFixed(2)} for ${planDuration} months</small>
            `;
            selectedPlanInfo.className = 'alert alert-success';

            // Show form
            membershipForm.style.display = 'block';

            // Highlight selected plan
            document.querySelectorAll('.membership-card').forEach(card => {
                card.classList.remove('border-success');
            });
            this.closest('.membership-card').classList.add('border-success');

            // Scroll to form
            membershipForm.scrollIntoView({ behavior: 'smooth' });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>