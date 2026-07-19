<?php
require_once __DIR__ . '/constants.php';

function checkDatabase() {
    // DB_PASS is used instead of DB_PASSWORD for consistency with constants.php
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    $sql = "CREATE DATABASE IF NOT EXISTS " . DB_NAME;
    if ($conn->query($sql) !== TRUE) {
        die("Error creating database: " . $conn->error);
    }
    $conn->close();
}

function getConnection() {
    checkDatabase();
    // DB_PASS is used instead of DB_PASSWORD for consistency with constants.php
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connection failed: " . $conn->connect_error);
    }
    return $conn;
}

function closeConnection($conn) {
    if ($conn instanceof mysqli) {
        $conn->close();
    }
}
?>