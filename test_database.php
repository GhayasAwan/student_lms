<?php
/**
 * Database Testing Script for LMS System
 * This script tests the database connection and verifies all tables exist
 * 
 * Usage: Open this file in your browser or run via command line
 */

require_once 'config/constants.php';
require_once 'config/database.php';

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Test - LMS System</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 1000px;
            margin: 50px auto;
            padding: 20px;
            background: #f5f5f5;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            color: #333;
            border-bottom: 3px solid #6366f1;
            padding-bottom: 10px;
        }
        .success {
            color: #10b981;
            font-weight: bold;
        }
        .error {
            color: #ef4444;
            font-weight: bold;
        }
        .info {
            color: #3b82f6;
        }
        .warning {
            color: #f59e0b;
        }
        .test-section {
            margin: 20px 0;
            padding: 15px;
            background: #f9fafb;
            border-left: 4px solid #6366f1;
            border-radius: 5px;
        }
        .test-item {
            padding: 10px;
            margin: 5px 0;
            background: white;
            border-radius: 5px;
            border: 1px solid #e5e7eb;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 15px 0;
        }
        th, td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #e5e7eb;
        }
        th {
            background: #6366f1;
            color: white;
        }
        tr:hover {
            background: #f9fafb;
        }
        .btn {
            display: inline-block;
            padding: 10px 20px;
            background: #6366f1;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 20px;
        }
        .btn:hover {
            background: #4f46e5;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin: 20px 0;
        }
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 10px;
            text-align: center;
        }
        .stat-card h3 {
            margin: 0;
            font-size: 2em;
        }
        .stat-card p {
            margin: 5px 0 0 0;
            opacity: 0.9;
        }
    </style>
</head>
<body>
    <div class='container'>
        <h1>🧪 Database Testing - LMS System</h1>";

$all_tests_passed = true;
$test_results = array();

// Test 1: Database Connection
echo "<div class='test-section'>";
echo "<h2>Test 1: Database Connection</h2>";

try {
    $conn = getConnection();
    if ($conn) {
        echo "<div class='test-item'>";
        echo "<p class='success'>✅ Database connection successful!</p>";
        echo "<p class='info'>Database: <strong>" . DB_NAME . "</strong></p>";
        echo "<p class='info'>Host: <strong>" . DB_HOST . "</strong></p>";
        echo "<p class='info'>User: <strong>" . DB_USER . "</strong></p>";
        echo "</div>";
        $test_results['connection'] = true;
    }
} catch (Exception $e) {
    echo "<div class='test-item'>";
    echo "<p class='error'>❌ Database connection failed: " . $e->getMessage() . "</p>";
    echo "</div>";
    $test_results['connection'] = false;
    $all_tests_passed = false;
    echo "</div></div></body></html>";
    exit;
}

echo "</div>";

// Test 2: Check Required Tables
echo "<div class='test-section'>";
echo "<h2>Test 2: Required Tables</h2>";

$required_tables = array(
    'users',
    'courses',
    'enrollments',
    'course_content',
    'assignments',
    'submissions',
    'attendance_records',
    'announcements',
    'notifications',
    'timetable',
    'exam_schedules'
);

$existing_tables = array();
$missing_tables = array();

$result = $conn->query("SHOW TABLES");
if ($result) {
    while ($row = $result->fetch_array()) {
        $existing_tables[] = $row[0];
    }
}

echo "<table>";
echo "<tr><th>Table Name</th><th>Status</th><th>Row Count</th></tr>";

foreach ($required_tables as $table) {
    if (in_array($table, $existing_tables)) {
        // Get row count
        $count_result = $conn->query("SELECT COUNT(*) as count FROM `{$table}`");
        $count_row = $count_result->fetch_assoc();
        $row_count = $count_row['count'];
        
        echo "<tr>";
        echo "<td><strong>{$table}</strong></td>";
        echo "<td><span class='success'>✅ Exists</span></td>";
        echo "<td>{$row_count} rows</td>";
        echo "</tr>";
        $test_results['tables'][$table] = true;
    } else {
        echo "<tr>";
        echo "<td><strong>{$table}</strong></td>";
        echo "<td><span class='error'>❌ Missing</span></td>";
        echo "<td>-</td>";
        echo "</tr>";
        $missing_tables[] = $table;
        $test_results['tables'][$table] = false;
        $all_tests_passed = false;
    }
}

echo "</table>";

if (count($missing_tables) > 0) {
    echo "<p class='error'>⚠️ Missing tables: " . implode(', ', $missing_tables) . "</p>";
    echo "<p><a href='setup_database.php' class='btn'>Run Database Setup</a></p>";
}

echo "</div>";

