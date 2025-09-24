<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Check if user has permission
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'manage_bookings')) {
    http_response_code(403);
    exit;
}

try {
    $db = new Database();
    $bookings = $db->select('bookings');
    $services = $db->select('services');
    $users = $db->select('users');
    $tickets = $db->select('tickets');
    
    // Create lookup arrays
    $serviceMap = [];
    foreach ($services as $service) {
        $serviceMap[$service['id']] = $service;
    }
    
    $userMap = [];
    foreach ($users as $user) {
        $userMap[$user['id']] = $user;
    }
    
    $ticketMap = [];
    foreach ($tickets as $ticket) {
        $ticketMap[$ticket['booking_id']] = $ticket;
    }
    
    // Get filter parameters
    $dateFilter = isset($_GET['date_filter']) ? $_GET['date_filter'] : 'today';
    $statusFilter = isset($_GET['status_filter']) ? $_GET['status_filter'] : 'all';
    $searchTerm = isset($_GET['search']) ? strtolower(trim($_GET['search'])) : '';
    
    // Filter bookings
    $filteredBookings = array_filter($bookings, function($booking) use ($dateFilter, $statusFilter, $searchTerm, $serviceMap, $userMap) {
        // Date filter
        $bookingDate = strtotime($booking['booking_date']);
        $today = strtotime(date('Y-m-d'));
        $tomorrow = strtotime('+1 day', $today);
        $weekEnd = strtotime('+7 days', $today);
        
        switch ($dateFilter) {
            case 'today':
                if ($bookingDate < $today || $bookingDate >= $tomorrow) return false;
                break;
            case 'tomorrow':
                if ($bookingDate < $tomorrow || $bookingDate >= strtotime('+1 day', $tomorrow)) return false;
                break;
            case 'week':
                if ($bookingDate < $today || $bookingDate >= $weekEnd) return false;
                break;
            case 'all':
                if ($bookingDate < $today) return false; // Only upcoming bookings
                break;
        }
        
        // Status filter
        if ($statusFilter !== 'all' && $booking['status'] !== $statusFilter) {
            return false;
        }
        
        // Search filter
        if (!empty($searchTerm)) {
            $searchFields = [
                $booking['id'],
                isset($userMap[$booking['user_id']]) ? strtolower($userMap[$booking['user_id']]['name']) : '',
                isset($serviceMap[$booking['service_id']]) ? strtolower($serviceMap[$booking['service_id']]['name']) : '',
                strtolower($booking['special_requests'] ?? ''),
                strtolower($booking['notes'] ?? '')
            ];
            
            $found = false;
            foreach ($searchFields as $field) {
                if (strpos($field, $searchTerm) !== false) {
                    $found = true;
                    break;
                }
            }
            if (!$found) return false;
        }
        
        return true;
    });
    
    // Sort by booking date and time
    usort($filteredBookings, function($a, $b) {
        $dateTimeA = strtotime($a['booking_date'] . ' ' . $a['booking_time']);
        $dateTimeB = strtotime($b['booking_date'] . ' ' . $b['booking_time']);
        return $dateTimeA - $dateTimeB;
    });
    
    if (empty($filteredBookings)):
?>
<tr>
    <td colspan="8" class="text-center text-muted py-4">
        <i class="fas fa-calendar-times fa-2x mb-2"></i><br>
        No bookings found for the selected criteria
    </td>
</tr>
<?php else: ?>
    <?php foreach ($filteredBookings as $booking): 
        $user = isset($userMap[$booking['user_id']]) ? $userMap[$booking['user_id']] : null;
        $service = isset($serviceMap[$booking['service_id']]) ? $serviceMap[$booking['service_id']] : null;
        $ticket = isset($ticketMap[$booking['id']]) ? $ticketMap[$booking['id']] : null;
        
        // Determine status badges
        $statusClass = '';
        switch($booking['status']) {
            case 'confirmed': $statusClass = 'bg-success'; break;
            case 'pending': $statusClass = 'bg-warning'; break;
            case 'completed': $statusClass = 'bg-info'; break;
            case 'cancelled': $statusClass = 'bg-secondary'; break;
            default: $statusClass = 'bg-light text-dark';
        }
    ?>
    <tr>
        <td>
            <code>#<?php echo htmlspecialchars($booking['id']); ?></code>
        </td>
        <td>
            <div class="fw-bold"><?php echo $user ? htmlspecialchars($user['name']) : 'Unknown User'; ?></div>
            <?php if ($user && !empty($user['phone'])): ?>
                <small class="text-muted"><?php echo htmlspecialchars($user['phone']); ?></small>
            <?php endif; ?>
        </td>
        <td>
            <div class="fw-bold"><?php echo $service ? htmlspecialchars($service['name']) : 'Unknown Service'; ?></div>
            <small class="text-muted">
                <i class="fas fa-<?php echo ($service && $service['type'] == 'pooja') ? 'pray' : 'hands-helping'; ?> me-1"></i>
                <?php echo $service ? ucfirst($service['type']) : 'N/A'; ?>
            </small>
        </td>
        <td>
            <div><?php echo date('M j, Y', strtotime($booking['booking_date'])); ?></div>
            <small class="text-muted"><?php echo date('g:i A', strtotime($booking['booking_time'])); ?></small>
        </td>
        <td>
            <span class="badge <?php echo $statusClass; ?>">
                <?php echo ucfirst($booking['status']); ?>
            </span>
        </td>
        <td>
            <?php if ($ticket): ?>
                <?php if ($ticket['checked_in']): ?>
                    <span class="badge bg-success">
                        <i class="fas fa-check me-1"></i>Checked In
                    </span>
                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($ticket['checked_in_at'])); ?></small>
                <?php else: ?>
                    <button class="btn btn-outline-success btn-sm" 
                            onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'check_in', this)">
                        <i class="fas fa-sign-in-alt me-1"></i>Check In
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge bg-secondary">No Ticket</span>
            <?php endif; ?>
        </td>
        <td>
            <?php if ($ticket): ?>
                <?php if (isset($ticket['prasad_collected']) && $ticket['prasad_collected']): ?>
                    <span class="badge bg-info">
                        <i class="fas fa-check me-1"></i>Collected
                    </span>
                    <br><small class="text-muted"><?php echo date('g:i A', strtotime($ticket['prasad_collected_at'])); ?></small>
                <?php else: ?>
                    <button class="btn btn-outline-info btn-sm" 
                            onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'prasad_collected', this)"
                            <?php echo !$ticket['checked_in'] ? 'disabled title="Check in first"' : ''; ?>>
                        <i class="fas fa-gift me-1"></i>Mark Collected
                    </button>
                <?php endif; ?>
            <?php else: ?>
                <span class="badge bg-secondary">N/A</span>
            <?php endif; ?>
        </td>
        <td>
            <div class="btn-group" role="group">
                <?php if ($ticket && ($ticket['checked_in'] || isset($ticket['prasad_collected']))): ?>
                    <button class="btn btn-outline-warning btn-sm" 
                            onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'reset_status', this)"
                            title="Reset check-in and prasad status">
                        <i class="fas fa-undo me-1"></i>Reset
                    </button>
                <?php endif; ?>
                
                <?php if ($booking['status'] === 'pending'): ?>
                    <button class="btn btn-outline-success btn-sm" 
                            onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'confirm_booking', this)"
                            title="Confirm booking">
                        <i class="fas fa-check me-1"></i>Confirm
                    </button>
                <?php endif; ?>
                
                <?php if (in_array($booking['status'], ['pending', 'confirmed'])): ?>
                    <button class="btn btn-outline-primary btn-sm" 
                            onclick="updateBookingStatus(<?php echo $booking['id']; ?>, 'complete_booking', this)"
                            title="Mark as completed">
                        <i class="fas fa-flag-checkered me-1"></i>Complete
                    </button>
                <?php endif; ?>
                
                <?php if ($ticket): ?>
                    <a href="view-ticket.php?id=<?php echo $booking['id']; ?>" 
                       class="btn btn-outline-secondary btn-sm" 
                       title="View ticket" target="_blank">
                        <i class="fas fa-ticket-alt me-1"></i>Ticket
                    </a>
                <?php endif; ?>
            </div>
        </td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
<?php
} catch(Exception $e) {
?>
<tr>
    <td colspan="8" class="text-center text-danger py-4">
        <i class="fas fa-exclamation-triangle fa-2x mb-2"></i><br>
        Error loading bookings. Please try again.
    </td>
</tr>
<?php
}
?>