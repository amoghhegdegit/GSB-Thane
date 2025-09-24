<?php
require_once 'config/config.php';
require_once 'config/database.php';

echo "<h2>Role Migration Script</h2>";

$db = new Database();

// Get all existing users
$users = $db->select('users');

echo "<h3>Updating existing users...</h3>";

foreach ($users as $user) {
    $updates = [];
    
    // Handle legacy is_admin field
    if (isset($user['is_admin']) && $user['is_admin']) {
        $updates['role'] = 'admin';
        unset($user['is_admin']);
        echo "Updated user '{$user['username']}' to admin role<br>";
    } else if (!isset($user['role']) || $user['role'] === 'user') {
        $updates['role'] = 'member';
        echo "Updated user '{$user['username']}' to member role<br>";
    }
    
    // Add missing fields
    if (!isset($user['karma_points'])) {
        $updates['karma_points'] = 0;
    }
    
    if (!isset($user['created_at'])) {
        $updates['created_at'] = date('Y-m-d H:i:s');
    }
    
    // Remove legacy is_admin field
    if (isset($user['is_admin'])) {
        unset($user['is_admin']);
        $updates = array_merge($user, $updates);
        $db->update('users', $updates, ['id' => $user['id']]);
    } else if (!empty($updates)) {
        $db->update('users', $updates, ['id' => $user['id']]);
    }
}

// Add sample users with different roles
echo "<h3>Adding sample users with different roles...</h3>";

$sampleUsers = [
    [
        'username' => 'guest_user',
        'email' => 'guest@gsb.com',
        'password' => password_hash('guest123', PASSWORD_DEFAULT),
        'full_name' => 'Guest User',
        'phone' => '9876543220',
        'address' => 'Guest Address',
        'role' => 'guest',
        'karma_points' => 0,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'username' => 'editor_user',
        'email' => 'editor@gsb.com',
        'password' => password_hash('editor123', PASSWORD_DEFAULT),
        'full_name' => 'Content Editor',
        'phone' => '9876543221',
        'address' => 'Editor Office, GSB Complex',
        'role' => 'editor',
        'karma_points' => 150,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'username' => 'moderator_user',
        'email' => 'moderator@gsb.com',
        'password' => password_hash('mod123', PASSWORD_DEFAULT),
        'full_name' => 'Forum Moderator',
        'phone' => '9876543222',
        'address' => 'Moderator Office, GSB Complex',
        'role' => 'moderator',
        'karma_points' => 300,
        'created_at' => date('Y-m-d H:i:s')
    ],
    [
        'username' => 'premium_user',
        'email' => 'premium@gsb.com',
        'password' => password_hash('premium123', PASSWORD_DEFAULT),
        'full_name' => 'Premium Member',
        'phone' => '9876543223',
        'address' => 'Premium Villa, GSB Society',
        'role' => 'premium',
        'karma_points' => 75,
        'created_at' => date('Y-m-d H:i:s')
    ]
];

foreach ($sampleUsers as $userData) {
    // Check if user already exists
    $existingUsers = $db->select('users');
    $exists = false;
    
    foreach ($existingUsers as $existingUser) {
        if ($existingUser['username'] === $userData['username'] || $existingUser['email'] === $userData['email']) {
            $exists = true;
            break;
        }
    }
    
    if (!$exists) {
        if ($db->insert('users', $userData)) {
            echo "Added sample user: {$userData['username']} ({$userData['role']})<br>";
        } else {
            echo "Failed to add user: {$userData['username']}<br>";
        }
    } else {
        echo "User {$userData['username']} already exists, skipping...<br>";
    }
}

echo "<h3>Role Migration Complete!</h3>";
echo "<h4>Test Accounts:</h4>";
echo "<ul>";
echo "<li><strong>Admin:</strong> admin / admin123</li>";
echo "<li><strong>Moderator:</strong> moderator_user / mod123</li>";
echo "<li><strong>Editor:</strong> editor_user / editor123</li>";
echo "<li><strong>Premium Member:</strong> premium_user / premium123</li>";
echo "<li><strong>Regular Member:</strong> john_doe / password123</li>";
echo "<li><strong>Guest:</strong> guest_user / guest123</li>";
echo "</ul>";

echo "<h4>Available Roles:</h4>";
echo "<ul>";
foreach (getAllRoles() as $roleKey => $roleData) {
    echo "<li><strong>{$roleData['name']} ({$roleKey}):</strong> Level {$roleData['level']}</li>";
}
echo "</ul>";

echo '<p><a href="index.php">Go to Homepage</a> | <a href="login.php">Login</a></p>';
?>