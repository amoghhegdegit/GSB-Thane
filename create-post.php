<?php
require_once 'config/config.php';
require_once 'config/database.php';

$page_title = 'Create Post';

// Check if user has permission to create posts
$currentUser = getCurrentUser();
if (!$currentUser || !hasPermission($currentUser, 'create_posts')) {
    header('Location: forum.php?error=access_denied');
    exit;
}

$error = '';
$success = '';

// Get categories
try {
    $db = new Database();
    $categories = $db->select('categories');
} catch(Exception $e) {
    $categories = [];
}

// Handle post creation
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!verifyCSRFToken($_POST['csrf_token'])) {
        $error = 'Invalid request. Please try again.';
    } else {
        $title = sanitizeInput($_POST['title']);
        $content = sanitizeInput($_POST['content']);
        $category_id = (int)$_POST['category_id'];

        // Validation
        if (empty($title) || empty($content) || empty($category_id)) {
            $error = 'Please fill in all required fields.';
        } elseif (strlen($title) < 5) {
            $error = 'Title must be at least 5 characters long.';
        } elseif (strlen($content) < 10) {
            $error = 'Content must be at least 10 characters long.';
        } else {
            try {
                // Check if category exists
                $categoryExists = false;
                foreach ($categories as $cat) {
                    if ($cat['id'] == $category_id) {
                        $categoryExists = true;
                        break;
                    }
                }
                
                if (!$categoryExists) {
                    $error = 'Invalid category selected.';
                } else {
                    // Create post
                    $posts = $db->select('posts');
                    $newId = count($posts) > 0 ? max(array_column($posts, 'id')) + 1 : 1;
                    
                    $newPost = [
                        'id' => $newId,
                        'user_id' => $_SESSION['user_id'],
                        'category_id' => $category_id,
                        'title' => $title,
                        'content' => $content,
                        'created_at' => date('Y-m-d H:i:s'),
                        'updated_at' => date('Y-m-d H:i:s'),
                        'views' => 0,
                        'likes' => 0,
                        'dislikes' => 0
                    ];
                    
                    $posts[] = $newPost;
                    
                    if ($db->save('posts', $posts)) {
                        $success = "Post created successfully!";
                        // Redirect to the new post after a short delay
                        header("refresh:2;url=post.php?id=$newId");
                    } else {
                        $error = 'Failed to create post. Please try again.';
                    }
                }
            } catch(Exception $e) {
                $error = 'Database error. Please try again later.';
            }
        }
    }
}

include 'includes/header.php';
?>

<div class="container">
    <!-- Page Header -->
    <div class="row mb-4">
        <div class="col-12">
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="index.php">Home</a></li>
                    <li class="breadcrumb-item"><a href="forum.php">Forum</a></li>
                    <li class="breadcrumb-item active">Create Post</li>
                </ol>
            </nav>
            <h1><i class="fas fa-edit me-2 text-primary-custom"></i>Create New Post</h1>
            <p class="text-muted">Share your thoughts with the community</p>
        </div>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger">
            <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle me-2"></i><?php echo $success; ?>
            <div class="mt-2">
                <small class="text-muted">Redirecting to your post...</small>
            </div>
        </div>
    <?php endif; ?>

    <div class="row">
        <!-- Main Form -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fas fa-pen me-2"></i>Post Details</h5>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?php echo generateCSRFToken(); ?>">

                        <div class="mb-3">
                            <label for="category_id" class="form-label">Category *</label>
                            <select class="form-select" id="category_id" name="category_id" required>
                                <option value="">Select a category</option>
                                <?php foreach ($categories as $category): ?>
                                    <option value="<?php echo $category['id']; ?>" 
                                            <?php echo (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="title" class="form-label">Title *</label>
                            <input type="text" class="form-control" id="title" name="title" 
                                   value="<?php echo isset($_POST['title']) ? htmlspecialchars($_POST['title']) : ''; ?>"
                                   placeholder="Enter a descriptive title for your post" 
                                   maxlength="255" required>
                            <div class="form-text">Minimum 5 characters, maximum 255 characters</div>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content *</label>
                            <textarea class="form-control" id="content" name="content" rows="10" 
                                      placeholder="Write your post content here..." required><?php echo isset($_POST['content']) ? htmlspecialchars($_POST['content']) : ''; ?></textarea>
                            <div class="form-text">Minimum 10 characters. You can use line breaks for formatting.</div>
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="forum.php" class="btn btn-outline-secondary">
                                <i class="fas fa-arrow-left me-2"></i>Back to Forum
                            </a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane me-2"></i>Create Post
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar -->
        <div class="col-lg-4">
            <!-- Posting Guidelines -->
            <div class="card mb-4">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0"><i class="fas fa-info-circle me-2"></i>Posting Guidelines</h6>
                </div>
                <div class="card-body">
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Be respectful and courteous
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Choose the appropriate category
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Use clear and descriptive titles
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Provide detailed content
                        </li>
                        <li class="mb-2">
                            <i class="fas fa-check text-success me-2"></i>
                            Stay on topic
                        </li>
                        <li class="mb-0">
                            <i class="fas fa-times text-danger me-2"></i>
                            No spam or inappropriate content
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Categories Info -->
            <div class="card">
                <div class="card-header bg-secondary text-white">
                    <h6 class="mb-0"><i class="fas fa-tags me-2"></i>Available Categories</h6>
                </div>
                <div class="card-body">
                    <?php if (empty($categories)): ?>
                        <p class="text-muted mb-0">No categories available</p>
                    <?php else: ?>
                        <div class="row">
                            <?php foreach ($categories as $category): ?>
                                <div class="col-12 mb-2">
                                    <span class="badge bg-light text-dark border">
                                        <?php echo htmlspecialchars($category['name']); ?>
                                    </span>
                                    <?php if (!empty($category['description'])): ?>
                                        <br><small class="text-muted"><?php echo htmlspecialchars($category['description']); ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const titleInput = document.getElementById('title');
    const contentTextarea = document.getElementById('content');
    
    // Character count for title
    titleInput.addEventListener('input', function() {
        const length = this.value.length;
        const maxLength = 255;
        const remaining = maxLength - length;
        
        // You can add character count display here if needed
    });
    
    // Auto-resize textarea
    contentTextarea.addEventListener('input', function() {
        this.style.height = 'auto';
        this.style.height = this.scrollHeight + 'px';
    });
    
    // Form validation
    const form = document.querySelector('form');
    form.addEventListener('submit', function(e) {
        const title = titleInput.value.trim();
        const content = contentTextarea.value.trim();
        const category = document.getElementById('category_id').value;
        
        if (title.length < 5) {
            e.preventDefault();
            alert('Title must be at least 5 characters long.');
            titleInput.focus();
            return;
        }
        
        if (content.length < 10) {
            e.preventDefault();
            alert('Content must be at least 10 characters long.');
            contentTextarea.focus();
            return;
        }
        
        if (!category) {
            e.preventDefault();
            alert('Please select a category.');
            document.getElementById('category_id').focus();
            return;
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>