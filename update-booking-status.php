<?php
require_once 'config/config.php';
require_once 'config/database.php';

// Check if user has permission
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'manage_bookings')) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Access denied']);
    exit;
}

// Verify CSRF token
if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Invalid CSRF token']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

$bookingId = isset($_POST['booking_id']) ? $_POST['booking_id'] : '';
$action = isset($_POST['action']) ? $_POST['action'] : '';

if (empty($bookingId) || empty($action)) {
    echo json_encode(['success' => false, 'message' => 'Missing required parameters']);
    exit;
}

try {
    $db = new Database();
    
    // Get booking details
    $bookings = $db->select('bookings');
    $booking = null;
    foreach ($bookings as $b) {
        if ($b['id'] === $bookingId) {
            $booking = $b;
            break;
        }
    }
    
    if (!$booking) {
        echo json_encode(['success' => false, 'message' => 'Booking not found']);
        exit;
    }
    
    // Get ticket details
    $tickets = $db->select('tickets');
    $ticket = null;
    $ticketIndex = null;
    foreach ($tickets as $index => $t) {
        if ($t['booking_id'] === $bookingId) {
            $ticket = $t;
            $ticketIndex = $index;
            break;
        }
    }
    
    $response = ['success' => false, 'message' => 'Unknown action'];
    
    switch ($action) {
        case 'check_in':
            if (!$ticket) {
                $response = ['success' => false, 'message' => 'No ticket found for this booking'];
                break;
            }
            
            if ($ticket['checked_in']) {
                $response = ['success' => false, 'message' => 'Already checked in'];
                break;
            }
            
            // Update ticket
            $tickets[$ticketIndex]['checked_in'] = true;
            $tickets[$ticketIndex]['checked_in_at'] = date('Y-m-d H:i:s');
            $tickets[$ticketIndex]['checked_in_by'] = $currentUser['id'];
            
            if ($db->save('tickets', $tickets)) {
                $response = [
                    'success' => true, 
                    'message' => 'Successfully checked in',
                    'checked_in_at' => date('g:i A')
                ];
            } else {
                $response = ['success' => false, 'message' => 'Failed to update ticket'];
            }
            break;
            
        case 'prasad_collected':
            if (!$ticket) {
                $response = ['success' => false, 'message' => 'No ticket found for this booking'];
                break;
            }
            
            if (!$ticket['checked_in']) {
                $response = ['success' => false, 'message' => 'Must check in first'];
                break;
            }
            
            if (isset($ticket['prasad_collected']) && $ticket['prasad_collected']) {
                $response = ['success' => false, 'message' => 'Prasad already collected'];
                break;
            }
            
            // Update ticket
            $tickets[$ticketIndex]['prasad_collected'] = true;
            $tickets[$ticketIndex]['prasad_collected_at'] = date('Y-m-d H:i:s');
            $tickets[$ticketIndex]['prasad_collected_by'] = $currentUser['id'];
            
            if ($db->save('tickets', $tickets)) {
                $response = [
                    'success' => true, 
                    'message' => 'Prasad collection marked',
                    'collected_at' => date('g:i A')
                ];
            } else {
                $response = ['success' => false, 'message' => 'Failed to update ticket'];
            }
            break;
            
        case 'reset_status':
            if (!$ticket) {
                $response = ['success' => false, 'message' => 'No ticket found for this booking'];
                break;
            }
            
            // Reset ticket status
            $tickets[$ticketIndex]['checked_in'] = false;
            $tickets[$ticketIndex]['checked_in_at'] = null;
            $tickets[$ticketIndex]['checked_in_by'] = null;
            $tickets[$ticketIndex]['prasad_collected'] = false;
            $tickets[$ticketIndex]['prasad_collected_at'] = null;
            $tickets[$ticketIndex]['prasad_collected_by'] = null;
            
            if ($db->save('tickets', $tickets)) {
                $response = ['success' => true, 'message' => 'Status reset successfully'];
            } else {
                $response = ['success' => false, 'message' => 'Failed to reset status'];
            }
            break;
            
        case 'confirm_booking':
            if ($booking['status'] !== 'pending') {
                $response = ['success' => false, 'message' => 'Booking is not pending'];
                break;
            }
            
            // Update booking status
            $bookings = $db->select('bookings');
            foreach ($bookings as $index => $b) {
                if ($b['id'] === $bookingId) {
                    $bookings[$index]['status'] = 'confirmed';
                    break;
                }
            }
            
            if ($db->save('bookings', $bookings)) {
                $response = ['success' => true, 'message' => 'Booking confirmed'];
            } else {
                $response = ['success' => false, 'message' => 'Failed to confirm booking'];
            }
            break;
            
        case 'complete_booking':
            if (!in_array($booking['status'], ['pending', 'confirmed'])) {
                $response = ['success' => false, 'message' => 'Booking cannot be completed'];
                break;
            }
            
            // Update booking status
            $bookings = $db->select('bookings');
            foreach ($bookings as $index => $b) {
                if ($b['id'] === $bookingId) {
                    $bookings[$index]['status'] = 'completed';
                    break;
                }
            }
            
            if ($db->save('bookings', $bookings)) {
                $response = ['success' => true, 'message' => 'Booking marked as completed'];
            } else {
                $response = ['success' => false, 'message' => 'Failed to complete booking'];
            }
            break;
    }
    
    echo json_encode($response);
    
} catch(Exception $e) {
    error_log("Error updating booking status: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred']);
}
?>