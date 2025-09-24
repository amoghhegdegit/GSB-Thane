<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Community Forum';

// Get current user and check permissions
$currentUser = getCurrentUser();
$canViewPosts = !$currentUser || hasPermission($currentUser, 'view_posts');

if (!$canViewPosts) {
    header('Location: login.php?error=access_denied');
    exit;
}

// Get filter parameters
$category_filter = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search_query = isset($_GET['search']) ? sanitizeInput($_GET['search']) : '';
$sort_by = isset($_GET['sort']) ? sanitizeInput($_GET['sort']) : 'recent';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$posts_per_page = 10;
$offset = ($page - 1) * $posts_per_page;

try {
    $db = new Database();
    
    // Get all posts
    $allPosts = $db->select('posts');
    $users = $db->select('users');
    $categories = $db->select('categories');
    $comments = $db->select('comments');
    
    // Create lookup arrays
    $userLookup = [];
    foreach ($users as $user) {
        $userLookup[$user['id']] = $user;
    }
    
    $categoryLookup = [];
    foreach ($categories as $category) {
        $categoryLookup[$category['id']] = $category;
    }
    
    // Filter posts
    $filteredPosts = [];
    foreach ($allPosts as $post) {
        $include = true;
        
        // Category filter
        if ($category_filter > 0 && $post['category_id'] != $category_filter) {
            $include = false;
        }
        
        // Search filter
        if (!empty($search_query)) {
            $searchLower = strtolower($search_query);
            if (strpos(strtolower($post['title']), $searchLower) === false && 
                strpos(strtolower($post['content']), $searchLower) === false) {
                $include = false;
            }
        }
        
        if ($include) {
            // Add user and category info
            $post['username'] = isset($userLookup[$post['user_id']]) ? $userLookup[$post['user_id']]['username'] : 'Unknown';
            $post['karma_points'] = isset($userLookup[$post['user_id']]) ? ($userLookup[$post['user_id']]['karma_points'] ?? 0) : 0;
            $post['category_name'] = isset($categoryLookup[$post['category_id']]) ? $categoryLookup[$post['category_id']]['name'] : 'Unknown';
            
            // Count comments
            $post['comment_count'] = 0;
            foreach ($comments as $comment) {
                if ($comment['post_id'] == $post['id']) {
                    $post['comment_count']++;
                }
            }
            
            // Ensure vote counts exist
            $post['upvotes'] = $post['upvotes'] ?? 0;
            $post['downvotes'] = $post['downvotes'] ?? 0;
            
            $filteredPosts[] = $post;
        }
    }
    
    // Sort posts
    switch ($sort_by) {
        case 'popular':
            usort($filteredPosts, function($a, $b) {
                $scoreA = $a['upvotes'] - $a['downvotes'];
                $scoreB = $b['upvotes'] - $b['downvotes'];
                if ($scoreA == $scoreB) {
                    return strtotime($b['created_at']) - strtotime($a['created_at']);
                }
                return $scoreB - $scoreA;
            });
            break;
        case 'oldest':
            usort($filteredPosts, function($a, $b) {
                return strtotime($a['created_at']) - strtotime($b['created_at']);
            });
            break;
        case 'recent':
        default:
            usort($filteredPosts, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
            break;
    }
    
    // Pagination
    $total_posts = count($filteredPosts);
    $total_pages = ceil($total_posts / $posts_per_page);
    $posts = array_slice($filteredPosts, $offset, $posts_per_page);

} catch(Exception $e) {
    $posts = [];
    $categories = [];
    $total_posts = 0;
    $total_pages = 1;
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Forum Header -->
    <div class="row mb-4">
        <div class="col-md-8">
            <h1><i class="fas fa-comments me-2 text-primary-custom"></i>Community Forum</h1>
            <p class="text-muted">Share your thoughts, ask questions, and connect with fellow devotees</p>
        </div>
        <div class="col-md-4 text-md-end">
            <?php if ($currentUser && hasPermission($currentUser, 'create_posts')): ?>
                <a href="create-post.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Create Post
                </a>
                <?php if (hasPermission($currentUser, 'moderate_comments')): ?>
                    <a href="admin-panel.php" class="btn btn-outline-secondary ms-2">
                        <i class="fas fa-cog me-2"></i>Manage
                    </a>
                <?php endif; ?>
            <?php elseif ($currentUser): ?>
                <span class="text-muted">
                    <i class="fas fa-lock me-2"></i>
                    <?php echo getRoleName(getUserRole($currentUser)); ?> role cannot create posts
                </span>
            <?php else: ?>
                <a href="login.php" class="btn btn-outline-primary">
                    <i class="fas fa-sign-in-alt me-2"></i>Login to Post
                </a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="" class="row g-3">
                <div class="col-md-3">
                    <label for="category" class="form-label">Category</label>
                    <select class="form-select" id="category" name="category">
                        <option value="0">All Categories</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>" 
                                    <?php echo $category_filter == $category['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($category['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label for="sort" class="form-label">Sort By</label>
                    <select class="form-select" id="sort" name="sort">
                        <option value="recent" <?php echo $sort_by == 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                        <option value="popular" <?php echo $sort_by == 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                        <option value="oldest" <?php echo $sort_by == 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label for="search" class="form-label">Search</label>
                    <input type="text" class="form-control" id="search" name="search" 
                           placeholder="Search posts..." value="<?php echo htmlspecialchars($search_query); ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">&nbsp;</label>
                    <div class="d-grid">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <!-- Posts List -->
    <div class="row">
        <div class="col-lg-8">
            <?php if (empty($posts)): ?>
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="fas fa-comments fa-3x text-muted mb-3"></i>
                        <h5>No posts found</h5>
                        <p class="text-muted">
                            <?php if (!empty($search_query) || $category_filter > 0): ?>
                                Try adjusting your search criteria or browse all posts.
                            <?php else: ?>
                                Be the first to start a discussion in our community!
                            <?php endif; ?>
                        </p>
                        <?php if (isLoggedIn()): ?>
                            <a href="create-post.php" class="btn btn-primary">Create First Post</a>
                        <?php endif; ?>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <div class="card post-card mb-3">
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-1 text-center">
                                    <div class="vote-buttons">
                                        <?php if (isLoggedIn()): ?>
                                            <button class="vote-btn" data-post-id="<?php echo $post['id']; ?>" data-vote="upvote">
                                                <i class="fas fa-arrow-up"></i>
                                            </button>
                                        <?php else: ?>
                                            <i class="fas fa-arrow-up text-muted"></i>
                                        <?php endif; ?>
                                        <span class="vote-count text-success"><?php echo $post['upvotes']; ?></span>
                                        <span class="vote-count text-danger"><?php echo $post['downvotes']; ?></span>
                                        <?php if (isLoggedIn()): ?>
                                            <button class="vote-btn" data-post-id="<?php echo $post['id']; ?>" data-vote="downvote">
                                                <i class="fas fa-arrow-down"></i>
                                            </button>
                                        <?php else: ?>
                                            <i class="fas fa-arrow-down text-muted"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="col-md-11">
                                    <h5 class="card-title">
                                        <a href="post.php?id=<?php echo $post['id']; ?>" class="text-decoration-none">
                                            <?php echo htmlspecialchars($post['title']); ?>
                                        </a>
                                    </h5>
                                    <p class="card-text text-muted">
                                        <?php echo substr(htmlspecialchars($post['content']), 0, 200) . '...'; ?>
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
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Forum pagination">
                        <ul class="pagination justify-content-center">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page-1; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo $sort_by; ?>">
                                        <i class="fas fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php for ($i = max(1, $page-2); $i <= min($total_pages, $page+2); $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo $sort_by; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page+1; ?>&category=<?php echo $category_filter; ?>&search=<?php echo urlencode($search_query); ?>&sort=<?php echo $sort_by; ?>">
                                        <i class="fas fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Categories -->
            <div class="card mb-4">
                <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Categories</h6>
                </div>
                <div class="card-body">
                    <div class="list-group list-group-flush">
                        <a href="forum.php" class="list-group-item list-group-item-action <?php echo $category_filter == 0 ? 'active' : ''; ?>">
                            All Categories
                        </a>
                        <?php foreach ($categories as $category): ?>
                            <a href="forum.php?category=<?php echo $category['id']; ?>" 
                               class="list-group-item list-group-item-action <?php echo $category_filter == $category['id'] ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($category['name']); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Forum Rules -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="fas fa-gavel me-2"></i>Forum Guidelines</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Be respectful to all members</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Stay on topic</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>No spam or self-promotion</li>
                        <li class="mb-2"><i class="fas fa-check text-success me-2"></i>Use appropriate language</li>
                        <li class="mb-0"><i class="fas fa-check text-success me-2"></i>Help maintain a positive environment</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Voting functionality
document.addEventListener('DOMContentLoaded', function() {
    const voteButtons = document.querySelectorAll('.vote-btn');
    
    voteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const postId = this.dataset.postId;
            const voteType = this.dataset.vote;
            
            fetch('ajax/vote.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    post_id: postId,
                    vote_type: voteType
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update vote counts
                    const voteContainer = this.closest('.vote-buttons');
                    const upvoteCount = voteContainer.querySelector('.text-success');
                    const downvoteCount = voteContainer.querySelector('.text-danger');
                    
                    upvoteCount.textContent = data.upvotes;
                    downvoteCount.textContent = data.downvotes;
                    
                    // Update button states
                    voteContainer.querySelectorAll('.vote-btn').forEach(btn => {
                        btn.classList.remove('active');
                    });
                    
                    if (data.user_vote) {
                        this.classList.add('active');
                    }
                } else {
                    alert(data.message || 'Error voting. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error voting. Please try again.');
            });
        });
    });
});
</script>

<?php include 'includes/footer.php'; ?>