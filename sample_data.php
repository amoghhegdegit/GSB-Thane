<?php
require_once 'config/config.php';

echo "<h2>GSB Website - Sample Data Generator</h2>\n";

try {
    // Create sample users
    echo "<h3>Creating sample users...</h3>\n";
    
    $users = [
        [
            'username' => 'admin',
            'email' => 'admin@gsbtemple.org',
            'password' => password_hash('admin123', PASSWORD_DEFAULT),
            'full_name' => 'Temple Administrator',
            'phone' => '+91 98765 43210',
            'address' => 'GSB Temple Complex, Mumbai'
        ],
        [
            'username' => 'john_doe',
            'email' => 'john@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'full_name' => 'John Doe',
            'phone' => '+91 98765 43211',
            'address' => 'Bandra, Mumbai'
        ],
        [
            'username' => 'priya_sharma',
            'email' => 'priya@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'full_name' => 'Priya Sharma',
            'phone' => '+91 98765 43212',
            'address' => 'Andheri, Mumbai'
        ],
        [
            'username' => 'raj_patel',
            'email' => 'raj@example.com',
            'password' => password_hash('password123', PASSWORD_DEFAULT),
            'full_name' => 'Raj Patel',
            'phone' => '+91 98765 43213',
            'address' => 'Borivali, Mumbai'
        ]
    ];

    $existingUsers = $db->select('users');
    $nextUserId = count($existingUsers) + 1;
    
    foreach ($users as $user) {
        $newUser = [
            'id' => $nextUserId++,
            'username' => $user['username'],
            'email' => $user['email'],
            'password' => $user['password'],
            'full_name' => $user['full_name'],
            'phone' => $user['phone'],
            'address' => $user['address'],
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('users', $newUser);
        echo "Created user: " . $user['username'] . "<br>\n";
    }

    // Create sample posts
    echo "<h3>Creating sample posts...</h3>\n";
    
    $posts = [
        [
            'title' => 'Welcome to GSB Community Forum',
            'content' => 'Welcome to our new community forum! This is a place where we can share our experiences, ask questions, and connect with fellow community members. Please be respectful and follow our community guidelines.',
            'category_id' => 1, // General Discussion
            'user_id' => 1
        ],
        [
            'title' => 'Upcoming Ganesh Chaturthi Celebrations',
            'content' => 'We are excited to announce our Ganesh Chaturthi celebrations this year. The festivities will include special poojas, cultural programs, and community meals. Stay tuned for more details about the schedule and how you can participate.',
            'category_id' => 2, // Events
            'user_id' => 1
        ],
        [
            'title' => 'Question about Satyanarayan Pooja booking',
            'content' => 'Hi everyone, I wanted to book a Satyanarayan Pooja for next month. Can someone guide me through the process? Also, what items do I need to bring for the pooja?',
            'category_id' => 3, // Questions
            'user_id' => 2
        ],
        [
            'title' => 'Thank you for the wonderful Diwali celebration',
            'content' => 'I wanted to express my gratitude for the beautiful Diwali celebration organized by our temple. The decorations were amazing and the community spirit was heartwarming. Looking forward to more such events!',
            'category_id' => 1, // General Discussion
            'user_id' => 3
        ],
        [
            'title' => 'Volunteer opportunities for temple maintenance',
            'content' => 'Our temple is looking for volunteers to help with various maintenance activities. If you have some free time and would like to contribute to our community, please let us know. Every helping hand is appreciated!',
            'category_id' => 4, // Announcements
            'user_id' => 1
        ],
        [
            'title' => 'Recipe sharing: Traditional GSB dishes',
            'content' => 'Let\'s share our favorite traditional GSB recipes! I\'ll start with my grandmother\'s special coconut rice recipe. Please share your family recipes so we can all learn and preserve our culinary traditions.',
            'category_id' => 5, // Culture & Traditions
            'user_id' => 4
        ]
    ];

    $existingPosts = $db->select('posts');
    $nextPostId = count($existingPosts) + 1;
    
    foreach ($posts as $post) {
        $newPost = [
            'id' => $nextPostId++,
            'title' => $post['title'],
            'content' => $post['content'],
            'category_id' => $post['category_id'],
            'user_id' => $post['user_id'],
            'upvotes' => 0,
            'downvotes' => 0,
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('posts', $newPost);
        echo "Created post: " . $post['title'] . "<br>\n";
    }

    // Create sample comments
    echo "<h3>Creating sample comments...</h3>\n";
    
    $comments = [
        [
            'post_id' => 1,
            'user_id' => 2,
            'content' => 'Thank you for creating this forum! It\'s great to have a platform to connect with our community.'
        ],
        [
            'post_id' => 1,
            'user_id' => 3,
            'content' => 'Looking forward to participating in discussions and learning from everyone.'
        ],
        [
            'post_id' => 2,
            'user_id' => 4,
            'content' => 'Excited for Ganesh Chaturthi! Will there be any special cultural programs for children?'
        ],
        [
            'post_id' => 3,
            'user_id' => 1,
            'content' => 'You can book Satyanarayan Pooja through our booking page. For items needed, please check our services section or contact the temple office.'
        ],
        [
            'post_id' => 3,
            'user_id' => 4,
            'content' => 'I recently booked the same pooja. The process is very simple through the website. The temple staff will guide you about the required items.'
        ],
        [
            'post_id' => 4,
            'user_id' => 1,
            'content' => 'Thank you for your kind words! We\'re glad you enjoyed the celebration. Your participation makes these events special.'
        ],
        [
            'post_id' => 5,
            'user_id' => 2,
            'content' => 'I would love to volunteer! Please let me know what kind of help is needed and the schedule.'
        ],
        [
            'post_id' => 6,
            'user_id' => 3,
            'content' => 'What a wonderful idea! I have a great recipe for traditional fish curry that I\'d love to share.'
        ]
    ];

    $existingComments = $db->select('comments');
    $nextCommentId = count($existingComments) + 1;
    
    foreach ($comments as $comment) {
        $newComment = [
            'id' => $nextCommentId++,
            'post_id' => $comment['post_id'],
            'user_id' => $comment['user_id'],
            'content' => $comment['content'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('comments', $newComment);
        echo "Created comment on post " . $comment['post_id'] . "<br>\n";
    }

    // Create sample votes
    echo "<h3>Creating sample votes...</h3>\n";
    
    $votes = [
        ['post_id' => 1, 'user_id' => 2, 'vote_type' => 'upvote'],
        ['post_id' => 1, 'user_id' => 3, 'vote_type' => 'upvote'],
        ['post_id' => 1, 'user_id' => 4, 'vote_type' => 'upvote'],
        ['post_id' => 2, 'user_id' => 2, 'vote_type' => 'upvote'],
        ['post_id' => 2, 'user_id' => 3, 'vote_type' => 'upvote'],
        ['post_id' => 3, 'user_id' => 1, 'vote_type' => 'upvote'],
        ['post_id' => 3, 'user_id' => 4, 'vote_type' => 'upvote'],
        ['post_id' => 4, 'user_id' => 1, 'vote_type' => 'upvote'],
        ['post_id' => 4, 'user_id' => 2, 'vote_type' => 'upvote'],
        ['post_id' => 5, 'user_id' => 2, 'vote_type' => 'upvote'],
        ['post_id' => 6, 'user_id' => 1, 'vote_type' => 'upvote'],
        ['post_id' => 6, 'user_id' => 2, 'vote_type' => 'upvote'],
        ['post_id' => 6, 'user_id' => 3, 'vote_type' => 'upvote']
    ];

    $existingVotes = $db->select('votes');
    $nextVoteId = count($existingVotes) + 1;
    
    foreach ($votes as $vote) {
        $newVote = [
            'id' => $nextVoteId++,
            'post_id' => $vote['post_id'],
            'user_id' => $vote['user_id'],
            'vote_type' => $vote['vote_type'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('votes', $newVote);
    }

    // Update post vote counts
    $posts = $db->select('posts');
    $votes = $db->select('votes');
    
    foreach ($posts as &$post) {
        $upvotes = 0;
        $downvotes = 0;
        
        foreach ($votes as $vote) {
            if ($vote['post_id'] == $post['id']) {
                if ($vote['vote_type'] === 'upvote') {
                    $upvotes++;
                } elseif ($vote['vote_type'] === 'downvote') {
                    $downvotes++;
                }
            }
        }
        
        $db->update('posts', ['upvotes' => $upvotes, 'downvotes' => $downvotes], ['id' => $post['id']]);
    }
    echo "Updated post vote counts<br>\n";

    // Create sample bookings
    echo "<h3>Creating sample bookings...</h3>\n";
    
    $bookings = [
        [
            'user_id' => 2,
            'service_id' => 1, // Satyanarayan Pooja
            'booking_date' => date('Y-m-d', strtotime('+7 days')),
            'booking_time' => '10:00:00',
            'special_requests' => 'Please arrange for prasadam for 20 people',
            'status' => 'confirmed'
        ],
        [
            'user_id' => 3,
            'service_id' => 3, // Ganesh Pooja
            'booking_date' => date('Y-m-d', strtotime('+14 days')),
            'booking_time' => '18:00:00',
            'special_requests' => 'Family celebration, need extra decorations',
            'status' => 'pending'
        ],
        [
            'user_id' => 4,
            'service_id' => 6, // Food Distribution
            'booking_date' => date('Y-m-d', strtotime('+21 days')),
            'booking_time' => '12:00:00',
            'special_requests' => 'In memory of my grandmother',
            'status' => 'confirmed'
        ],
        [
            'user_id' => 2,
            'service_id' => 2, // Lakshmi Pooja
            'booking_date' => date('Y-m-d', strtotime('-7 days')),
            'booking_time' => '19:00:00',
            'special_requests' => '',
            'status' => 'completed'
        ]
    ];

    $existingBookings = $db->select('bookings');
    $nextBookingId = count($existingBookings) + 1;
    
    foreach ($bookings as $booking) {
        $newBooking = [
            'id' => $nextBookingId++,
            'user_id' => $booking['user_id'],
            'service_id' => $booking['service_id'],
            'booking_date' => $booking['booking_date'],
            'booking_time' => $booking['booking_time'],
            'special_requests' => $booking['special_requests'],
            'status' => $booking['status'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('bookings', $newBooking);
        echo "Created booking for user " . $booking['user_id'] . "<br>\n";
    }

    // Create sample memberships
    echo "<h3>Creating sample memberships...</h3>\n";
    
    $memberships = [
        [
            'user_id' => 2,
            'plan_id' => 2, // Premium Plan
            'start_date' => date('Y-m-d', strtotime('-30 days')),
            'end_date' => date('Y-m-d', strtotime('+335 days')),
            'status' => 'active'
        ],
        [
            'user_id' => 4,
            'plan_id' => 1, // Basic Plan
            'start_date' => date('Y-m-d', strtotime('-15 days')),
            'end_date' => date('Y-m-d', strtotime('+350 days')),
            'status' => 'active'
        ]
    ];

    $existingMemberships = $db->select('memberships');
    $nextMembershipId = count($existingMemberships) + 1;
    
    foreach ($memberships as $membership) {
        $newMembership = [
            'id' => $nextMembershipId++,
            'user_id' => $membership['user_id'],
            'plan_id' => $membership['plan_id'],
            'start_date' => $membership['start_date'],
            'end_date' => $membership['end_date'],
            'amount_paid' => 0,
            'payment_method' => 'cash',
            'status' => $membership['status'],
            'created_at' => date('Y-m-d H:i:s')
        ];
        
        $db->insert('memberships', $newMembership);
        echo "Created membership for user " . $membership['user_id'] . "<br>\n";
    }

    echo "<h3 style='color: green;'>Sample data created successfully!</h3>\n";
    echo "<p><strong>Test Accounts:</strong></p>\n";
    echo "<ul>\n";
    echo "<li><strong>Admin:</strong> username: admin, password: admin123</li>\n";
    echo "<li><strong>User 1:</strong> username: john_doe, password: password123</li>\n";
    echo "<li><strong>User 2:</strong> username: priya_sharma, password: password123</li>\n";
    echo "<li><strong>User 3:</strong> username: raj_patel, password: password123</li>\n";
    echo "</ul>\n";
    echo "<p><a href='index.php'>Go to Homepage</a> | <a href='login.php'>Login</a> | <a href='forum.php'>Forum</a></p>\n";

} catch(Exception $e) {
    echo "<h3 style='color: red;'>Error creating sample data:</h3>\n";
    echo "<p>" . $e->getMessage() . "</p>\n";
    echo "<p>Make sure the file-based database system is properly configured.</p>\n";
}
?>