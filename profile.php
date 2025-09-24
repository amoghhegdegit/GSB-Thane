<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'My Profile';

// Redirect if not logged in
if (!isLoggedIn()) {
    redirect('login.php?redirect=profile.php');
}

$error = '';
$success = '';

// Get user information
try {
    $db = new Database();
    $user = $db->selectOne('users', ['id' => $_SESSION['user_id']]);
    
    if (!$user) {
        redirect('logout.php');
    }
} catch(Exception $e) {
    redirect('logout.php');
}

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $full_name = sanitizeInput($_POST['full_name']);
        $email = sanitizeInput($_POST['email']);
        $phone = sanitizeInput($_POST['phone']);
        $address = sanitizeInput($_POST['address']);
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        // Validation
        if (empty($full_name) || empty($email)) {
            $error = 'Full name and email are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Please enter a valid email address.';
        } else {
            try {
                // Check if email is already taken by another user
                $users = $db->select('users', ['email' => $email]);
                $emailTaken = false;
                foreach ($users as $existingUser) {
                    if ($existingUser['id'] != $_SESSION['user_id']) {
                        $emailTaken = true;
                        break;
                    }
                }
                if ($emailTaken) {
                    $error = 'Email address is already taken.';
                } else {
                    $update_password = false;
                    $hashed_password = '';

                    // Check if password change is requested
                    if (!empty($current_password) || !empty($new_password) || !empty($confirm_password)) {
                        if (empty($current_password)) {
                            $error = 'Please enter your current password.';
                        } elseif (!password_verify($current_password, $user['password'])) {
                            $error = 'Current password is incorrect.';
                        } elseif (strlen($new_password) < 6) {
                            $error = 'New password must be at least 6 characters long.';
                        } elseif ($new_password !== $confirm_password) {
                            $error = 'New passwords do not match.';
                        } else {
                            $update_password = true;
                            $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                        }
                    }

                    if (empty($error)) {
                        // Update profile
                        $updateData = [
                            'full_name' => $full_name,
                            'email' => $email,
                            'phone' => $phone,
                            'address' => $address
                        ];
                        
                        if ($update_password) {
                            $updateData['password'] = $hashed_password;
                        }
                        
                        $db = new Database();
                        $result = $db->update('users', $updateData, ['id' => $_SESSION['user_id']]);

                        if ($result) {
                            $success = 'Profile updated successfully!';
                            // Refresh user data
                            $user = $db->selectOne('users', ['id' => $_SESSION['user_id']]);
                        } else {
                            $error = 'Failed to update profile. Please try again.';
                        }
                    }
                }
            } catch(Exception $e) {
                $error = 'Database error. Please try again later.';
            }
        }
    }
}

