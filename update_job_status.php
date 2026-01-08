<?php
// update_job_status.php
// API endpoint to update job status

header('Content-Type: application/json');

require_once 'db.php';

// Check if user is logged in
session_start();
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'error' => 'Please login to update job status']);
    exit;
}

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
    exit;
}

// Get and validate input
$job_id = isset($_POST['job_id']) ? (int)$_POST['job_id'] : 0;
$new_status = isset($_POST['status']) ? $_POST['status'] : '';

// Validate job ID
if ($job_id <= 0) {
    echo json_encode(['success' => false, 'error' => 'Invalid job ID']);
    exit;
}

// Validate status
$valid_statuses = ['Pending', 'In Transit', 'Completed', 'Cancelled'];
if (!in_array($new_status, $valid_statuses)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status']);
    exit;
}

try {
    $db = new Database();
    $conn = $db->getConnection();
    
    // Check if job exists
    $check_stmt = $conn->prepare("SELECT job_id FROM jobs WHERE job_id = ?");
    $check_stmt->execute([$job_id]);
    if ($check_stmt->rowCount() === 0) {
        echo json_encode(['success' => false, 'error' => 'Job not found']);
        exit;
    }
    
    // Update job status
    $update_stmt = $conn->prepare("UPDATE jobs SET job_status = ? WHERE job_id = ?");
    $success = $update_stmt->execute([$new_status, $job_id]);
    
    if ($success) {
        echo json_encode(['success' => true, 'message' => 'Job status updated successfully']);
    } else {
        echo json_encode(['success' => false, 'error' => 'Failed to update job status']);
    }
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'error' => 'Database error: ' . $e->getMessage()]);
}
?>