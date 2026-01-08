<?php
echo "<h1>System Status Check</h1>";

// 1. Check PHP Version
echo "<p>PHP Version: " . phpversion() . "</p>";

// 2. Test Database Connection
require_once 'db.php';
$db = new Database();
$conn = $db->getConnection();

if ($conn) {
    echo "<p style='color:green; font-weight:bold;'>✅ Database Connection Successful!</p>";
    
    // 3. Test Query
    try {
        $test = $conn->query("SELECT count(*) as total FROM jobs");
        $result = $test->fetch();
        echo "<p>✅ Found <strong>" . $result['total'] . "</strong> jobs in the database.</p>";
    } catch (Exception $e) {
        echo "<p style='color:red;'>❌ Database Connected, but Query Failed: " . $e->getMessage() . "</p>";
        echo "<p>Did you run the SQL script in PHPMyAdmin?</p>";
    }
} else {
    echo "<p style='color:red; font-weight:bold;'>❌ Database Connection Failed.</p>";
    echo "<p>Check your username/password in db.php.</p>";
}
?>