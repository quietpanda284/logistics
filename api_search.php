<?php
// api_search.php
// This file returns JSON data for the AJAX Search

// 1. Connect to DB
require_once 'db.php';
$db = new Database();
$conn = $db->getConnection();

// 2. Initialize Query Builder
// We select everything we need for the table
$sql = "SELECT 
            j.job_id, 
            g.name as good_name, 
            g.is_hazardous, 
            (g.weight_per_unit_kg * j.quantity) AS weight_kg,
            s1.site_name as pickup_name, 
            s2.site_name as dropoff_name, 
            j.deadline_date, 
            j.job_status
        FROM jobs j
        JOIN goods g ON j.good_id = g.good_id
        JOIN sites s1 ON j.pickup_site_id = s1.site_id
        JOIN sites s2 ON j.dropoff_site_id = s2.site_id
        WHERE 1=1"; // '1=1' allows us to simply append 'AND ...' conditions below

$params = [];

// 3. Apply Filters based on Input
// Filter by Status (if provided) - supports comma-separated
if (!empty($_GET['status'])) {
    $statuses = array_filter(explode(',', $_GET['status']));
    if (count($statuses) > 0) {
        $placeholders = [];
        foreach ($statuses as $idx => $st) {
            $key = ":status_$idx";
            $placeholders[] = $key;
            $params[$key] = trim($st);
        }
        $sql .= " AND j.job_status IN (" . implode(',', $placeholders) . ")";
    }
}

// Filter by free-text search (job id, cargo, locations)
if (!empty($_GET['q'])) {
    $sql .= " AND (j.job_id LIKE :q OR g.name LIKE :q OR s1.site_name LIKE :q OR s2.site_name LIKE :q)";
    $params[':q'] = '%' . $_GET['q'] . '%';
}

// Filter by Hazardous
if (isset($_GET['hazardous']) && $_GET['hazardous'] !== '') {
    if ($_GET['hazardous'] == '1') {
        $sql .= " AND g.is_hazardous = 1";
    } elseif ($_GET['hazardous'] == '0') {
        $sql .= " AND g.is_hazardous = 0";
    }
}

// Filter by Site (Origin)
if (!empty($_GET['site_id'])) {
    $sql .= " AND j.pickup_site_id = :site";
    $params[':site'] = $_GET['site_id'];
}

// Filter by Date Range (Deadline)
if (!empty($_GET['date_from'])) {
    $sql .= " AND j.deadline_date >= :date_from";
    $params[':date_from'] = $_GET['date_from'];
}
if (!empty($_GET['date_to'])) {
    $sql .= " AND j.deadline_date <= :date_to";
    $params[':date_to'] = $_GET['date_to'];
}

// Order by based on sort param (safe whitelist)
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'deadline_asc';
$orderClause = " ORDER BY j.deadline_date ASC";

if ($sort === 'deadline_desc') {
    $orderClause = " ORDER BY j.deadline_date DESC";
}

$sql .= $orderClause;

// 4. Execute and Return JSON
try {
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    $jobs = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Set Header to JSON (Critical for AJAX marks)
    header('Content-Type: application/json');
    echo json_encode($jobs);

} catch (PDOException $e) {
    echo json_encode(['error' => $e->getMessage()]);
}
?>