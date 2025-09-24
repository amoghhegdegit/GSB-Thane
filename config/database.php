<?php
// File-based database configuration
define('DATA_DIR', __DIR__ . '/../data/');

// Define user roles and their permissions
define('USER_ROLES', [
    'guest' => [
        'name' => 'Guest',
        'level' => 1,
        'permissions' => ['view_posts', 'view_services']
    ],
    'member' => [
        'name' => 'Member',
        'level' => 2,
        'permissions' => ['view_posts', 'view_services', 'create_posts', 'comment', 'vote', 'book_services', 'edit_own_posts']
    ],
    'premium' => [
        'name' => 'Premium Member',
        'level' => 3,
        'permissions' => ['view_posts', 'view_services', 'create_posts', 'comment', 'vote', 'book_services', 'edit_own_posts', 'priority_booking', 'exclusive_content']
    ],
    'editor' => [
        'name' => 'Editor',
        'level' => 4,
        'permissions' => ['view_posts', 'view_services', 'create_posts', 'comment', 'vote', 'book_services', 'edit_own_posts', 'edit_any_posts', 'moderate_comments', 'feature_posts']
    ],
    'cashier' => [
        'name' => 'Cashier',
        'level' => 5,
        'permissions' => ['view_posts', 'view_services', 'create_posts', 'comment', 'vote', 'book_services', 'edit_own_posts', 'generate_invoices', 'generate_receipts', 'view_financial_reports', 'manage_payments']
    ],
    'moderator' => [
        'name' => 'Moderator',
        'level' => 6,
        'permissions' => ['view_posts', 'view_services', 'create_posts', 'comment', 'vote', 'book_services', 'edit_own_posts', 'edit_any_posts', 'moderate_comments', 'feature_posts', 'delete_posts', 'ban_users', 'manage_categories', 'generate_invoices', 'generate_receipts', 'view_financial_reports']
    ],
    'admin' => [
        'name' => 'Administrator',
        'level' => 7,
        'permissions' => ['all']
    ]
]);

// Role management functions
function getUserRole($user) {
    // Handle legacy is_admin field
    if (isset($user['is_admin']) && $user['is_admin']) {
        return 'admin';
    }
    
    return isset($user['role']) ? $user['role'] : 'guest';
}

function hasPermission($user, $permission) {
    $role = getUserRole($user);
    
    if (!isset(USER_ROLES[$role])) {
        return false;
    }
    
    $roleData = USER_ROLES[$role];
    
    // Admin has all permissions
    if (in_array('all', $roleData['permissions'])) {
        return true;
    }
    
    return in_array($permission, $roleData['permissions']);
}

function getRoleLevel($role) {
    return isset(USER_ROLES[$role]) ? USER_ROLES[$role]['level'] : 0;
}

function canManageUser($currentUser, $targetUser) {
    $currentRole = getUserRole($currentUser);
    $targetRole = getUserRole($targetUser);
    
    return getRoleLevel($currentRole) > getRoleLevel($targetRole);
}

function updateUserRole($userId, $newRole) {
    if (!isset(USER_ROLES[$newRole])) {
        return false;
    }
    
    $db = new Database();
    $user = $db->selectOne('users', ['id' => $userId]);
    
    if (!$user) {
        return false;
    }
    
    // Remove legacy is_admin field and set new role
    unset($user['is_admin']);
    $user['role'] = $newRole;
    $user['role_updated_at'] = date('Y-m-d H:i:s');
    
    return $db->update('users', $user, ['id' => $userId]);
}

function getAllRoles() {
    return USER_ROLES;
}

function getRoleName($role) {
    return isset(USER_ROLES[$role]) ? USER_ROLES[$role]['name'] : 'Unknown';
}

function requirePermission($permission) {
    $user = getCurrentUser();
    
    if (!$user || !hasPermission($user, $permission)) {
        header('Location: login.php?error=access_denied');
        exit;
    }
}

function requireRole($minRole) {
    $user = getCurrentUser();
    
    if (!$user) {
        header('Location: login.php?error=login_required');
        exit;
    }
    
    $userRole = getUserRole($user);
    $userLevel = getRoleLevel($userRole);
    $requiredLevel = getRoleLevel($minRole);
    
    if ($userLevel < $requiredLevel) {
        header('Location: index.php?error=insufficient_permissions');
        exit;
    }
}

class Database {
    private $dataDir;
    private $error;
    
    public function __construct() {
        $this->dataDir = DATA_DIR;
        
        // Create data directory if it doesn't exist
        if (!is_dir($this->dataDir)) {
            mkdir($this->dataDir, 0755, true);
        }
        
        // Initialize data files if they don't exist
        $this->initializeDataFiles();
    }
    
