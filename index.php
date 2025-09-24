<?php
require_once 'config/config.php';

$page_title = 'Home';

// Get recent posts
try {
    $posts = $db->select('posts', [], 'created_at DESC', 5);
    $recent_posts = [];
    
    foreach ($posts as $post) {
        $user = $db->selectOne('users', ['id' => $post['user_id']]);
        $category = $db->selectOne('categories', ['id' => $post['category_id']]);
        $comment_count = $db->count('comments', ['post_id' => $post['id']]);
        
        $post['username'] = $user ? $user['username'] : 'Unknown';
        $post['karma_points'] = $user ? ($user['karma_points'] ?? 0) : 0;
        $post['category_name'] = $category ? $category['name'] : 'Unknown';
        $post['comment_count'] = $comment_count;
        
        $recent_posts[] = $post;
    }
} catch(Exception $e) {
    $recent_posts = [];
}

// Get site statistics
try {
    $total_users = $db->count('users');
    $total_posts = $db->count('posts');
    $total_bookings = $db->count('bookings');
} catch(Exception $e) {
    $total_users = $total_posts = $total_bookings = 0;
}

include 'includes/header.php';
?>

<!-- Hero Section -->
<section class="hero-section">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1><i class="fas fa-om me-3"></i>Welcome to GSB Community</h1>
                <p class="lead">Connect with fellow devotees, share spiritual experiences, book pooja services, and become part of our growing community.</p>
                <div class="mt-4">
                    <?php if (!isLoggedIn()): ?>
                        <a href="register.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-user-plus me-2"></i>Join Community
                        </a>
                        <a href="login.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                    <?php else: ?>
                        <a href="forum.php" class="btn btn-light btn-lg me-3">
                            <i class="fas fa-comments me-2"></i>Visit Forum
                        </a>
                        <a href="bookings.php" class="btn btn-outline-light btn-lg">
                            <i class="fas fa-calendar-alt me-2"></i>Book Services
                        </a>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="fas fa-temple fa-10x opacity-75"></i>
            </div>
        </div>
    </div>
</section>

<!-- Statistics Section -->
<section class="py-5 bg-light">
    <div class="container">
        <div class="row">
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo number_format($total_users); ?></div>
                    <div class="stats-label">Community Members</div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo number_format($total_posts); ?></div>
                    <div class="stats-label">Forum Posts</div>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="stats-card">
                    <div class="stats-number"><?php echo number_format($total_bookings); ?></div>
                    <div class="stats-label">Services Booked</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Posts Section -->
<section class="py-5">
    <div class="container">
        <div class="row">
            <div class="col-lg-8">
                <h2 class="mb-4"><i class="fas fa-fire me-2 text-primary-custom"></i>Recent Discussions</h2>
                
                <?php if (empty($recent_posts)): ?>
                    <div class="card">
                        <div class="card-body text-center py-5">
                            <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                            <h5>No posts yet</h5>
                            <p class="text-muted">Be the first to start a discussion in our community!</p>
                            <?php if (isLoggedIn()): ?>
                                <a href="forum.php" class="btn btn-primary">Create First Post</a>
                            <?php else: ?>
                                <a href="register.php" class="btn btn-primary">Join to Post</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($recent_posts as $post): ?>
                        <div class="card post-card mb-3">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-10">
                                        <h5 class="card-title">
                                            <a href="post.php?id=<?php echo $post['id']; ?>" class="text-decoration-none">
                                                <?php echo htmlspecialchars($post['title']); ?>
                                            </a>
                                        </h5>
                                        <p class="card-text text-muted">
                                            <?php echo substr(htmlspecialchars($post['content']), 0, 150) . '...'; ?>
                                        </p>
                                        <div class="post-meta">
                                            <span class="badge bg-secondary me-2"><?php echo htmlspecialchars($post['category_name']); ?></span>
                                            <i class="fas fa-user me-1"></i>
                                            <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                                            <span class="badge bg-warning text-dark ms-1"><?php echo $post['karma_points']; ?></span>
                                            <i class="fas fa-clock ms-3 me-1"></i>
                                            <?php echo timeAgo($post['created_at']); ?>
                                            <i class="fas fa-comments ms-3 me-1"></i>
                                            <?php echo $post['comment_count']; ?> comments
                                        </div>
                                    </div>
                                    <div class="col-md-2 text-center">
                                        <div class="vote-buttons">
                                            <span class="vote-count text-success"><?php echo $post['upvotes']; ?></span>
                                            <i class="fas fa-arrow-up text-muted"></i>
                                            <i class="fas fa-arrow-down text-muted"></i>
                                            <span class="vote-count text-danger"><?php echo $post['downvotes']; ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                    
                    <div class="text-center">
                        <a href="forum.php" class="btn btn-outline-primary">
                            <i class="fas fa-comments me-2"></i>View All Discussions
                        </a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Sidebar -->
            <div class="col-lg-4">
                <div class="card mb-4">
                    <div class="card-header bg-primary text-white">
                        <h6 class="mb-0"><i class="fas fa-calendar-alt me-2"></i>Quick Actions</h6>
                    </div>
                    <div class="card-body">
                        <div class="d-grid gap-2">
                            <a href="bookings.php" class="btn btn-outline-primary">
                                <i class="fas fa-pray me-2"></i>Book Pooja
                            </a>
                            <a href="bookings.php" class="btn btn-outline-secondary">
                                <i class="fas fa-hands-helping me-2"></i>Book Seva
                            </a>
                            <a href="membership.php" class="btn btn-outline-success">
                                <i class="fas fa-users me-2"></i>Join Membership
                            </a>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header bg-secondary text-white">
                        <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>About Us</h6>
                    </div>
                    <div class="card-body">
                        <p class="card-text">GSB Community Portal is a platform for devotees to connect, share spiritual experiences, and participate in temple activities.</p>
                        <ul class="list-unstyled">
                            <li><i class="fas fa-check text-success me-2"></i>Community Forum</li>
                            <li><i class="fas fa-check text-success me-2"></i>Online Bookings</li>
                            <li><i class="fas fa-check text-success me-2"></i>Membership Benefits</li>
                            <li><i class="fas fa-check text-success me-2"></i>Event Updates</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>