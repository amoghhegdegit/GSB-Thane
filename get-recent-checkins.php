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
    $tickets = $db->select('tickets');
    
    // Filter and sort recent check-ins
    $recentCheckins = array_filter($tickets, function($ticket) {
        return $ticket['checked_in'] && 
               strtotime($ticket['checked_in_at']) > strtotime('-24 hours');
    });
    
    usort($recentCheckins, function($a, $b) {
        return strtotime($b['checked_in_at']) - strtotime($a['checked_in_at']);
    });
    
    $recentCheckins = array_slice($recentCheckins, 0, 10);
    
    if (empty($recentCheckins)):
?>
<tr>
    <td colspan="5" class="text-center text-muted">No recent check-ins</td>
</tr>
<?php else: ?>
    <?php foreach ($recentCheckins as $checkin): ?>
    <tr>
        <td><?php echo date('g:i A', strtotime($checkin['checked_in_at'])); ?></td>
        <td><code><?php echo htmlspecialchars($checkin['ticket_id']); ?></code></td>
        <td><?php echo htmlspecialchars($checkin['user_name']); ?></td>
        <td><?php echo htmlspecialchars($checkin['service_name']); ?></td>
        <td>₹<?php echo number_format($checkin['amount'], 2); ?></td>
    </tr>
    <?php endforeach; ?>
<?php endif; ?>
<?php
} catch(Exception $e) {
?>
<tr>
    <td colspan="5" class="text-center text-muted">Unable to load recent check-ins</td>
</tr>
<?php
}
?>