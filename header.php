<?php
// templates/header.php
// Determine active page for highlighting the sidebar
$activePage = isset($page) ? $page : 'home';
$quickQuery = isset($_GET['q']) ? htmlspecialchars($_GET['q']) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Logistics Manager</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    
    <link rel="stylesheet" href="style.css">
    
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
</head>
<body>

<nav class="sidebar" id="sidebar">
    <div class="sidebar-logo">
        <span>Logistics Dashboard</span>
    </div>
    
    <div class="nav flex-column">
        <a href="index.php?page=home" class="nav-link <?php echo ($activePage == 'home') ? 'active' : ''; ?>">
            <i class="fas fa-th-large"></i> Dashboard
        </a>
        
        <a href="index.php?page=create_job" class="nav-link <?php echo ($activePage == 'create_job') ? 'active' : ''; ?>">
            <i class="fas fa-box"></i> New Job
        </a>
        
        <a href="index.php?page=search_jobs" class="nav-link <?php echo ($activePage == 'search_jobs') ? 'active' : ''; ?>">
            <i class="fas fa-search"></i> Search & Reports
        </a>
        
        <a href="index.php?page=manage_sites" class="nav-link <?php echo ($activePage == 'manage_sites') ? 'active' : ''; ?>">
            <i class="fas fa-map-marker-alt"></i> Site Management
        </a>
    </div>
    
    <div class="sidebar-user-section">
        <div class="user-profile">
            <i class="fas fa-user"></i>
            <div class="user-info">
                <div class="user-role"><?php echo $currentUser ? htmlspecialchars($currentUser['username']) : 'Guest'; ?></div>
                <div class="user-email"><?php echo $currentUser ? htmlspecialchars($currentUser['email']) : 'Not signed in'; ?></div>
            </div>
        </div>
        <?php if ($currentUser): ?>
            <a href="index.php?page=logout" class="nav-link logout-link">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        <?php else: ?>
            <a href="index.php?page=login" class="nav-link login-link">
                <i class="fas fa-user-circle"></i> Login
            </a>
        <?php endif; ?>
    </div>
</nav>

<div class="main-content" id="content">
    
    <nav class="top-header navbar navbar-expand-lg navbar-dark bg-transparent mb-4 p-0">
        <div class="container-fluid p-0">
            <button class="btn btn-outline-secondary mobile-toggle d-none" id="sidebarCollapse">
                <i class="fas fa-bars"></i>
            </button>

            <form class="quick-search-container" action="index.php" method="get">
                <input type="hidden" name="page" value="search_jobs">
                <input type="text" name="q" class="quick-search-input" placeholder="Quick Search..." value="<?php echo $quickQuery; ?>">
            </form>

            <div class="ms-auto d-flex align-items-center">
                <a class="user-profile-icon" href="index.php?page=profile" title="Profile">
                    <i class="fas fa-user-circle fa-2x"></i>
                </a>
            </div>
        </div>
    </nav>