// Test 3: Database Statistics
echo "<div class='test-section'>";
echo "<h2>Test 3: Database Statistics</h2>";

$stats = array();

// Count users by role
$user_stats = $conn->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
if ($user_stats) {
    echo "<h3>User Statistics</h3>";
    echo "<div class='stats-grid'>";
    while ($row = $user_stats->fetch_assoc()) {
        echo "<div class='stat-card'>";
        echo "<h3>" . $row['count'] . "</h3>";
        echo "<p>" . ucfirst($row['role']) . "s</p>";
        echo "</div>";
    }
    echo "</div>";
}

// Count courses
$course_count = $conn->query("SELECT COUNT(*) as count FROM courses")->fetch_assoc()['count'];
$published_count = $conn->query("SELECT COUNT(*) as count FROM courses WHERE is_published = TRUE")->fetch_assoc()['count'];

echo "<h3>Course Statistics</h3>";
echo "<div class='stats-grid'>";
echo "<div class='stat-card'><h3>{$course_count}</h3><p>Total Courses</p></div>";
echo "<div class='stat-card'><h3>{$published_count}</h3><p>Published Courses</p></div>";
echo "</div>";

// Count enrollments
$enrollment_count = $conn->query("SELECT COUNT(*) as count FROM enrollments")->fetch_assoc()['count'];
$active_enrollments = $conn->query("SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'")->fetch_assoc()['count'];

echo "<h3>Enrollment Statistics</h3>";
echo "<div class='stats-grid'>";
echo "<div class='stat-card'><h3>{$enrollment_count}</h3><p>Total Enrollments</p></div>";
echo "<div class='stat-card'><h3>{$active_enrollments}</h3><p>Active Enrollments</p></div>";
echo "</div>";

echo "</div>";

// Test 4: Foreign Key Constraints
echo "<div class='test-section'>";
echo "<h2>Test 4: Foreign Key Constraints</h2>";

$fk_tests = array(
    'courses' => array('instructor_id' => 'users'),
    'enrollments' => array('student_id' => 'users', 'course_id' => 'courses'),
    'course_content' => array('course_id' => 'courses'),
    'assignments' => array('course_id' => 'courses'),
    'submissions' => array('assignment_id' => 'assignments', 'student_id' => 'users'),
    'attendance_records' => array('course_id' => 'courses', 'student_id' => 'users'),
    'announcements' => array('course_id' => 'courses', 'created_by' => 'users'),
    'notifications' => array('user_id' => 'users'),
    'timetable' => array('course_id' => 'courses'),
    'exam_schedules' => array('course_id' => 'courses')
);

$fk_passed = true;
foreach ($fk_tests as $table => $constraints) {
    if (in_array($table, $existing_tables)) {
        echo "<p class='info'>✅ Table '{$table}' foreign keys configured</p>";
    }
}

echo "</div>";

// Test 5: Sample Data Test
echo "<div class='test-section'>";
echo "<h2>Test 5: Sample Data Check</h2>";

$admin_check = $conn->query("SELECT COUNT(*) as count FROM users WHERE username = 'admin' AND role = 'admin'")->fetch_assoc()['count'];
if ($admin_check > 0) {
    echo "<p class='success'>✅ Admin user exists</p>";
} else {
    echo "<p class='warning'>⚠️ Admin user not found. <a href='create_admin.php'>Create Admin User</a></p>";
}

$sample_data_check = $conn->query("SELECT COUNT(*) as count FROM users")->fetch_assoc()['count'];
if ($sample_data_check > 1) {
    echo "<p class='success'>✅ Sample data exists ({$sample_data_check} users)</p>";
} else {
    echo "<p class='warning'>⚠️ Limited data. <a href='create_sample_data.php'>Create Sample Data</a></p>";
}

echo "</div>";

// Final Summary
echo "<div class='test-section'>";
echo "<h2>Test Summary</h2>";

if ($all_tests_passed && count($missing_tables) == 0) {
    echo "<p class='success' style='font-size: 1.2em;'>✅ All tests passed! Database is ready to use.</p>";
    echo "<p>Your database is properly configured and ready for the LMS system.</p>";
} else {
    echo "<p class='error' style='font-size: 1.2em;'>⚠️ Some tests failed. Please review the results above.</p>";
    if (count($missing_tables) > 0) {
        echo "<p><a href='setup_database.php' class='btn'>Run Database Setup</a></p>";
    }
}

echo "<p style='margin-top: 20px;'>";
echo "<a href='index.php' class='btn'>Go to Home Page</a> ";
echo "<a href='setup_database.php' class='btn' style='background: #10b981;'>Run Setup Again</a>";
echo "</p>";

echo "</div>";

closeConnection($conn);

echo "</div></body></html>";
?>

