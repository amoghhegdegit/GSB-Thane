<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Admin Panel - Role Management';

// Check if user has permission to access admin panel
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'moderate_comments')) {
    header('Location: index.php?error=access_denied');
    exit;
}

$db = new Database();
$message = '';
$error = '';

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_role' && isset($_POST['user_id']) && isset($_POST['new_role'])) {
        $userId = (int)$_POST['user_id'];
        $newRole = sanitizeInput($_POST['new_role']);
        
        // Get target user
        $targetUser = $db->selectOne('users', ['id' => $userId]);
        
        if ($targetUser && canManageUser($currentUser, $targetUser)) {
            if (updateUserRole($userId, $newRole)) {
                $message = "Successfully updated {$targetUser['username']}'s role to " . getRoleName($newRole);
            } else {
                $error = "Failed to update user role";
            }
        } else {
            $error = "You don't have permission to manage this user";
        }
    }
}

// Get all users
$users = $db->select('users');
$roles = getAllRoles();

// Sort users by role level (highest first)
usort($users, function($a, $b) {
    $roleA = getUserRole($a);
    $roleB = getUserRole($b);
    $levelA = getRoleLevel($roleA);
    $levelB = getRoleLevel($roleB);
    
    if ($levelA == $levelB) {
        return strcmp($a['username'], $b['username']);
    }
    return $levelB - $levelA;
});

include 'includes/header.php';
?>

<div class="container">
    <div class="row">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h1><i class="fas fa-users-cog me-2 text-primary-custom"></i>Role Management</h1>
                    <p class="text-muted">Manage user roles and permissions</p>
                </div>
                <div>
                    <span class="badge bg-info">Your Role: <?php echo getRoleName(getUserRole($currentUser)); ?></span>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-circle me-2"></i><?php echo htmlspecialchars($error); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Role Information -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-info-circle me-2"></i>Role Hierarchy</h5>
                        </div>
                        <div class="card-body">
                            <?php foreach ($roles as $roleKey => $roleData): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-bold"><?php echo $roleData['name']; ?></span>
                                    <span class="badge bg-secondary">Level <?php echo $roleData['level']; ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
                
                <div class="col-md-6">
                    <div class="card">
                        <div class="card-header">
                            <h5><i class="fas fa-chart-pie me-2"></i>User Statistics</h5>
                        </div>
                        <div class="card-body">
                            <?php
                            $roleStats = [];
                            foreach ($users as $user) {
                                $role = getUserRole($user);
                                $roleStats[$role] = ($roleStats[$role] ?? 0) + 1;
                            }
                            ?>
                            <?php foreach ($roleStats as $role => $count): ?>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span><?php echo getRoleName($role); ?></span>
                                    <span class="badge bg-primary"><?php echo $count; ?> users</span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- User Management -->
            <div class="card">
                <div class="card-header">
                    <h5><i class="fas fa-users me-2"></i>User Management</h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Email</th>
                                    <th>Current Role</th>
                                    <th>Karma Points</th>
                                    <th>Joined</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <?php 
                                    $userRole = getUserRole($user);
                                    $canManage = canManageUser($currentUser, $user);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <div class="avatar-sm bg-primary-custom text-white rounded-circle d-flex align-items-center justify-content-center me-2">
                                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                                </div>
                                                <div>
                                                    <div class="fw-bold"><?php echo htmlspecialchars($user['username']); ?></div>
                                                    <small class="text-muted"><?php echo htmlspecialchars($user['full_name']); ?></small>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                                        <td>
                                            <span class="badge bg-<?php echo $userRole === 'admin' ? 'danger' : ($userRole === 'moderator' ? 'warning' : ($userRole === 'editor' ? 'info' : ($userRole === 'premium' ? 'success' : 'secondary'))); ?>">
                                                <?php echo getRoleName($userRole); ?>
                                            </span>
                                        </td>
                                        <td><?php echo $user['karma_points'] ?? 0; ?></td>
                                        <td><?php echo date('M j, Y', strtotime($user['created_at'])); ?></td>
                                        <td>
                                            <?php if ($canManage && $user['id'] != $currentUser['id']): ?>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="action" value="update_role">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <select name="new_role" class="form-select form-select-sm d-inline-block w-auto me-2" onchange="this.form.submit()">
                                                        <?php foreach ($roles as $roleKey => $roleData): ?>
                                                            <?php if (getRoleLevel($roleKey) < getRoleLevel(getUserRole($currentUser))): ?>
                                                                <option value="<?php echo $roleKey; ?>" <?php echo $userRole === $roleKey ? 'selected' : ''; ?>>
                                                                    <?php echo $roleData['name']; ?>
                                                                </option>
                                                            <?php endif; ?>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted">
                                                    <?php echo $user['id'] == $currentUser['id'] ? 'You' : 'No access'; ?>
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="mt-4">
                <a href="forum.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Forum
                </a>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-sm {
    width: 32px;
    height: 32px;
    font-size: 14px;
}
</style>

<?php include 'includes/footer.php'; ?>