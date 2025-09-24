<?php
require_once 'config/config.php';
require_once 'config/database.php';

$post_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($post_id <= 0) {
    redirect('forum.php');
}

$error = '';
$success = '';

// Get post details
try {
    $db = new Database();
    $posts = $db->select('posts');
    $users = $db->select('users');
    $categories = $db->select('categories');
    $votes = $db->select('votes');
    
    // Find the post
    $post = null;
    foreach ($posts as $p) {
        if ($p['id'] == $post_id) {
            $post = $p;
            break;
        }
    }
    
    if (!$post) {
        redirect('forum.php');
    }
    
    // Find user info
    foreach ($users as $user) {
        if ($user['id'] == $post['user_id']) {
            $post['username'] = $user['username'];
            break;
        }
    }
    
    // Find category info
    foreach ($categories as $category) {
        if ($category['id'] == $post['category_id']) {
            $post['category_name'] = $category['name'];
            $post['category_id'] = $category['id'];
            break;
        }
    }
    
    // Find user vote if logged in
    $post['user_vote'] = null;
    if (isLoggedIn()) {
        foreach ($votes as $vote) {
            if ($vote['user_id'] == $_SESSION['user_id'] && $vote['post_id'] == $post_id) {
                $post['user_vote'] = $vote['vote_type'];
                break;
            }
        }
    }

    $page_title = $post['title'];
} catch(Exception $e) {
    redirect('forum.php');
}

// Handle comment submission
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_comment'])) {
    if (!isLoggedIn()) {
        $error = 'Please login to add comments.';
    } elseif (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $content = sanitizeInput($_POST['content']);

        if (empty($content)) {
            $error = 'Please enter a comment.';
        } elseif (strlen($content) < 3) {
            $error = 'Comment must be at least 3 characters long.';
        } else {
            try {
                $db = new Database();
                $comments = $db->select('comments');
                
                // Generate new comment ID
                $newId = 1;
                foreach ($comments as $comment) {
                    if ($comment['id'] >= $newId) {
                        $newId = $comment['id'] + 1;
                    }
                }
                
                $newComment = [
                    'id' => $newId,
                    'post_id' => $post_id,
                    'user_id' => $_SESSION['user_id'],
                    'content' => $content,
                    'created_at' => date('Y-m-d H:i:s')
                ];
                
                if ($db->save('comments', $comments)) {
                    $success = 'Comment added successfully!';
                    // Clear the form
                    $_POST['content'] = '';
                } else {
                    $error = 'Failed to add comment. Please try again.';
                }
            } catch(Exception $e) {
                $error = 'Database error. Please try again later.';
            }
        }
    }
}

