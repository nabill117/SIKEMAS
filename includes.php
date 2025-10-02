<?php
function checkAuthentication() {
    if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
        header("Location: login.php");
        exit;
    }
}

function formatRupiah($number) {
    return 'Rp ' . number_format($number, 0, ',', '.');
}

// Function to check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
}

// Function to redirect if not logged in
function redirectIfNotLogged() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}

// Function to get current user data
function getCurrentUser() {
    if (isset($_SESSION['user_id'])) {
        return getUserByUsername($_SESSION['user_id']);
    }
    return null;
}

// Function to check user role (jika ada kolom role di tabel user)
function hasRole($role) {
    $user = getCurrentUser();
    return $user && isset($user['role']) && $user['role'] === $role;
}
?>