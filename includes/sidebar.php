<?php
// Sidebar menu based on user role
$menu_items = array();

if ($_SESSION['user_role'] === ROLE_ADMIN) {
    $menu_items = array(
        'dashboard.php' => array('icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'),
        'manage_users.php' => array('icon' => 'fas fa-users', 'label' => 'Manage Users'),
        'manage_courses.php' => array('icon' => 'fas fa-book', 'label' => 'Manage Courses'),
        'reports.php' => array('icon' => 'fas fa-chart-bar', 'label' => 'Reports'),
    );
} elseif ($_SESSION['user_role'] === ROLE_INSTRUCTOR) {
    $menu_items = array(
        'dashboard.php' => array('icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'),
        'my_courses.php' => array('icon' => 'fas fa-book-open', 'label' => 'My Courses'),
        'timetable.php' => array('icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'),
        'announcements.php' => array('icon' => 'fas fa-bullhorn', 'label' => 'Announcements'),
        'manage_content.php' => array('icon' => 'fas fa-file-upload', 'label' => 'Course Content'),
        'gradebook.php' => array('icon' => 'fas fa-graduation-cap', 'label' => 'Gradebook'),
    );
} else { // Student
    $menu_items = array(
        'dashboard.php' => array('icon' => 'fas fa-tachometer-alt', 'label' => 'Dashboard'),
        'my_courses.php' => array('icon' => 'fas fa-book-open', 'label' => 'My Courses'),
        'timetable.php' => array('icon' => 'fas fa-calendar-alt', 'label' => 'Timetable'),
        'attendance.php' => array('icon' => 'fas fa-clipboard-check', 'label' => 'Attendance'),
        'announcements.php' => array('icon' => 'fas fa-bullhorn', 'label' => 'Announcements'),
        'notifications.php' => array('icon' => 'fas fa-bell', 'label' => 'Notifications'),
        'assignments.php' => array('icon' => 'fas fa-tasks', 'label' => 'Assignments'),
        'grades.php' => array('icon' => 'fas fa-chart-line', 'label' => 'Grades'),
        'examination.php' => array('icon' => 'fas fa-file-alt', 'label' => 'Examination'),
    );
}
?>
<div class="sidebar">
    <div class="sidebar-header">
        <h2><a href="../index.php" style="color: white; text-decoration: none;"><?php echo SITE_NAME; ?></a></h2>
    </div>

    <div class="user-info">
        <div class="user-avatar">
            <i class="fas fa-user-circle fa-2x"></i>
        </div>
        <div class="user-details">
            <h4><?php echo htmlspecialchars($_SESSION['full_name']); ?></h4>
            <p><?php echo ucfirst($_SESSION['user_role']); ?></p>
        </div>
    </div>
    
    <ul class="sidebar-menu">
        <?php 
        $current_page = basename($_SERVER['PHP_SELF']);
        foreach ($menu_items as $page => $item): 
            $active = ($current_page === $page) ? 'active' : '';
        ?>
            <li>
                <a href="<?php echo $page; ?>" class="<?php echo $active; ?>">
                    <i class="<?php echo $item['icon']; ?>"></i>
                    <span><?php echo $item['label']; ?></span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="sidebar-footer">
        <a href="../auth/logout.php">
            <i class="fas fa-sign-out-alt"></i>
            <span>Logout</span>
        </a>
    </div>
</div>