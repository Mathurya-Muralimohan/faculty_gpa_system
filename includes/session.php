<?php
session_start();

function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']);
}

function isUserLoggedIn() {
    return isset($_SESSION['user_id']);
}

function requireAdmin() {
    if (!isAdminLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function requireUser() {
    if (!isUserLoggedIn()) {
        header('Location: login.php');
        exit;
    }
}

function getGradePoint($grade) {
    $gradePoints = [
        'A+' => 4.0, 'A' => 4.0,
        'A-' => 3.7,
        'B+' => 3.3,
        'B' => 3.0,
        'B-' => 2.7,
        'C+' => 2.3,
        'C' => 2.0,
        'C-' => 1.7,
        'D+' => 1.3,
        'D' => 1.0,
        'E' => 0.0,
        'F' => 0.0
    ];
    return $gradePoints[$grade] ?? 0.0;
}
?>

