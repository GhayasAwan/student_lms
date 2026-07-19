<?php
require_once 'config/database.php';

$conn = getConnection();

// Store passwords in plain text
$admin_pass = 'admin123';
$instructor_pass = 'instructor123';
$student_pass = 'student123';

// Create sample users
$users = array(
    array('admin', 'admin@lms.edu', $admin_pass, 'System Admin', 'admin'),
    array('instructor1', 'instructor1@lms.edu', $instructor_pass, 'John Smith', 'instructor'),
    array('instructor2', 'instructor2@lms.edu', $instructor_pass, 'Sarah Johnson', 'instructor'),
    array('student1', 'student1@lms.edu', $student_pass, 'Alice Brown', 'student'),
    array('student2', 'student2@lms.edu', $student_pass, 'Bob Wilson', 'student'),
    array('student3', 'student3@lms.edu', $student_pass, 'Charlie Davis', 'student'),
);

foreach ($users as $user) {
    // Check if user already exists
    $check_stmt = $conn->prepare("SELECT id FROM users WHERE username = ? OR email = ?");
    $check_stmt->bind_param("ss", $user[0], $user[1]);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();
    
    if ($check_result->num_rows == 0) {
        $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sssss", $user[0], $user[1], $user[2], $user[3], $user[4]);
        $stmt->execute();
        $stmt->close();
    }
    
    $check_stmt->close();
}

echo "Sample users created successfully!<br>";

// Create sample courses
$courses = array(
    array('CS101', 'Introduction to Programming', 1, 'Learn basic programming concepts'),
    array('CS201', 'Data Structures', 1, 'Advanced programming concepts'),
    array('MATH101', 'Calculus I', 2, 'Fundamental calculus concepts'),
);

foreach ($courses as $course) {
    $stmt = $conn->prepare("INSERT INTO courses (course_code, title, instructor_id, description, is_published) VALUES (?, ?, ?, ?, TRUE)");
    $stmt->bind_param("ssis", $course[0], $course[1], $course[2], $course[3]);
    $stmt->execute();
}

echo "Sample courses created successfully!<br>";

// Create enrollments
$enrollments = array(
    array(4, 1), // student1 in CS101
    array(4, 2), // student1 in CS201
    array(5, 1), // student2 in CS101
    array(6, 3), // student3 in MATH101
);

foreach ($enrollments as $enrollment) {
    $stmt = $conn->prepare("INSERT INTO enrollments (student_id, course_id) VALUES (?, ?)");
    $stmt->bind_param("ii", $enrollment[0], $enrollment[1]);
    $stmt->execute();
}

echo "Sample enrollments created successfully!<br>";

closeConnection($conn);
echo "<h3>Database setup completed!</h3>";
echo "<a href='auth/login.php'>Go to Login Page</a>";
?>