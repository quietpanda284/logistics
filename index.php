<?php
// ---------------------------------------------------------
// DEBUG MODE: FORCE ERRORS TO SHOW
// ---------------------------------------------------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

echo "";

// 1. Start Session
session_start();

// 2. Define BASE_URL (Fixes the "undefined constant" error in header.php)
// Since we are in the root folder, we can leave this empty or set to '.'
define('BASE_URL', '.'); 

echo "";
require_once 'db.php'; 

// 3. Auth + DB
$db = new Database();
$conn = $db->getConnection();
$currentUser = null;
if (isset($_SESSION['user_id'])) {
    $stmt = $conn->prepare("SELECT user_id, username, email FROM users WHERE user_id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $currentUser = $stmt->fetch();
    if (!$currentUser) {
        unset($_SESSION['user_id']);
    }
}

// 4. Get Page
$page = isset($_GET['page']) ? $_GET['page'] : 'home';
echo "";

// 5. Public pages and auth redirect
$publicPages = ['login', 'register'];
if ($page === 'logout') {
    session_destroy();
    header("Location: index.php?page=home");
    exit;
}
// Allow users to see dashboard and all pages even when not logged in

// 6. Load Header (skip for login/register/api)
if (!in_array($page, ['login','register','api_search'])) {
    if (file_exists('header.php')) {
        include 'header.php'; 
    } else {
        die("<h1 style='color:red'>CRITICAL ERROR: header.php is missing!</h1>");
    }
}

// 7. Router
echo "";
switch ($page) {
    case 'home':
        if (file_exists('home.php')) {
            include 'home.php';
        } else {
            echo "<h1 style='color:red'>Error: home.php not found!</h1>";
        }
        break;
        
    case 'create_job':    
        include 'create_job.php';
        break;
        
    case 'search_jobs':   
        include 'search_jobs.php';
        break;

    case 'api_search':    
        include 'api_search.php';
        break;

    case 'manage_sites':   
        include 'manage_sites.php';
        break;
        
    case 'edit_site':      
        include 'edit_site.php';
        break;

    case 'login':
        include 'login.php';
        break;

    case 'register':
        include 'register.php';
        break;

    case 'profile':
        include 'profile.php';
        break;

    default:
        echo "<div class='container mt-5 text-center'><h1>404 - Page Not Found</h1><p>The page '$page' does not exist.</p></div>";
        break;
}

// 8. Load Footer
if (!in_array($page, ['login','register','api_search'])) {
    if (file_exists('footer.php')) {
        include 'footer.php'; 
    } else {
        echo "<h3 style='color:red'>Warning: footer.php is missing.</h3>";
    }
}
?>