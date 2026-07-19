<?php
require_once 'config/constants.php';
// Landing page - always shows regardless of login status
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Modern Learning Management System (LMS) - Comprehensive platform for education management, course delivery, assignments, grading, and student tracking.">
    <meta name="keywords" content="LMS, Learning Management System, Education, Online Learning, Course Management, Student Portal">
    <meta name="author" content="<?php echo SITE_NAME; ?>">
    <title><?php echo SITE_NAME; ?> - Modern Learning Management Platform</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- AOS Animation Library -->
    <link href="https://unpkg.com/aos@2.3.1/dist/aos.css" rel="stylesheet">
    <!-- Custom Landing CSS -->
    <link rel="stylesheet" href="assets/css/landing.css">
</head>
<body>

    <!-- Navigation -->
    <?php include 'includes/landing_navbar.php'; ?>

    <!-- Hero Section -->
    <section class="hero-section">
        <div class="hero-shape"></div>
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6 hero-content">
                    <h1 class="hero-title">Transform Education with Modern Learning Management</h1>
                    <p class="hero-subtitle">A comprehensive, secure, and user-friendly platform designed to streamline education management, enhance learning experiences, and empower educators and students.</p>
                    <div class="hero-buttons">
                        <a href="auth/login.php" class="btn btn-hero btn-hero-primary">
                            <i class="fas fa-sign-in-alt me-2"></i>Login
                        </a>
                        <a href="auth/register.php" class="btn btn-hero btn-hero-outline">
                            <i class="fas fa-user-plus me-2"></i>Register
                        </a>
                        <a href="#features" class="btn btn-hero btn-hero-outline">
                            <i class="fas fa-play-circle me-2"></i>View Demo
                        </a>
                    </div>
                </div>
                <div class="col-lg-6 hero-illustration text-center">
                    <i class="fas fa-graduation-cap" style="font-size: 400px; color: white; opacity: 0.95; display: block; filter: drop-shadow(0 20px 40px rgba(0, 0, 0, 0.3)); margin-top: 1rem;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- System Overview Section -->
    <section id="overview" class="section overview-section">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">System Overview</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">A powerful, web-based Learning Management System built with modern technologies</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="200">
                    <div class="overview-card">
                        <div class="overview-icon">
                            <i class="fas fa-globe"></i>
                        </div>
                        <h5>Web-Based Platform</h5>
                        <p class="text-muted">Access your LMS from anywhere, anytime. Fully responsive design works on all devices.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="300">
                    <div class="overview-card">
                        <div class="overview-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h5>Secure Authentication</h5>
                        <p class="text-muted">Advanced security with password hashing, prepared statements, and role-based access control.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="400">
                    <div class="overview-card">
                        <div class="overview-icon">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <h5>Multi-Role System</h5>
                        <p class="text-muted">Three distinct user roles: Admin, Instructor, and Student with customized dashboards.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-3" data-aos="fade-up" data-aos-delay="500">
                    <div class="overview-card">
                        <div class="overview-icon">
                            <i class="fas fa-mobile-alt"></i>
                        </div>
                        <h5>Responsive Design</h5>
                        <p class="text-muted">Modern, clean interface that adapts seamlessly to desktops, tablets, and mobile devices.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- User Roles Section -->
    <section id="roles" class="section">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">User Roles & Capabilities</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Tailored experiences for different user types</p>
            
            <div class="row g-4">
                <!-- Admin Card -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="role-card admin">
                        <div class="role-icon admin">
                            <i class="fas fa-user-shield"></i>
                        </div>
                        <h3 class="text-center mb-3">Administrator</h3>
                        <p class="text-center text-muted mb-4">Complete system control and management</p>
                        <ul class="role-features">
                            <li><i class="fas fa-check-circle"></i> Dashboard & Analytics</li>
                            <li><i class="fas fa-check-circle"></i> User Management</li>
                            <li><i class="fas fa-check-circle"></i> Course Management</li>
                            <li><i class="fas fa-check-circle"></i> System Reports</li>
                            <li><i class="fas fa-check-circle"></i> Content Oversight</li>
                        </ul>
                    </div>
                </div>

                <!-- Instructor Card -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="role-card instructor">
                        <div class="role-icon instructor">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h3 class="text-center mb-3">Instructor</h3>
                        <p class="text-center text-muted mb-4">Create and manage educational content</p>
                        <ul class="role-features">
                            <li><i class="fas fa-check-circle"></i> Create & Manage Courses</li>
                            <li><i class="fas fa-check-circle"></i> Upload Course Content</li>
                            <li><i class="fas fa-check-circle"></i> Assignments & Grading</li>
                            <li><i class="fas fa-check-circle"></i> Timetable Management</li>
                            <li><i class="fas fa-check-circle"></i> Announcements</li>
                        </ul>
                    </div>
                </div>

                <!-- Student Card -->
                <div class="col-md-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="role-card student">
                        <div class="role-icon student">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <h3 class="text-center mb-3">Student</h3>
                        <p class="text-center text-muted mb-4">Access courses and track progress</p>
                        <ul class="role-features">
                            <li><i class="fas fa-check-circle"></i> View Enrolled Courses</li>
                            <li><i class="fas fa-check-circle"></i> Submit Assignments</li>
                            <li><i class="fas fa-check-circle"></i> View Grades & GPA</li>
                            <li><i class="fas fa-check-circle"></i> Attendance Tracking</li>
                            <li><i class="fas fa-check-circle"></i> Notifications</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Full Features Section -->
    <section id="features" class="section features-section">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Complete Feature Set</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Comprehensive tools for modern education management</p>

            <!-- Authentication Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="200">
                <h3 class="feature-category-title">
                    <i class="fas fa-lock"></i>
                    Authentication & Security
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-sign-in-alt"></i>
                        <h5>Login/Logout</h5>
                        <p>Secure user authentication with session management</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-user-plus"></i>
                        <h5>Registration</h5>
                        <p>User registration with validation and verification</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-key"></i>
                        <h5>Password Reset</h5>
                        <p>Forgot password functionality with secure recovery</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-user-shield"></i>
                        <h5>Role-Based Access</h5>
                        <p>Multi-level access control for different user roles</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-shield-alt"></i>
                        <h5>Password Hashing</h5>
                        <p>Advanced password encryption for maximum security</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-database"></i>
                        <h5>Prepared Statements</h5>
                        <p>SQL injection protection with parameterized queries</p>
                    </div>
                </div>
            </div>

            <!-- Course Management Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="300">
                <h3 class="feature-category-title">
                    <i class="fas fa-book"></i>
                    Course Management
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-plus-circle"></i>
                        <h5>Create Courses</h5>
                        <p>Create new courses with code, title, description, and credits</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-edit"></i>
                        <h5>Edit Courses</h5>
                        <p>Update course information and details anytime</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-trash"></i>
                        <h5>Delete Courses</h5>
                        <p>Remove courses with proper data integrity checks</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-toggle-on"></i>
                        <h5>Publish/Unpublish</h5>
                        <p>Control course visibility and availability</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-upload"></i>
                        <h5>Content Upload</h5>
                        <p>Upload text, video, and file-based course materials</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-user-check"></i>
                        <h5>Enrollment System</h5>
                        <p>Manage student enrollments and course access</p>
                    </div>
                </div>
            </div>

            <!-- Assignment Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="400">
                <h3 class="feature-category-title">
                    <i class="fas fa-tasks"></i>
                    Assignment System
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-file-alt"></i>
                        <h5>Assignment Creation</h5>
                        <p>Create assignments with title, description, and due dates</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-paper-plane"></i>
                        <h5>File Submission</h5>
                        <p>Students can submit assignments with file uploads</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-check-double"></i>
                        <h5>Grading & Feedback</h5>
                        <p>Grade assignments and provide detailed feedback</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-history"></i>
                        <h5>Submission History</h5>
                        <p>Track all assignment submissions and revisions</p>
                    </div>
                </div>
            </div>

            <!-- Grading System Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="500">
                <h3 class="feature-category-title">
                    <i class="fas fa-graduation-cap"></i>
                    Grading System
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-font"></i>
                        <h5>Grade Letters</h5>
                        <p>Automatic conversion to letter grades (A+, A, B+, etc.)</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-calculator"></i>
                        <h5>GPA Calculation</h5>
                        <p>Automatic GPA calculation based on course grades</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-chart-bar"></i>
                        <h5>Grade Statistics</h5>
                        <p>View average, highest, and lowest grades</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-bell"></i>
                        <h5>Grade Notifications</h5>
                        <p>Automatic notifications when grades are updated</p>
                    </div>
                </div>
            </div>

            <!-- Attendance Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="600">
                <h3 class="feature-category-title">
                    <i class="fas fa-clipboard-check"></i>
                    Attendance System
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-check-circle"></i>
                        <h5>Mark Attendance</h5>
                        <p>Record student attendance (present/absent)</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-percentage"></i>
                        <h5>Attendance Percentage</h5>
                        <p>Calculate and display attendance percentages</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-calendar-times"></i>
                        <h5>Absent Dates</h5>
                        <p>Track absent dates with day names</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-exclamation-triangle"></i>
                        <h5>Color Indicators</h5>
                        <p>Visual warnings for low attendance (<75%)</p>
                    </div>
                </div>
            </div>

            <!-- Communication Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="700">
                <h3 class="feature-category-title">
                    <i class="fas fa-comments"></i>
                    Communication
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-bullhorn"></i>
                        <h5>Announcements</h5>
                        <p>Create course-specific or global announcements</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-bell"></i>
                        <h5>Real-time Notifications</h5>
                        <p>Instant notifications with unread count badges</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-envelope"></i>
                        <h5>Notification Types</h5>
                        <p>Info, success, warning, and error notifications</p>
                    </div>
                </div>
            </div>

            <!-- Scheduling Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="800">
                <h3 class="feature-category-title">
                    <i class="fas fa-calendar-alt"></i>
                    Scheduling
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-clock"></i>
                        <h5>Weekly Timetable</h5>
                        <p>View class schedules with time and location</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-calendar-check"></i>
                        <h5>Examination Datesheet</h5>
                        <p>Complete exam schedule with dates, times, and locations</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-print"></i>
                        <h5>Print Options</h5>
                        <p>Print-friendly formats for schedules and documents</p>
                    </div>
                </div>
            </div>

            <!-- Academic Records Features -->
            <div class="feature-category" data-aos="fade-up" data-aos-delay="900">
                <h3 class="feature-category-title">
                    <i class="fas fa-file-alt"></i>
                    Academic Records
                </h3>
                <div class="feature-grid">
                    <div class="feature-item">
                        <i class="fas fa-scroll"></i>
                        <h5>Transcript Generation</h5>
                        <p>Official academic transcripts with GPA and credits</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-star"></i>
                        <h5>Credits & GPA</h5>
                        <p>Track credit hours and calculate GPA automatically</p>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-chart-line"></i>
                        <h5>Course Progress</h5>
                        <p>Monitor course completion and academic progress</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Screenshots Section -->
    <section id="screenshots" class="section">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">System Screenshots</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Explore the modern interface and features</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-tachometer-alt"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Dashboard</h5>
                            <p>Comprehensive dashboard with statistics and quick access to all features</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-book-open"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Courses</h5>
                            <p>View and manage all your courses with detailed information</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Assignments</h5>
                            <p>Create, submit, and grade assignments with file uploads</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Timetable</h5>
                            <p>Weekly class schedule with time, location, and course details</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-scroll"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Transcript</h5>
                            <p>Official academic transcript with GPA, credits, and course history</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="700">
                    <div class="screenshot-card">
                        <div class="screenshot-image">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="screenshot-content">
                            <h5>Gradebook</h5>
                            <p>Comprehensive grading system with statistics and analytics</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Why Choose Section -->
    <section id="why-choose" class="section why-choose-section">
        <div class="container">
            <h2 class="section-title" data-aos="fade-up">Why Choose Our LMS?</h2>
            <p class="section-subtitle" data-aos="fade-up" data-aos-delay="100">Built for modern education with cutting-edge features</p>
            
            <div class="row g-4">
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="200">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4>Secure</h4>
                        <p>Advanced security measures including password hashing, prepared statements, and role-based access control to protect your data.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="300">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-bolt"></i>
                        </div>
                        <h4>Fast</h4>
                        <p>Optimized database queries and efficient code structure ensure fast loading times and smooth user experience.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="400">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-expand-arrows-alt"></i>
                        </div>
                        <h4>Scalable</h4>
                        <p>Built with scalability in mind, supporting growth from small classes to large institutions with thousands of users.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="500">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-smile"></i>
                        </div>
                        <h4>User-Friendly</h4>
                        <p>Intuitive interface design makes it easy for users of all technical levels to navigate and use the system effectively.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="600">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-paint-brush"></i>
                        </div>
                        <h4>Modern UI</h4>
                        <p>Beautiful, responsive design with modern gradients, animations, and professional styling that works on all devices.</p>
                    </div>
                </div>
                <div class="col-md-6 col-lg-4" data-aos="fade-up" data-aos-delay="700">
                    <div class="why-choose-card">
                        <div class="why-choose-icon">
                            <i class="fas fa-headset"></i>
                        </div>
                        <h4>Comprehensive</h4>
                        <p>All-in-one solution covering course management, assignments, grading, attendance, scheduling, and academic records.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <?php include 'includes/landing_footer.php'; ?>

    <!-- Bootstrap 5 JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AOS Animation Library -->
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <!-- Custom JS -->
    <script>
        // Initialize AOS
        AOS.init({
            duration: 800,
            easing: 'ease-in-out',
            once: true,
            offset: 100
        });

        // Smooth scrolling for anchor links
        document.querySelectorAll('a[href^="#"]').forEach(anchor => {
            anchor.addEventListener('click', function (e) {
                e.preventDefault();
                const target = document.querySelector(this.getAttribute('href'));
                if (target) {
                    target.scrollIntoView({
                        behavior: 'smooth',
                        block: 'start'
                    });
                }
            });
        });

        // Navbar background on scroll
        window.addEventListener('scroll', function() {
            const navbar = document.querySelector('.navbar');
            if (window.scrollY > 50) {
                navbar.style.background = 'rgba(255, 255, 255, 0.95)';
                navbar.style.backdropFilter = 'blur(10px)';
            } else {
                navbar.style.background = 'white';
                navbar.style.backdropFilter = 'none';
            }
        });
    </script>
</body>
</html>
