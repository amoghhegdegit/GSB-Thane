<?php
require_once '../config/config.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to vote']);
    exit;
}

// Check if it's a POST request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    echo json_encode(['success' => false, 'message' => 'Invalid JSON data']);
    exit;
}

$post_id = isset($input['post_id']) ? (int)$input['post_id'] : 0;
$vote_type = isset($input['vote_type']) ? $input['vote_type'] : '';

// Validate input
if ($post_id <= 0 || !in_array($vote_type, ['up', 'down'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $user_id = $_SESSION['user_id'];
    
    // Check if post exists
    $post = $db->selectOne('posts', ['id' => $post_id]);
    if (!$post) {
        echo json_encode(['success' => false, 'message' => 'Post not found']);
        exit;
    }
    
    // Check if user has already voted on this post
    $existing_vote = $db->selectOne('votes', ['user_id' => $user_id, 'post_id' => $post_id]);
    
    if ($existing_vote) {
        if ($existing_vote['vote_type'] === $vote_type) {
            // Remove vote if clicking the same vote type
            $db->delete('votes', ['user_id' => $user_id, 'post_id' => $post_id]);
            $action = 'removed';
        } else {
            // Update vote if clicking different vote type
            $db->update('votes', ['vote_type' => $vote_type], ['user_id' => $user_id, 'post_id' => $post_id]);
            $action = 'updated';
        }
    } else {
        // Insert new vote
        $votes = $db->select('votes');
        $newId = count($votes) + 1;
        $newVote = [
            'id' => $newId,
            'user_id' => $user_id,
            'post_id' => $post_id,
            'vote_type' => $vote_type,
            'created_at' => date('Y-m-d H:i:s')
        ];
        $db->insert('votes', $newVote);
        $action = 'added';
    }
    
    // Calculate vote counts
    $votes = $db->select('votes');
    $upvotes = 0;
    $downvotes = 0;
    
    foreach ($votes as $vote) {
        if ($vote['post_id'] == $post_id) {
            if ($vote['vote_type'] === 'up') {
                $upvotes++;
            } elseif ($vote['vote_type'] === 'down') {
                $downvotes++;
            }
        }
    }
    
    // Update post vote counts
    $db->update('posts', ['upvotes' => $upvotes, 'downvotes' => $downvotes], ['id' => $post_id]);
    
    // Get user's current vote
    $user_vote = $db->selectOne('votes', ['user_id' => $user_id, 'post_id' => $post_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Vote ' . $action . ' successfully',
        'upvotes' => $upvotes,
        'downvotes' => $downvotes,
        'user_vote' => $user_vote ? $user_vote['vote_type'] : null,
        'action' => $action
    ]);
    
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Database error occurred']);
}
?>