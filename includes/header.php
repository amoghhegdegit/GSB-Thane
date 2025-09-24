<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . ' - ' . SITE_NAME : SITE_NAME; ?></title>
    <meta name="description" content="<?php echo SITE_DESCRIPTION; ?>">
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?php echo SITE_URL; ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold" href="<?php echo SITE_URL; ?>">
                <i class="fas fa-om me-2"></i><?php echo SITE_NAME; ?>
            </a>
            
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>">
                            <i class="fas fa-home me-1"></i>Home
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/forum.php">
                            <i class="fas fa-comments me-1"></i>Forum
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/bookings.php">
                            <i class="fas fa-calendar-alt me-1"></i>Book Pooja/Seva
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="<?php echo SITE_URL; ?>/membership.php">
                            <i class="fas fa-users me-1"></i>Membership
                        </a>
                    </li>
                </ul>
                
                <ul class="navbar-nav">
                    <!-- Dark Mode Toggle -->
                    <li class="nav-item me-2">
                        <button class="btn btn-outline-light dark-mode-toggle" id="darkModeToggle" title="Toggle Dark Mode">
                            <i class="fas fa-sun" id="lightIcon"></i>
                            <i class="fas fa-moon" id="darkIcon" style="display: none;"></i>
                        </button>
                    </li>
                    <?php if (isLoggedIn()): ?>
                        <?php 
                        require_once __DIR__ . '/../config/database.php';
                        $headerUser = getCurrentUser();
                        $userRole = getUserRole($headerUser);
                        ?>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown">
                                <i class="fas fa-user me-1"></i><?php echo $_SESSION['username']; ?>
                                <span class="badge bg-warning text-dark ms-1"><?php echo $_SESSION['karma_points']; ?></span>
                                <span class="badge bg-<?php echo $userRole === 'admin' ? 'danger' : ($userRole === 'moderator' ? 'warning' : ($userRole === 'editor' ? 'info' : ($userRole === 'premium' ? 'success' : 'secondary'))); ?> ms-1">
                                    <?php echo getRoleName($userRole); ?>
                                </span>
                            </a>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/profile.php">
                                    <i class="fas fa-user-circle me-2"></i>Profile
                                </a></li>
                                <?php if (hasPermission($headerUser, 'book_services')): ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/my-bookings.php">
                                    <i class="fas fa-calendar me-2"></i>My Bookings
                                </a></li>
                                <?php endif; ?>
                                <?php if (hasPermission($headerUser, 'create_posts')): ?>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/my-posts.php">
                                    <i class="fas fa-edit me-2"></i>My Posts
                                </a></li>
                                <?php endif; ?>
                                <?php if (in_array($userRole, ['admin', 'moderator', 'cashier'])): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><h6 class="dropdown-header">Financial</h6></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/financial-dashboard.php">
                                    <i class="fas fa-chart-line me-2"></i>Financial Dashboard
                                </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/generate-invoice.php">
                                    <i class="fas fa-file-invoice me-2"></i>Generate Invoice
                                </a></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/generate-receipt.php">
                                    <i class="fas fa-receipt me-2"></i>Generate Receipt
                                </a></li>
                                <?php endif; ?>
                                <?php if (in_array($userRole, ['admin', 'moderator'])): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><h6 class="dropdown-header">Tickets</h6></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/ticket-scanner.php">
                                    <i class="fas fa-qrcode me-2"></i>QR Code Scanner
                                </a></li>
                                <?php endif; ?>
                                <?php if (hasPermission($headerUser, 'moderate_comments')): ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/admin-panel.php">
                                    <i class="fas fa-users-cog me-2"></i>Role Management
                                </a></li>
                                <?php endif; ?>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?php echo SITE_URL; ?>/logout.php">
                                    <i class="fas fa-sign-out-alt me-2"></i>Logout
                                </a></li>
                            </ul>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/login.php">
                                <i class="fas fa-sign-in-alt me-1"></i>Login
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="<?php echo SITE_URL; ?>/register.php">
                                <i class="fas fa-user-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="py-4">