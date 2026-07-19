<?php
require_once '../config/constants.php';
require_once '../includes/header.php';
require_once '../includes/sidebar.php';

checkRole(ROLE_ADMIN);

?>

<div class="main-content">
    <div class="content-header">
        <h1>Reports</h1>
    </div>

    <div class="card">
        <div class="card-header">
            <h2 class="card-title">System Reports</h2>
        </div>
        <div class="card-body">
            <p>This page will contain various system reports.</p>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>