    private function initializeDataFiles() {
        $tables = ['users', 'categories', 'posts', 'comments', 'votes', 'services', 'bookings', 'membership_plans', 'memberships'];
        
        foreach ($tables as $table) {
            $file = $this->dataDir . $table . '.json';
            if (!file_exists($file)) {
                file_put_contents($file, json_encode([]));
            }
        }
        
        // Initialize default data
        $this->initializeDefaultData();
    }
    
    private function initializeDefaultData() {
        // Categories
        $categoriesFile = $this->dataDir . 'categories.json';
        $categories = json_decode(file_get_contents($categoriesFile), true);
        if (empty($categories)) {
            $defaultCategories = [
                ['id' => 1, 'name' => 'General Discussion', 'description' => 'General community discussions and topics', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 2, 'name' => 'Events', 'description' => 'Temple events, festivals, and celebrations', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 3, 'name' => 'Questions', 'description' => 'Ask questions and get help from the community', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 4, 'name' => 'Announcements', 'description' => 'Important announcements and news', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 5, 'name' => 'Culture & Traditions', 'description' => 'Discussions about GSB culture and traditions', 'created_at' => date('Y-m-d H:i:s')]
            ];
            file_put_contents($categoriesFile, json_encode($defaultCategories));
        }
        
        // Services
        $servicesFile = $this->dataDir . 'services.json';
        $services = json_decode(file_get_contents($servicesFile), true);
        if (empty($services)) {
            $defaultServices = [
                ['id' => 1, 'name' => 'Satyanarayan Pooja', 'description' => 'Traditional Satyanarayan Pooja with all rituals', 'type' => 'pooja', 'price' => 501.00, 'duration' => 120, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 2, 'name' => 'Lakshmi Pooja', 'description' => 'Lakshmi Pooja for prosperity and wealth', 'type' => 'pooja', 'price' => 351.00, 'duration' => 90, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 3, 'name' => 'Ganesh Pooja', 'description' => 'Ganesh Pooja for removing obstacles', 'type' => 'pooja', 'price' => 251.00, 'duration' => 60, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 4, 'name' => 'Durga Pooja', 'description' => 'Durga Pooja for protection and strength', 'type' => 'pooja', 'price' => 751.00, 'duration' => 150, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 5, 'name' => 'Saraswati Pooja', 'description' => 'Saraswati Pooja for knowledge and wisdom', 'type' => 'pooja', 'price' => 301.00, 'duration' => 75, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 6, 'name' => 'Food Distribution', 'description' => 'Annadaan - Food distribution to devotees', 'type' => 'seva', 'price' => 1001.00, 'duration' => 180, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 7, 'name' => 'Temple Cleaning', 'description' => 'Seva for temple cleaning and maintenance', 'type' => 'seva', 'price' => 201.00, 'duration' => 120, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 8, 'name' => 'Flower Decoration', 'description' => 'Temple decoration with fresh flowers', 'type' => 'seva', 'price' => 301.00, 'duration' => 90, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 9, 'name' => 'Lamp Lighting', 'description' => 'Daily lamp lighting seva', 'type' => 'seva', 'price' => 51.00, 'duration' => 30, 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 10, 'name' => 'Prasadam Distribution', 'description' => 'Distribution of prasadam to devotees', 'type' => 'seva', 'price' => 501.00, 'duration' => 60, 'created_at' => date('Y-m-d H:i:s')]
            ];
            file_put_contents($servicesFile, json_encode($defaultServices));
        }
        
        // Membership Plans
        $plansFile = $this->dataDir . 'membership_plans.json';
        $plans = json_decode(file_get_contents($plansFile), true);
        if (empty($plans)) {
            $defaultPlans = [
                ['id' => 1, 'name' => 'Basic Membership', 'description' => 'Basic membership with standard benefits', 'price' => 1000.00, 'duration_months' => 12, 'benefits' => 'Priority booking, 10% discount on services, Monthly newsletter', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 2, 'name' => 'Premium Membership', 'description' => 'Premium membership with enhanced benefits', 'price' => 2500.00, 'duration_months' => 12, 'benefits' => 'Priority booking, 20% discount on services, Free monthly pooja, Monthly newsletter, Special event invitations', 'created_at' => date('Y-m-d H:i:s')],
                ['id' => 3, 'name' => 'Lifetime Membership', 'description' => 'One-time lifetime membership', 'price' => 10000.00, 'duration_months' => 1200, 'benefits' => 'Lifetime priority booking, 25% discount on services, Free quarterly pooja, Monthly newsletter, Special event invitations, Annual family blessing', 'created_at' => date('Y-m-d H:i:s')]
            ];
            file_put_contents($plansFile, json_encode($defaultPlans));
        }
    }

