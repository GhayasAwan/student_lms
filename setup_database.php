<?php
/**
 * Database Setup Script for LMS System
 * This script creates the database "lms_db" and all required tables
 * 
 * Usage: Open this file in your browser or run via command line
 */

require_once 'config/constants.php';

// Database connection without selecting database
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS);

// Check connection
if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

echo "<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1.0'>
    <title>Database Setup - LMS System</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 900px;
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
        .step {
            margin: 20px 0;
            padding: 15px;
            background: #f9fafb;
            border-left: 4px solid #6366f1;
        }
        .table-list {
            list-style: none;
            padding: 0;
        }
        .table-list li {
            padding: 8px;
            margin: 5px 0;
            background: #e0e7ff;
            border-radius: 5px;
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
    </style>
</head>
<body>
    <div class='container'>
        <h1>🗄️ LMS Database Setup</h1>";

// Step 1: Create Database
echo "<div class='step'>";
echo "<h3>Step 1: Creating Database</h3>";
$sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
if ($conn->query($sql) === TRUE) {
    echo "<p class='success'>✅ Database '" . DB_NAME . "' created successfully or already exists.</p>";
} else {
    echo "<p class='error'>❌ Error creating database: " . $conn->error . "</p>";
    $conn->close();
    exit;
}
echo "</div>";

// Select the database
$conn->select_db(DB_NAME);

// Step 2: Create Tables
echo "<div class='step'>";
echo "<h3>Step 2: Creating Tables</h3>";

$tables = array();

// Users table
$tables['users'] = "CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('admin', 'instructor', 'student') NOT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Courses table
$tables['courses'] = "CREATE TABLE IF NOT EXISTS courses (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_code VARCHAR(20) NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    instructor_id INT NOT NULL,
    credits INT DEFAULT 3,
    max_students INT DEFAULT 30,
    start_date DATE,
    is_published BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (instructor_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Enrollments table
$tables['enrollments'] = "CREATE TABLE IF NOT EXISTS enrollments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    student_id INT NOT NULL,
    course_id INT NOT NULL,
    enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    enrolled_date DATE,
    status ENUM('active', 'completed', 'dropped') DEFAULT 'active',
    grade DECIMAL(5, 2) NULL,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    UNIQUE (student_id, course_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Course content table
$tables['course_content'] = "CREATE TABLE IF NOT EXISTS course_content (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    content_type ENUM('text', 'video', 'file') NOT NULL,
    content_path TEXT,
    content_order INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Assignments table
$tables['assignments'] = "CREATE TABLE IF NOT EXISTS assignments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    due_date DATETIME,
    max_score DECIMAL(5, 2) DEFAULT 100,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Submissions table
$tables['submissions'] = "CREATE TABLE IF NOT EXISTS submissions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    assignment_id INT NOT NULL,
    student_id INT NOT NULL,
    submission_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    file_path VARCHAR(255),
    score DECIMAL(5, 2) NULL,
    feedback TEXT,
    FOREIGN KEY (assignment_id) REFERENCES assignments(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE (assignment_id, student_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Attendance records table
$tables['attendance_records'] = "CREATE TABLE IF NOT EXISTS attendance_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    student_id INT NOT NULL,
    attendance_date DATE NOT NULL,
    status ENUM('present', 'absent') DEFAULT 'present',
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE (course_id, student_id, attendance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Announcements table
$tables['announcements'] = "CREATE TABLE IF NOT EXISTS announcements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NULL,
    title VARCHAR(255) NOT NULL,
    content TEXT NOT NULL,
    created_by INT NOT NULL,
    is_global BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Notifications table
$tables['notifications'] = "CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('info', 'success', 'warning', 'error') DEFAULT 'info',
    is_read BOOLEAN DEFAULT FALSE,
    link VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_read (user_id, is_read)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Timetable table
$tables['timetable'] = "CREATE TABLE IF NOT EXISTS timetable (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    day_of_week ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday') NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    location VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course_day (course_id, day_of_week)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Exam schedules table
$tables['exam_schedules'] = "CREATE TABLE IF NOT EXISTS exam_schedules (
    id INT AUTO_INCREMENT PRIMARY KEY,
    course_id INT NOT NULL,
    exam_type VARCHAR(50) NOT NULL,
    exam_date DATE NOT NULL,
    exam_time TIME NOT NULL,
    duration INT NOT NULL,
    location VARCHAR(255) NOT NULL,
    instructions TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course_exam (course_id, exam_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";

// Create all tables
$created_tables = array();
$failed_tables = array();

foreach ($tables as $table_name => $sql) {
    if ($conn->query($sql) === TRUE) {
        $created_tables[] = $table_name;
        echo "<p class='success'>✅ Table '{$table_name}' created successfully.</p>";
    } else {
        $failed_tables[] = $table_name;
        echo "<p class='error'>❌ Error creating table '{$table_name}': " . $conn->error . "</p>";
    }
}

echo "</div>";

// Step 3: Summary
echo "<div class='step'>";
echo "<h3>Step 3: Setup Summary</h3>";
echo "<p class='info'><strong>Database:</strong> " . DB_NAME . "</p>";
echo "<p class='info'><strong>Host:</strong> " . DB_HOST . "</p>";
echo "<p class='info'><strong>Tables Created:</strong> " . count($created_tables) . " / " . count($tables) . "</p>";

if (count($created_tables) > 0) {
    echo "<p><strong>Created Tables:</strong></p>";
    echo "<ul class='table-list'>";
    foreach ($created_tables as $table) {
        echo "<li>✅ {$table}</li>";
    }
    echo "</ul>";
}

if (count($failed_tables) > 0) {
    echo "<p class='error'><strong>Failed Tables:</strong></p>";
    echo "<ul class='table-list'>";
    foreach ($failed_tables as $table) {
        echo "<li>❌ {$table}</li>";
    }
    echo "</ul>";
}

if (count($failed_tables) == 0) {
    echo "<p class='success'><strong>✅ Database setup completed successfully!</strong></p>";
    echo "<p>You can now:</p>";
    echo "<ul>";
    echo "<li><a href='create_admin.php'>Create Admin User</a></li>";
    echo "<li><a href='create_sample_data.php'>Create Sample Data</a></li>";
    echo "<li><a href='test_database.php'>Test Database</a></li>";
    echo "<li><a href='index.php'>Go to Home Page</a></li>";
    echo "</ul>";
} else {
    echo "<p class='error'><strong>⚠️ Some tables failed to create. Please check the errors above.</strong></p>";
}

echo "</div>";

$conn->close();

echo "</div></body></html>";
?>