// Get comments
try {
    $db = new Database();
    $allComments = $db->select('comments');
    $users = $db->select('users');
    
    // Filter comments for this post
    $postComments = array_filter($allComments, function($comment) use ($post_id) {
        return $comment['post_id'] == $post_id;
    });
    
    // Add username to each comment
    foreach ($postComments as &$comment) {
        foreach ($users as $user) {
            if ($user['id'] == $comment['user_id']) {
                $comment['username'] = $user['username'];
                break;
            }
        }
    }
    
    // Sort by created_at ASC
    usort($postComments, function($a, $b) {
        return strtotime($a['created_at']) - strtotime($b['created_at']);
    });
    
    $comments = $postComments;
} catch(Exception $e) {
    $comments = [];
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="index.php">Home</a></li>
            <li class="breadcrumb-item"><a href="forum.php">Forum</a></li>
            <li class="breadcrumb-item"><a href="forum.php?category=<?php echo $post['category_id']; ?>"><?php echo htmlspecialchars($post['category_name']); ?></a></li>
            <li class="breadcrumb-item active"><?php echo htmlspecialchars($post['title']); ?></li>
        </ol>
    </nav>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Main Content -->
        <div class="col-lg-8">
            <!-- Post -->
            <div class="card post-card mb-4">
                <div class="card-body">
                    <!-- Post Header -->
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <h1 class="h3 mb-2"><?php echo htmlspecialchars($post['title']); ?></h1>
                            <div class="post-meta">
                                <span class="badge bg-primary me-2"><?php echo htmlspecialchars($post['category_name']); ?></span>
                                <small class="text-muted">
                                    by <strong><?php echo htmlspecialchars($post['username']); ?></strong>
                                    • <?php echo timeAgo($post['created_at']); ?>
                                </small>
                            </div>
                        </div>
                        <?php if (isLoggedIn() && $_SESSION['user_id'] == $post['user_id']): ?>
                            <div class="dropdown">
                                <button class="btn btn-outline-secondary btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                    <i class="fas fa-ellipsis-v"></i>
                                </button>
                                <ul class="dropdown-menu">
                                    <li><a class="dropdown-item" href="edit-post.php?id=<?php echo $post['id']; ?>">
                                        <i class="fas fa-edit me-2"></i>Edit Post
                                    </a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li><a class="dropdown-item text-danger" href="#" onclick="deletePost(<?php echo $post['id']; ?>)">
                                        <i class="fas fa-trash me-2"></i>Delete Post
                                    </a></li>
                                </ul>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Post Content -->
                    <div class="post-content mb-3">
                        <?php echo nl2br(htmlspecialchars($post['content'])); ?>
                    </div>

                    <!-- Post Actions -->
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="post-votes">
                            <?php if (isLoggedIn()): ?>
                                <button class="btn btn-outline-success btn-sm vote-btn <?php echo $post['user_vote'] == 'up' ? 'active' : ''; ?>" 
                                        data-post-id="<?php echo $post['id']; ?>" data-vote-type="up">
                                    <i class="fas fa-arrow-up"></i> <span class="upvote-count"><?php echo $post['upvotes']; ?></span>
                                </button>
                                <button class="btn btn-outline-danger btn-sm vote-btn <?php echo $post['user_vote'] == 'down' ? 'active' : ''; ?>" 
                                        data-post-id="<?php echo $post['id']; ?>" data-vote-type="down">
                                    <i class="fas fa-arrow-down"></i> <span class="downvote-count"><?php echo $post['downvotes']; ?></span>
                                </button>
                            <?php else: ?>
                                <span class="text-muted">
                                    <i class="fas fa-arrow-up text-success"></i> <?php echo $post['upvotes']; ?>
                                    <i class="fas fa-arrow-down text-danger ms-2"></i> <?php echo $post['downvotes']; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="post-stats">
                            <small class="text-muted">
                                <i class="fas fa-comments me-1"></i><?php echo count($comments); ?> comments
                            </small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Comments Section -->
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">
                        <i class="fas fa-comments me-2"></i>Comments (<?php echo count($comments); ?>)
                    </h5>
                </div>
                <div class="card-body">
                    <!-- Add Comment Form -->
                    <?php if (isLoggedIn()): ?>
                        <form method="POST" action="" class="mb-4">
                            <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">
                            <div class="mb-3">
                                <label for="content" class="form-label">Add a comment</label>
                                <textarea class="form-control" id="content" name="content" rows="3" 
                                          placeholder="Share your thoughts..."><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                            </div>
                            <button type="submit" name="add_comment" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Post Comment
                            </button>
                        </form>
                        <hr>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <i class="fas fa-info-circle me-2"></i>
                            <a href="login.php?redirect=post.php?id=<?php echo $post_id; ?>">Login</a> to add comments.
                        </div>
                    <?php endif; ?>

                    <!-- Comments List -->
                    <?php if (empty($comments)): ?>
                        <div class="text-center py-4">
                            <i class="fas fa-comments fa-2x text-muted mb-3"></i>
                            <p class="text-muted">No comments yet. Be the first to comment!</p>
                        </div>
                    <?php else: ?>
                        <div class="comments-list">
                            <?php foreach ($comments as $comment): ?>
                                <div class="comment mb-3 pb-3 border-bottom">
                                    <div class="d-flex justify-content-between align-items-start mb-2">
                                        <div class="comment-meta">
                                            <strong><?php echo htmlspecialchars($comment['username']); ?></strong>
                                            <small class="text-muted ms-2"><?php echo timeAgo($comment['created_at']); ?></small>
                                        </div>
                                        <?php if (isLoggedIn() && $_SESSION['user_id'] == $comment['user_id']): ?>
                                            <div class="dropdown">
                                                <button class="btn btn-link btn-sm text-muted dropdown-toggle" type="button" data-bs-toggle="dropdown">
                                                    <i class="fas fa-ellipsis-v"></i>
                                                </button>
                                                <ul class="dropdown-menu">
                                                    <li><a class="dropdown-item text-danger" href="#" onclick="deleteComment(<?php echo $comment['id']; ?>)">
                                                        <i class="fas fa-trash me-2"></i>Delete
                                                    </a></li>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="comment-content">
                                        <?php echo nl2br(htmlspecialchars($comment['content'])); ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Post Author Info -->
            <div class="card mb-4">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-user me-2"></i>About the Author</h6>
                </div>
                <div class="card-body">
                    <div class="text-center">
                        <div class="avatar-circle mb-3">
                            <?php echo strtoupper(substr($post['username'], 0, 1)); ?>
                        </div>
                        <h6><?php echo htmlspecialchars($post['username']); ?></h6>
                        <small class="text-muted">Member since <?php echo date('M Y', strtotime($post['created_at'])); ?></small>
                    </div>
                </div>
            </div>

            <!-- Related Posts -->
            <div class="card">
                <div class="card-header">
                    <h6 class="mb-0"><i class="fas fa-list me-2"></i>Related Posts</h6>
                </div>
                <div class="card-body">
                    <?php
                    try {
                        // Get posts in the same category, excluding current post
                        $posts = $db->select('posts', ['category_id' => $post['category_id']], 'created_at DESC', 5);
                        $related_posts = [];
                        
                        // Get users for joining
                        $users = $db->select('users');
                        $usersById = [];
                        foreach ($users as $user) {
                            $usersById[$user['id']] = $user;
                        }
                        
                        // Filter out current post and join with users
                        foreach ($posts as $relatedPost) {
                            if ($relatedPost['id'] != $post_id && isset($usersById[$relatedPost['user_id']])) {
                                $relatedPost['username'] = $usersById[$relatedPost['user_id']]['username'];
                                $related_posts[] = $relatedPost;
                            }
                        }
                        
                        // Limit to 5 posts
                        $related_posts = array_slice($related_posts, 0, 5);
                    } catch(Exception $e) {
                        $related_posts = [];
                    }
                    ?>

                    <?php if (empty($related_posts)): ?>
                        <p class="text-muted mb-0">No related posts found.</p>
                    <?php else: ?>
                        <?php foreach ($related_posts as $related_post): ?>
                            <div class="mb-3 pb-2 border-bottom">
                                <h6 class="mb-1">
                                    <a href="post.php?id=<?php echo $related_post['id']; ?>" class="text-decoration-none">
                                        <?php echo htmlspecialchars($related_post['title']); ?>
                                    </a>
                                </h6>
                                <small class="text-muted">
                                    by <?php echo htmlspecialchars($related_post['username']); ?>
                                    • <?php echo timeAgo($related_post['created_at']); ?>
                                </small>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
.avatar-circle {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 24px;
    font-weight: bold;
    margin: 0 auto;
}

.vote-btn.active {
    background-color: var(--bs-success);
    border-color: var(--bs-success);
    color: white;
}

.vote-btn.active.btn-outline-danger {
    background-color: var(--bs-danger);
    border-color: var(--bs-danger);
}

.comment {
    transition: background-color 0.2s;
}

.comment:hover {
    background-color: rgba(0,0,0,0.02);
    border-radius: 8px;
    padding: 10px;
    margin: -10px;
}
</style>

<script>
// Voting functionality
document.addEventListener('DOMContentLoaded', function() {
    const voteButtons = document.querySelectorAll('.vote-btn');
    
    voteButtons.forEach(button => {
        button.addEventListener('click', function() {
            const postId = this.dataset.postId;
            const voteType = this.dataset.voteType;
            
            fetch('ajax/vote.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    post_id: parseInt(postId),
                    vote_type: voteType
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update vote counts
                    document.querySelector('.upvote-count').textContent = data.upvotes;
                    document.querySelector('.downvote-count').textContent = data.downvotes;
                    
                    // Update button states
                    voteButtons.forEach(btn => btn.classList.remove('active'));
                    if (data.user_vote) {
                        const activeButton = document.querySelector(`[data-vote-type="${data.user_vote}"]`);
                        if (activeButton) {
                            activeButton.classList.add('active');
                        }
                    }
                } else {
                    alert(data.message || 'An error occurred while voting.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while voting.');
            });
        });
    });
});

function deletePost(postId) {
    if (confirm('Are you sure you want to delete this post? This action cannot be undone.')) {
        // Implement post deletion
        alert('Post deletion functionality would be implemented here.');
    }
}

function deleteComment(commentId) {
    if (confirm('Are you sure you want to delete this comment?')) {
        // Implement comment deletion
        alert('Comment deletion functionality would be implemented here.');
    }
}
</script>

<?php include 'includes/footer.php'; ?>