    // File-based database operations
    private function getNextId($table) {
        $file = $this->dataDir . $table . '.json';
        $data = json_decode(file_get_contents($file), true);
        
        if (empty($data)) {
            return 1;
        }
        
        $maxId = 0;
        foreach ($data as $record) {
            if (isset($record['id']) && $record['id'] > $maxId) {
                $maxId = $record['id'];
            }
        }
        
        return $maxId + 1;
    }
    
    public function insert($table, $data) {
        $file = $this->dataDir . $table . '.json';
        $records = json_decode(file_get_contents($file), true);
        
        // Add ID and timestamp
        $data['id'] = $this->getNextId($table);
        if (!isset($data['created_at'])) {
            $data['created_at'] = date('Y-m-d H:i:s');
        }
        
        $records[] = $data;
        file_put_contents($file, json_encode($records));
        
        return $data['id'];
    }
    
    public function select($table, $conditions = [], $orderBy = null, $limit = null) {
        $file = $this->dataDir . $table . '.json';
        if (!file_exists($file)) {
            return [];
        }
        
        $records = json_decode(file_get_contents($file), true);
        
        // Apply conditions
        if (!empty($conditions)) {
            $records = array_filter($records, function($record) use ($conditions) {
                foreach ($conditions as $field => $value) {
                    if (!isset($record[$field]) || $record[$field] != $value) {
                        return false;
                    }
                }
                return true;
            });
        }
        
        // Apply ordering
        if ($orderBy) {
            usort($records, function($a, $b) use ($orderBy) {
                if (strpos($orderBy, 'DESC') !== false) {
                    $field = trim(str_replace('DESC', '', $orderBy));
                    return $b[$field] <=> $a[$field];
                } else {
                    $field = trim(str_replace('ASC', '', $orderBy));
                    return $a[$field] <=> $b[$field];
                }
            });
        }
        
        // Apply limit
        if ($limit) {
            $records = array_slice($records, 0, $limit);
        }
        
        return array_values($records);
    }
    
    public function selectOne($table, $conditions = []) {
        $results = $this->select($table, $conditions, null, 1);
        return !empty($results) ? $results[0] : null;
    }
    
    public function update($table, $data, $conditions) {
        $file = $this->dataDir . $table . '.json';
        $records = json_decode(file_get_contents($file), true);
        
        $updated = false;
        foreach ($records as &$record) {
            $match = true;
            foreach ($conditions as $field => $value) {
                if (!isset($record[$field]) || $record[$field] != $value) {
                    $match = false;
                    break;
                }
            }
            
            if ($match) {
                foreach ($data as $field => $value) {
                    $record[$field] = $value;
                }
                $record['updated_at'] = date('Y-m-d H:i:s');
                $updated = true;
            }
        }
        
        if ($updated) {
            file_put_contents($file, json_encode($records));
        }
        
        return $updated;
    }
    
    public function delete($table, $conditions) {
        $file = $this->dataDir . $table . '.json';
        $records = json_decode(file_get_contents($file), true);
        
        $originalCount = count($records);
        $records = array_filter($records, function($record) use ($conditions) {
            foreach ($conditions as $field => $value) {
                if (!isset($record[$field]) || $record[$field] != $value) {
                    return true; // Keep record
                }
            }
            return false; // Remove record
        });
        
        $deleted = $originalCount - count($records);
        if ($deleted > 0) {
            file_put_contents($file, json_encode(array_values($records)));
        }
        
        return $deleted;
    }
    
    public function count($table, $conditions = []) {
        return count($this->select($table, $conditions));
    }
    
    // Legacy PDO-style methods for compatibility
    public function getConnection() {
        return $this;
    }
    
    public function save($table, $data) {
        $file = $this->dataDir . $table . '.json';
        return file_put_contents($file, json_encode($data)) !== false;
    }
    
    public function query($query) {
        // This is a simplified implementation for basic queries
        // In a real file-based system, you'd parse SQL queries
        return true;
    }
    
    public function bind($param, $value, $type = null) {
        // Not needed for file-based system
        return true;
    }
    
    public function execute() {
        return true;
    }
    
    public function resultset() {
        return [];
    }
    
    public function single() {
        return null;
    }
    
    public function rowCount() {
        return 0;
    }
    
    public function lastInsertId() {
        return 1;
    }
    
    public function beginTransaction() {
        return true;
    }
    
    public function endTransaction() {
        return true;
    }
    
    public function cancelTransaction() {
        return true;
    }
    
    public function debugDumpParams() {
        return true;
    }
}
?>