// Get user statistics
try {
    $db = new Database();
    
    // Get post count
    $posts = $db->select('posts');
    $post_count = count(array_filter($posts, function($post) {
        return $post['user_id'] == $_SESSION['user_id'];
    }));

    // Get comment count
    $comments = $db->select('comments');
    $comment_count = count(array_filter($comments, function($comment) {
        return $comment['user_id'] == $_SESSION['user_id'];
    }));

    // Get booking count
    $bookings = $db->select('bookings');
    $booking_count = count(array_filter($bookings, function($booking) {
        return $booking['user_id'] == $_SESSION['user_id'];
    }));

    // Get membership status
    $memberships = $db->select('memberships');
    $membershipPlans = $db->select('membership_plans');
    
    $membership = null;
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
        
        $membership = $activeMemberships[0];
        
        // Add plan name
        foreach ($membershipPlans as $plan) {
            if ($plan['id'] == $membership['plan_id']) {
                $membership['plan_name'] = $plan['name'];
                break;
            }
        }
    }

} catch(Exception $e) {
    $post_count = 0;
    $comment_count = 0;
    $booking_count = 0;
    $membership = null;
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h1><i class="fas fa-user me-2 text-primary-custom"></i>My Profile</h1>
            <p class="text-muted">Manage your account information and settings</p>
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

    <div class="row">
        <!-- Profile Information -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Profile Information</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" 
                                       value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                                <div class="form-text">Username cannot be changed</div>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="full_name" class="form-label">Full Name *</label>
                                <input type="text" class="form-control" id="full_name" name="full_name" 
                                       value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="email" class="form-label">Email Address *</label>
                                <input type="email" class="form-control" id="email" name="email" 
                                       value="<?php echo htmlspecialchars($user['email']); ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="phone" class="form-label">Phone Number</label>
                                <input type="tel" class="form-control" id="phone" name="phone" 
                                       value="<?php echo htmlspecialchars($user['phone']); ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="address" class="form-label">Address</label>
                            <textarea class="form-control" id="address" name="address" rows="3"><?php echo htmlspecialchars($user['address']); ?></textarea>
                        </div>

                        <hr>

                        <h6 class="mb-3">Change Password</h6>
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label for="current_password" class="form-label">Current Password</label>
                                <input type="password" class="form-control" id="current_password" name="current_password">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="new_password" class="form-label">New Password</label>
                                <input type="password" class="form-control" id="new_password" name="new_password">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label for="confirm_password" class="form-label">Confirm New Password</label>
                                <input type="password" class="form-control" id="confirm_password" name="confirm_password">
                            </div>
                        </div>
                        <div class="form-text mb-3">Leave password fields empty if you don't want to change your password</div>

                        <div class="d-flex justify-content-between">
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Home
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-2"></i>Update Profile
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Profile Stats & Info -->
        <div class="col-lg-4">
            <!-- User Stats -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-chart-bar me-2"></i>Your Activity</h6>
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <div class="stat-item">
                                <h4 class="text-primary"><?php echo $post_count; ?></h4>
                                <small class="text-muted">Posts</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <h4 class="text-success"><?php echo $comment_count; ?></h4>
                                <small class="text-muted">Comments</small>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="stat-item">
                                <h4 class="text-warning"><?php echo $booking_count; ?></h4>
                                <small class="text-muted">Bookings</small>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Membership Status -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-id-card me-2"></i>Membership Status</h6>
                </div>
                <div class="card-body">
                    <?php if ($membership): ?>
                        <div class="text-center">
                            <div class="mb-2">
                                <span class="badge bg-success fs-6 px-3 py-2">Active Member</span>
                            </div>
                            <h6><?php echo htmlspecialchars($membership['plan_name']); ?></h6>
                            <p class="mb-1">
                                <strong>Valid Until:</strong><br>
                                <?php echo date('M j, Y', strtotime($membership['end_date'])); ?>
                            </p>
                            <small class="text-muted">
                                <?php 
                                $days_left = ceil((strtotime($membership['end_date']) - time()) / (60 * 60 * 24));
                                echo $days_left . ' days remaining';
                                ?>
                            </small>
                        </div>
                    <?php else: ?>
                        <div class="text-center">
                            <i class="fas fa-user-times fa-2x text-muted mb-3"></i>
                            <p class="text-muted mb-3">No active membership</p>
                            <a href="membership.php" class="btn btn-primary btn-sm">
                                <i class="fas fa-plus me-2"></i>Join Now
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Account Info -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Account Information</h6>
                </div>
                <div class="card-body">
                    <div class="mb-2">
                        <strong>Member Since:</strong><br>
                        <small><?php echo date('M j, Y', strtotime($user['created_at'])); ?></small>
                    </div>
                    <div class="mb-2">
                        <strong>Last Login:</strong><br>
                        <small><?php echo timeAgo($user['last_login']); ?></small>
                    </div>
                    <div class="mb-2">
                        <strong>Account Status:</strong><br>
                        <span class="badge bg-success">Active</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-bolt me-2"></i>Quick Actions</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex flex-wrap gap-2">
                        <a href="my-bookings.php" class="btn btn-outline-primary btn-sm">
                            <i class="fas fa-calendar-check me-2"></i>My Bookings
                        </a>
                        <a href="forum.php?user=<?php echo $_SESSION['user_id']; ?>" class="btn btn-outline-success btn-sm">
                            <i class="fas fa-comments me-2"></i>My Posts
                        </a>
                        <a href="create-post.php" class="btn btn-outline-info btn-sm">
                            <i class="fas fa-plus me-2"></i>Create Post
                        </a>
                        <a href="bookings.php" class="btn btn-outline-warning btn-sm">
                            <i class="fas fa-calendar-plus me-2"></i>Book Service
                        </a>
                        <?php if (!$membership): ?>
                            <a href="membership.php" class="btn btn-outline-secondary btn-sm">
                                <i class="fas fa-users me-2"></i>Join Membership
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.stat-item {
    padding: 10px 0;
}

.stat-item h4 {
    margin-bottom: 5px;
    font-weight: bold;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const passwordFields = ['current_password', 'new_password', 'confirm_password'];
    
    passwordFields.forEach(fieldId => {
        document.getElementById(fieldId).addEventListener('input', function() {
            const hasAnyPassword = passwordFields.some(id => 
                document.getElementById(id).value.trim() !== ''
            );
            
            // If any password field has content, make current password required
            if (hasAnyPassword) {
                document.getElementById('current_password').required = true;
                document.getElementById('new_password').required = true;
                document.getElementById('confirm_password').required = true;
            } else {
                passwordFields.forEach(id => {
                    document.getElementById(id).required = false;
                });
            }
        });
    });
    
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        
        if (newPassword && newPassword !== confirmPassword) {
            e.preventDefault();
            alert('New passwords do not match.');
            document.getElementById('confirm_password').focus();
            return;
        }
        
        if (newPassword && newPassword.length < 6) {
            e.preventDefault();
            alert('New password must be at least 6 characters long.');
            document.getElementById('new_password').focus();
            return;
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>