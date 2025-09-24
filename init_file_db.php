<?php
require_once 'config/database.php';

// Initialize the database
$db = new Database();

echo "<h2>File-based Database Initialization</h2>";

// Create sample users
$users = [
    [
        'username' => 'admin',
        'email' => 'admin@gsb.com',
        'password' => password_hash('admin123', PASSWORD_DEFAULT),
        'full_name' => 'Administrator',
        'phone' => '9876543210',
        'address' => 'GSB Temple, Main Street',
        'is_admin' => 1
    ],
    [
        'username' => 'john_doe',
        'email' => 'john@example.com',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'full_name' => 'John Doe',
        'phone' => '9876543211',
        'address' => '123 Temple Road, City'
    ],
    [
        'username' => 'priya_sharma',
        'email' => 'priya@example.com',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'full_name' => 'Priya Sharma',
        'phone' => '9876543212',
        'address' => '456 Community Street, City'
    ],
    [
        'username' => 'raj_patel',
        'email' => 'raj@example.com',
        'password' => password_hash('password123', PASSWORD_DEFAULT),
        'full_name' => 'Raj Patel',
        'phone' => '9876543213',
        'address' => '789 Heritage Lane, City'
    ]
];

foreach ($users as $user) {
    $db->insert('users', $user);
}

echo "<p>✓ Sample users created</p>";

// Create sample posts
$posts = [
    [
        'title' => 'Welcome to GSB Community Forum',
        'content' => 'Welcome to our community forum! This is a place where we can discuss temple events, share experiences, and help each other. Please be respectful and follow our community guidelines.',
        'user_id' => 1,
        'category_id' => 1,
        'upvotes' => 5,
        'downvotes' => 0
    ],
    [
        'title' => 'Upcoming Ganesh Chaturthi Celebrations',
        'content' => 'We are excited to announce our Ganesh Chaturthi celebrations! The festival will be celebrated with great devotion and traditional rituals. Join us for the festivities.',
        'user_id' => 1,
        'category_id' => 2,
        'upvotes' => 8,
        'downvotes' => 0
    ],
    [
        'title' => 'Question about Pooja Booking',
        'content' => 'Hi everyone, I wanted to book a Satyanarayan Pooja for next month. Can someone guide me through the process? What documents do I need to bring?',
        'user_id' => 2,
        'category_id' => 3,
        'upvotes' => 3,
        'downvotes' => 0
    ],
    [
        'title' => 'Temple Renovation Update',
        'content' => 'The temple renovation work is progressing well. We expect to complete the main hall renovation by next month. Thank you for your patience and continued support.',
        'user_id' => 1,
        'category_id' => 4,
        'upvotes' => 12,
        'downvotes' => 0
    ],
    [
        'title' => 'Traditional GSB Recipes',
        'content' => 'Let\'s share our traditional GSB recipes! I\'ll start with my grandmother\'s special coconut rice recipe. Please share your family recipes too.',
        'user_id' => 3,
        'category_id' => 5,
        'upvotes' => 6,
        'downvotes' => 1
    ]
];

foreach ($posts as $post) {
    $db->insert('posts', $post);
}

echo "<p>✓ Sample posts created</p>";

// Create sample comments
$comments = [
    [
        'post_id' => 1,
        'user_id' => 2,
        'content' => 'Thank you for creating this forum! Looking forward to participating in discussions.'
    ],
    [
        'post_id' => 1,
        'user_id' => 3,
        'content' => 'Great initiative! This will help our community stay connected.'
    ],
    [
        'post_id' => 3,
        'user_id' => 1,
        'content' => 'You can book online through our booking system. Just need to provide your contact details and preferred date/time.'
    ],
    [
        'post_id' => 3,
        'user_id' => 4,
        'content' => 'I recently booked a pooja and the process was very smooth. The staff is very helpful.'
    ],
    [
        'post_id' => 5,
        'user_id' => 2,
        'content' => 'Would love to try the coconut rice recipe! Please share the ingredients and method.'
    ]
];

foreach ($comments as $comment) {
    $db->insert('comments', $comment);
}

echo "<p>✓ Sample comments created</p>";

// Create sample votes
$votes = [
    ['post_id' => 1, 'user_id' => 2, 'vote_type' => 'upvote'],
    ['post_id' => 1, 'user_id' => 3, 'vote_type' => 'upvote'],
    ['post_id' => 1, 'user_id' => 4, 'vote_type' => 'upvote'],
    ['post_id' => 2, 'user_id' => 2, 'vote_type' => 'upvote'],
    ['post_id' => 2, 'user_id' => 3, 'vote_type' => 'upvote'],
    ['post_id' => 3, 'user_id' => 1, 'vote_type' => 'upvote'],
    ['post_id' => 3, 'user_id' => 4, 'vote_type' => 'upvote']
];

foreach ($votes as $vote) {
    $db->insert('votes', $vote);
}

echo "<p>✓ Sample votes created</p>";

// Create sample bookings
$bookings = [
    [
        'user_id' => 2,
        'service_id' => 1,
        'booking_date' => date('Y-m-d', strtotime('+7 days')),
        'booking_time' => '10:00:00',
        'status' => 'confirmed',
        'notes' => 'Family pooja for prosperity'
    ],
    [
        'user_id' => 3,
        'service_id' => 6,
        'booking_date' => date('Y-m-d', strtotime('+14 days')),
        'booking_time' => '11:00:00',
        'status' => 'pending',
        'notes' => 'Food distribution for birthday'
    ],
    [
        'user_id' => 4,
        'service_id' => 3,
        'booking_date' => date('Y-m-d', strtotime('+21 days')),
        'booking_time' => '09:00:00',
        'status' => 'confirmed',
        'notes' => 'Ganesh pooja for new venture'
    ]
];

foreach ($bookings as $booking) {
    $db->insert('bookings', $booking);
}

echo "<p>✓ Sample bookings created</p>";

// Create sample memberships
$memberships = [
    [
        'user_id' => 2,
        'plan_id' => 1,
        'start_date' => date('Y-m-d'),
        'end_date' => date('Y-m-d', strtotime('+1 year')),
        'status' => 'active'
    ],
    [
        'user_id' => 3,
        'plan_id' => 2,
        'start_date' => date('Y-m-d', strtotime('-6 months')),
        'end_date' => date('Y-m-d', strtotime('+6 months')),
        'status' => 'active'
    ]
];

foreach ($memberships as $membership) {
    $db->insert('memberships', $membership);
}

echo "<p>✓ Sample memberships created</p>";

echo "<h3>Database initialization completed successfully!</h3>";
echo "<p><strong>Test Accounts:</strong></p>";
echo "<ul>";
echo "<li><strong>Admin:</strong> Username: admin, Password: admin123</li>";
echo "<li><strong>User 1:</strong> Username: john_doe, Password: password123</li>";
echo "<li><strong>User 2:</strong> Username: priya_sharma, Password: password123</li>";
echo "<li><strong>User 3:</strong> Username: raj_patel, Password: password123</li>";
echo "</ul>";

echo "<p><a href='index.php'>Go to Homepage</a> | <a href='login.php'>Login</a> | <a href='forum.php'>Visit Forum</a></p>";
?>